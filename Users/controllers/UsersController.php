<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/models/UserModel.php';

final class UsersController {
    private UserModel $model;

    public function __construct() {
        $this->model = new UserModel();
    }

    public function getHomeData(): array {
        return [
            'stats' => $this->model->getPlatformStats(),
        ];
    }

    public function getPublicRoles(): array {
        return $this->model->getRoles(true);
    }

    public function getAllRoles(): array {
        return $this->model->getRoles(false);
    }

    public function handleLogin(): ?string {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return null;
        }
        verifyCsrf();

        $email = inputStr($_POST, 'email');
        $password = inputStr($_POST, 'password');

        if ($email === '' || $password === '') {
            return t('error_required_fields');
        }

        $user = $this->model->findByEmail($email);
        if (!$user || !password_verify($password, $user['password'])) {
            return t('auth_invalid_credentials');
        }

        if ($user['status'] !== 'active') {
            return t('auth_account_inactive');
        }

        session_regenerate_id(true);
        refreshSessionUser((int)$user['id']);

        // Consume and clear any stored redirect destination safely
        $rawNext = inputStr($_POST, 'next');
        if ($rawNext === '' && !empty($_SESSION['redirect_after_login'])) {
            $rawNext = (string)$_SESSION['redirect_after_login'];
        }
        unset($_SESSION['redirect_after_login']);

        redirect(resolvePostLoginRedirect($rawNext !== '' ? $rawNext : null, (string)$user['role_name']));
    }

    public function handleRegister(): ?string {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return null;
        }
        verifyCsrf();

        $fullName = inputStr($_POST, 'full_name');
        $email = strtolower(inputStr($_POST, 'email'));
        $password = inputStr($_POST, 'password');
        $confirm = inputStr($_POST, 'password_confirm');
        $phone = inputStr($_POST, 'phone');
        $address = inputStr($_POST, 'address');
        $roleId = inputInt($_POST, 'role_id');
        $businessName = inputStr($_POST, 'business_name');
        $city = inputStr($_POST, 'city');

        if ($fullName === '' || $email === '' || $password === '' || $roleId <= 0) {
            return t('error_required_fields');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return t('auth_invalid_credentials');
        }
        if (strlen($password) < 6) {
            return t('auth_password_short');
        }
        if ($password !== $confirm) {
            return t('auth_password_mismatch');
        }

        // Enforce: ONLY User and Partner Producer allowed during public registration
        $role = $this->model->getRoleById($roleId);
        if (!$role || !in_array($role['name'], [ROLE_USER, ROLE_PRODUCER], true)) {
            return t('auth_invalid_role');
        }

        if ($this->model->findByEmail($email)) {
            return t('auth_email_exists');
        }

        $isProducerRole = ($role['name'] === ROLE_PRODUCER);
        $userId = $this->model->create([
            'role_id'                 => $roleId,
            'full_name'               => $fullName,
            'email'                   => $email,
            'password'                => $password,
            'phone'                   => $phone,
            'address'                 => $address,
            'status'                  => 'active',
            'create_producer_profile' => $isProducerRole,
            'business_name'           => $businessName,
            'city'                    => $city,
        ]);

        session_regenerate_id(true);
        refreshSessionUser($userId);
        setFlash('success', t('auth_register_success'));

        $rawNext = inputStr($_POST, 'next');
        if ($rawNext === '' && !empty($_SESSION['redirect_after_login'])) {
            $rawNext = (string)$_SESSION['redirect_after_login'];
        }
        unset($_SESSION['redirect_after_login']);

        redirect(resolvePostLoginRedirect($rawNext !== '' ? $rawNext : null, (string)$role['name']));
    }

    public function handleLogout(): void {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            verifyCsrf();
        }
        $lang = currentLang();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        session_start();
        session_regenerate_id(true);
        $_SESSION['lang'] = $lang;
        unset($_SESSION['redirect_after_login']);
        setFlash('success', t('auth_logout_success'));
        redirect(moduleUrl('Users', 'views/FrontOffice/login.php'));
    }

    public function handleProfileActions(int $userId): void {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }
        verifyCsrf();

        $action = inputStr($_POST, 'action');
        if ($action === 'update_profile') {
            $fullName = inputStr($_POST, 'full_name');
            if ($fullName === '') {
                setFlash('error', t('error_required_fields'));
                return;
            }
            $image = handleImageUpload('profile_image', 'users');
            $this->model->updateProfile($userId, [
                'full_name'     => $fullName,
                'phone'         => inputStr($_POST, 'phone'),
                'address'       => inputStr($_POST, 'address'),
                'profile_image' => $image,
            ]);
            refreshSessionUser($userId);
            setFlash('success', t('profile_updated'));
            redirect(moduleUrl('Users', 'views/FrontOffice/profile.php'));
        }

        if ($action === 'change_password') {
            $current = inputStr($_POST, 'current_password');
            $newPass = inputStr($_POST, 'new_password');
            $confirm = inputStr($_POST, 'confirm_password');

            if (!$this->model->verifyPassword($userId, $current)) {
                setFlash('error', t('profile_wrong_password'));
                return;
            }
            if (strlen($newPass) < 6) {
                setFlash('error', t('auth_password_short'));
                return;
            }
            if ($newPass !== $confirm) {
                setFlash('error', t('auth_password_mismatch'));
                return;
            }
            $this->model->updatePassword($userId, $newPass);
            setFlash('success', t('profile_password_updated'));
            redirect(moduleUrl('Users', 'views/FrontOffice/profile.php'));
        }
    }

    public function handleAdminActions(): void {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }
        verifyCsrf();

        $action = inputStr($_POST, 'action');
        $targetId = inputInt($_POST, 'user_id');

        if ($action === 'update_user' && $targetId > 0) {
            $roleId = inputInt($_POST, 'role_id');
            $status = inputStr($_POST, 'status', 'active');
            $this->model->adminUpdate($targetId, $roleId, $status);
            if ($targetId === currentUserId()) {
                refreshSessionUser($targetId);
            }
            setFlash('success', t('admin_user_updated'));
            redirect(moduleUrl('Users', 'views/BackOffice/index.php'));
        }

        if ($action === 'delete_user' && $targetId > 0) {
            if ($targetId === currentUserId()) {
                setFlash('error', t('admin_cannot_delete_self'));
            } else {
                $this->model->delete($targetId);
                setFlash('success', t('admin_user_deleted'));
            }
            redirect(moduleUrl('Users', 'views/BackOffice/index.php'));
        }
    }

    public function getAdminData(): array {
        $search = inputStr($_GET, 'q');
        $roleFilter = inputInt($_GET, 'role_id');
        return [
            'stats' => $this->model->getPlatformStats(),
            'roles' => $this->model->getRoles(false),
            'users' => $this->model->getAll($search, $roleFilter > 0 ? $roleFilter : null),
            'search' => $search,
            'roleFilter' => $roleFilter,
        ];
    }

    public function getUser(int $id): ?array {
        return $this->model->findById($id);
    }
}
