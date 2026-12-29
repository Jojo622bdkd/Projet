<?php
declare(strict_types=1);

/**
 * NutriTunsi - Products Module Configuration & Core Helpers
 * Self-contained module bootstrap connected to the shared 12-table database `nutritunsi_db`.
 */

if (!defined('NUTRITUNSI_ROOT')) {
    define('NUTRITUNSI_ROOT', dirname(__DIR__));
}
if (!defined('NUTRITUNSI_MODULE')) {
    define('NUTRITUNSI_MODULE', 'Products');
}
if (!defined('NUTRITUNSI_MODULE_DIR')) {
    define('NUTRITUNSI_MODULE_DIR', __DIR__);
}

// Shared database configuration (all 6 modules connect to nutritunsi_db)
const DB_HOST = '127.0.0.1';
const DB_PORT = '3306';
const DB_NAME = 'nutritunsi_db';
const DB_USER = 'root';
const DB_PASS = '';

// Role constants matching the `roles` table exactly
const ROLE_ADMIN    = 'Admin';
const ROLE_USER     = 'User';
const ROLE_PRODUCER = 'Partner Producer';

// Allowed languages
const SUPPORTED_LANGS = ['fr', 'en', 'ar'];

// Start secure session once
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('NUTRITUNSI_SESSID');
    session_start();
}

// Handle language switching smoothly via ?lang=xx (persists in session + cookie across all modules)
if (isset($_GET['lang']) && is_string($_GET['lang'])) {
    $reqLang = strtolower(trim($_GET['lang']));
    if (in_array($reqLang, SUPPORTED_LANGS, true)) {
        $_SESSION['lang'] = $reqLang;
        setcookie('nutritunsi_lang', $reqLang, [
            'expires'  => time() + 60 * 60 * 24 * 365,
            'path'     => '/',
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !empty($_SERVER['REQUEST_URI'])) {
            $uri = $_SERVER['REQUEST_URI'];
            $parts = parse_url($uri);
            $path = $parts['path'] ?? '/';
            $query = [];
            if (!empty($parts['query'])) {
                parse_str($parts['query'], $query);
                unset($query['lang']);
            }
            $cleanUrl = $path . (!empty($query) ? '?' . http_build_query($query) : '');
            if (isSafeRelativeUrl($cleanUrl)) {
                header('Location: ' . $cleanUrl);
                exit;
            }
        }
    }
}

function currentLang(): string {
    if (!empty($_SESSION['lang']) && in_array($_SESSION['lang'], SUPPORTED_LANGS, true)) {
        return $_SESSION['lang'];
    }
    if (!empty($_COOKIE['nutritunsi_lang']) && in_array($_COOKIE['nutritunsi_lang'], SUPPORTED_LANGS, true)) {
        $_SESSION['lang'] = $_COOKIE['nutritunsi_lang'];
        return $_COOKIE['nutritunsi_lang'];
    }
    return 'fr';
}

function isRtl(): bool {
    return currentLang() === 'ar';
}

function textDir(): string {
    return isRtl() ? 'rtl' : 'ltr';
}

/**
 * Module-local translation loader (reads from views/assets/translations/{lang}.php).
 */
function t(string $key, array $replace = []): string {
    static $dict = null;
    static $loadedLang = null;
    $lang = currentLang();

    if ($dict === null || $loadedLang !== $lang) {
        $file = NUTRITUNSI_MODULE_DIR . '/views/assets/translations/' . $lang . '.php';
        $dict = is_file($file) ? require $file : [];
        $loadedLang = $lang;
    }

    $text = $dict[$key] ?? $key;
    foreach ($replace as $placeholder => $value) {
        $text = str_replace(':' . $placeholder, (string)$value, $text);
    }
    return $text;
}

/**
 * Shared PDO singleton connected to `nutritunsi_db`.
 */
final class Database {
    private static ?PDO $instance = null;

    public static function getConnection(): PDO {
        if (self::$instance !== null) {
            return self::$instance;
        }
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            self::$instance = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci',
            ]);
            return self::$instance;
        } catch (PDOException $e) {
            error_log('NutriTunsi DB Error: ' . $e->getMessage());
            http_response_code(500);
            die(
                '<div style="font-family:sans-serif;max-width:560px;margin:80px auto;padding:28px;border:1px solid #d5e2d5;border-radius:14px;background:#f8faf6;color:#174c35;">'
                . '<h2 style="margin-top:0;">Database Connection Error</h2>'
                . '<p>Could not connect to <code>' . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . '</code>.</p>'
                . '<p style="font-size:14px;color:#4f6257;">Please start MySQL in XAMPP and import <code>database/nutritunsi_db.sql</code> via phpMyAdmin.</p>'
                . '</div>'
            );
        }
    }
}

function db(): PDO {
    return Database::getConnection();
}

/**
 * Resolve base URL dynamically so the project works in any XAMPP subfolder (e.g. /l/nutritunsi or /nutritunsi).
 */
function baseUrl(string $path = ''): string {
    static $base = null;
    if ($base === null) {
        // Prefer Apache's public URL path. realpath() can resolve symlinks/Aliases
        // to a filesystem path that does not match the URL visible in the browser.
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $allModules = ['Users', 'Recipes', 'Products', 'Inventory', 'Meal_Planner', 'Anti_Gaspillage'];
        $base = '';
        foreach ($allModules as $mod) {
            $pos = strpos($script, '/' . $mod . '/');
            if ($pos !== false) {
                $base = substr($script, 0, $pos);
                break;
            }
        }

        // REQUEST_URI fallback for Apache aliases/rewrite rules where SCRIPT_NAME
        // may omit the public subfolder (for example /00d/nutritunsi).
        if ($base === '') {
            $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
            if (is_string($requestPath) && $requestPath !== '') {
                $requestPath = str_replace('\\', '/', $requestPath);
                foreach ($allModules as $mod) {
                    $pos = strpos($requestPath, '/' . $mod . '/');
                    if ($pos !== false) {
                        $base = substr($requestPath, 0, $pos);
                        break;
                    }
                }
            }
        }

        // Filesystem fallback for non-standard entry points where SCRIPT_NAME is unavailable.
        if ($base === '') {
            $docRoot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '/');
            $appRoot = rtrim(str_replace('\\', '/', realpath(NUTRITUNSI_ROOT) ?: ''), '/');
            if ($docRoot !== '' && $appRoot !== '' && stripos($appRoot, $docRoot) === 0) {
                $rel = trim(substr($appRoot, strlen($docRoot)), '/');
                $base = $rel !== '' ? '/' . $rel : '';
            }
        }
    }

    $clean = ltrim(str_replace('\\', '/', $path), '/');
    return $clean === '' ? ($base === '' ? '/' : $base . '/') : $base . '/' . $clean;
}

/**
 * Resolve asset URL inside the current module's views/assets/ directory.
 */
function assetUrl(string $relativePath, ?string $module = null): string {
    $mod = $module ?: NUTRITUNSI_MODULE;
    return baseUrl($mod . '/views/assets/' . ltrim(str_replace('\\', '/', $relativePath), '/'));
}

function moduleUrl(string $module, string $page = 'views/FrontOffice/index.php', array $params = []): string {
    $url = baseUrl($module . '/' . ltrim($page, '/'));
    if (!empty($params)) {
        $url .= '?' . http_build_query($params);
    }
    return $url;
}

function langSwitchUrl(string $lang): string {
    $uri = $_SERVER['REQUEST_URI'] ?? baseUrl('Users/views/FrontOffice/index.php');
    $parts = parse_url($uri);
    $path = $parts['path'] ?? '/';
    $query = [];
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $query);
    }
    $query['lang'] = $lang;
    return $path . '?' . http_build_query($query);
}

function e(?string $value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function isSafeRelativeUrl(string $url): bool {
    if ($url === '' || $url[0] !== '/') {
        return false;
    }
    if (
        str_starts_with($url, '//')
        || str_contains($url, '\\')
        || str_contains($url, "\r")
        || str_contains($url, "\n")
        || str_contains($url, "\0")
    ) {
        return false;
    }
    return true;
}

/**
 * Explicit allowlist of valid internal module routes and their required roles.
 * Auth pages (login, register, logout) are excluded to prevent redirect loops.
 */
function allowedRedirectRoutes(): array {
    return [
        // Users
        'Users/views/FrontOffice/index.php'              => null,
        'Users/views/FrontOffice/profile.php'            => null,
        'Users/views/BackOffice/index.php'               => [ROLE_ADMIN],
        // Recipes
        'Recipes/views/FrontOffice/index.php'            => null,
        'Recipes/views/FrontOffice/detail.php'           => null,
        'Recipes/views/FrontOffice/form.php'             => null,
        'Recipes/views/BackOffice/index.php'             => [ROLE_ADMIN],
        // Products
        'Products/views/FrontOffice/index.php'           => null,
        'Products/views/FrontOffice/detail.php'          => null,
        'Products/views/FrontOffice/producers.php'       => null,
        'Products/views/FrontOffice/manage.php'          => [ROLE_PRODUCER, ROLE_ADMIN],
        'Products/views/BackOffice/index.php'            => [ROLE_ADMIN],
        // Inventory
        'Inventory/views/FrontOffice/index.php'          => null,
        'Inventory/views/BackOffice/index.php'           => [ROLE_ADMIN],
        // Meal_Planner
        'Meal_Planner/views/FrontOffice/index.php'       => null,
        'Meal_Planner/views/FrontOffice/shopping.php'    => null,
        'Meal_Planner/views/BackOffice/index.php'        => [ROLE_ADMIN],
        // Anti_Gaspillage
        'Anti_Gaspillage/views/FrontOffice/index.php'    => null,
        'Anti_Gaspillage/views/FrontOffice/detail.php'   => null,
        'Anti_Gaspillage/views/FrontOffice/reservations.php' => null,
        'Anti_Gaspillage/views/FrontOffice/manage.php'   => [ROLE_PRODUCER, ROLE_ADMIN],
        'Anti_Gaspillage/views/BackOffice/index.php'     => [ROLE_ADMIN],
    ];
}

/**
 * Default post-login FrontOffice destination for each module.
 */
function defaultModuleRedirect(string $module = 'Users'): string {
    return match ($module) {
        'Recipes'         => moduleUrl('Recipes', 'views/FrontOffice/index.php'),
        'Products'        => moduleUrl('Products', 'views/FrontOffice/index.php'),
        'Inventory'       => moduleUrl('Inventory', 'views/FrontOffice/index.php'),
        'Meal_Planner'    => moduleUrl('Meal_Planner', 'views/FrontOffice/index.php'),
        'Anti_Gaspillage' => moduleUrl('Anti_Gaspillage', 'views/FrontOffice/index.php'),
        default           => moduleUrl('Users', 'views/FrontOffice/profile.php'),
    };
}

/**
 * Extract the module name from a candidate internal URL if it matches one of the 6 modules.
 */
function extractModuleFromUrl(string $url): ?string {
    $path = parse_url($url, PHP_URL_PATH);
    if (!is_string($path) || $path === '') {
        return null;
    }
    $modules = ['Users', 'Recipes', 'Products', 'Inventory', 'Meal_Planner', 'Anti_Gaspillage'];
    foreach ($modules as $mod) {
        if (str_contains($path, '/' . $mod . '/')) {
            return $mod;
        }
    }
    return null;
}

/**
 * Validate a redirect destination against the explicit internal route allowlist
 * and (when $userRole is provided) verify role authorization.
 */
function validateRedirectTarget(?string $url, ?string $userRole = null): ?string {
    if ($url === null) {
        return null;
    }
    $url = trim($url);
    if (!isSafeRelativeUrl($url)) {
        return null;
    }

    $parts = parse_url($url);
    if ($parts === false || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
        return null;
    }

    $path = $parts['path'] ?? '';
    $base = rtrim(baseUrl(''), '/');
    $relRoute = $path;
    if ($base !== '' && stripos($relRoute, $base . '/') === 0) {
        $relRoute = substr($relRoute, strlen($base) + 1);
    } else {
        $relRoute = ltrim($relRoute, '/');
    }

    $allowlist = allowedRedirectRoutes();
    // Normalize Apache DirectoryIndex URLs (e.g. /Meal_Planner/views/FrontOffice/ -> .../index.php)
    if (str_ends_with($relRoute, '/')) {
        $relRoute .= 'index.php';
    } elseif (!array_key_exists($relRoute, $allowlist) && array_key_exists($relRoute . '/index.php', $allowlist)) {
        $relRoute .= '/index.php';
    }
    if (!array_key_exists($relRoute, $allowlist)) {
        return null;
    }

    $requiredRoles = $allowlist[$relRoute];
    if ($userRole !== null && is_array($requiredRoles) && !in_array($userRole, $requiredRoles, true)) {
        return null;
    }

    $cleanQuery = '';
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $params);
        unset($params['lang'], $params['next']);
        if (!empty($params)) {
            $cleanQuery = '?' . http_build_query($params);
        }
    }

    return baseUrl($relRoute) . $cleanQuery;
}

/**
 * Resolve final post-login redirect safely:
 *  1) Exact validated internal destination if authorized for the user's role.
 *  2) Default homepage of the module referenced by the candidate URL (e.g. unauthorized Admin URL -> module home).
 *  3) Users FrontOffice Profile as the global default.
 */
function resolvePostLoginRedirect(?string $candidate, string $userRole): string {
    $valid = validateRedirectTarget($candidate, $userRole);
    if ($valid !== null) {
        return $valid;
    }
    if (is_string($candidate) && isSafeRelativeUrl($candidate)) {
        $mod = extractModuleFromUrl($candidate);
        if ($mod !== null) {
            return defaultModuleRedirect($mod);
        }
    }
    return defaultModuleRedirect('Users');
}

function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        setFlash('error', t('error_csrf'));
        $back = $_SERVER['HTTP_REFERER'] ?? baseUrl('Users/views/FrontOffice/index.php');
        if (str_starts_with($back, 'http')) {
            $parsed = parse_url($back);
            $rel = ($parsed['path'] ?? '/') . (isset($parsed['query']) ? '?' . $parsed['query'] : '');
            $back = isSafeRelativeUrl($rel) ? $rel : baseUrl('Users/views/FrontOffice/index.php');
        }
        redirect($back);
    }
}

function setFlash(string $type, string $message): void {
    $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
}

function getFlashes(): array {
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return $flashes;
}

function currentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

function isLoggedIn(): bool {
    return !empty($_SESSION['user']['id']);
}

function currentUserId(): ?int {
    return isLoggedIn() ? (int)$_SESSION['user']['id'] : null;
}

function currentUserRole(): ?string {
    return $_SESSION['user']['role_name'] ?? null;
}

function isAdmin(): bool {
    return currentUserRole() === ROLE_ADMIN;
}

function isProducer(): bool {
    return currentUserRole() === ROLE_PRODUCER;
}

function isRegularUser(): bool {
    return currentUserRole() === ROLE_USER;
}

function hasRole(array $roles): bool {
    $role = currentUserRole();
    return $role !== null && in_array($role, $roles, true);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        $requested = $_SERVER['REQUEST_URI'] ?? '';
        $validTarget = validateRedirectTarget($requested);
        if ($validTarget !== null) {
            $_SESSION['redirect_after_login'] = $validTarget;
        } else {
            unset($_SESSION['redirect_after_login']);
        }
        setFlash('warning', t('auth_login_required'));
        $loginUrl = moduleUrl('Users', 'views/FrontOffice/login.php');
        if ($validTarget !== null) {
            $loginUrl .= '?next=' . urlencode($validTarget);
        }
        redirect($loginUrl);
    }
}

function requireRole(array $allowedRoles): void {
    requireLogin();
    if (!hasRole($allowedRoles)) {
        setFlash('error', t('auth_forbidden'));
        redirect(moduleUrl(NUTRITUNSI_MODULE, 'views/FrontOffice/index.php'));
    }
}

function refreshSessionUser(int $userId): void {
    $stmt = db()->prepare(
        'SELECT u.id, u.role_id, u.full_name, u.email, u.phone, u.address, u.profile_image, u.status,
                r.name AS role_name
         FROM users u
         INNER JOIN roles r ON r.id = u.role_id
         WHERE u.id = ? LIMIT 1'
    );
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if ($user && $user['status'] === 'active') {
        $_SESSION['user'] = $user;
    } else {
        unset($_SESSION['user']);
    }
}

/**
 * Handle image uploads inside the current module's views/assets/img/uploads/{subfolder}.
 * Stores a module-prefixed relative path (e.g. "Recipes/views/assets/img/uploads/recipes/abc.jpg")
 * so images remain resolvable even when viewed from another module (e.g. navbar avatar).
 */
function handleImageUpload(string $fieldName, string $subfolder = 'general'): ?string {
    if (empty($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$fieldName];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    if ($file['size'] > 4 * 1024 * 1024) {
        setFlash('warning', t('error_file_too_large'));
        return null;
    }

    $allowedMime = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($allowedMime[$mime])) {
        setFlash('warning', t('error_invalid_image'));
        return null;
    }

    $cleanSub = preg_replace('/[^a-z0-9_-]/i', '', $subfolder) ?: 'general';
    $dir = NUTRITUNSI_MODULE_DIR . '/views/assets/img/uploads/' . $cleanSub;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $filename = bin2hex(random_bytes(10)) . '.' . $allowedMime[$mime];
    $target = $dir . '/' . $filename;
    if (move_uploaded_file($file['tmp_name'], $target)) {
        return NUTRITUNSI_MODULE . '/views/assets/img/uploads/' . $cleanSub . '/' . $filename;
    }
    return null;
}

/**
 * Resolve stored image path to a valid URL.
 */
function mediaUrl(?string $storedPath): ?string {
    if (!$storedPath) {
        return null;
    }
    if (str_starts_with($storedPath, 'http://') || str_starts_with($storedPath, 'https://')) {
        return $storedPath;
    }
    $clean = ltrim(str_replace('\\', '/', $storedPath), '/');
    // Root-relative module path (e.g. "Users/views/assets/img/uploads/users/x.jpg")
    $full = NUTRITUNSI_ROOT . '/' . $clean;
    if (is_file($full)) {
        return baseUrl($clean);
    }
    // Fallback relative to current module assets
    $localFull = NUTRITUNSI_MODULE_DIR . '/views/assets/' . $clean;
    if (is_file($localFull)) {
        return assetUrl($clean);
    }
    return null;
}

/**
 * Resolve a local product image URL:
 *  1) Preserves and returns any valid uploaded/stored image.
 *  2) Falls back automatically to a realistic category-based local image.
 */
function productImageUrl(array $product): ?string {
    $uploaded = mediaUrl($product['image'] ?? null);
    if ($uploaded !== null) {
        return $uploaded;
    }

    $category = strtolower(trim((string)($product['category'] ?? 'other')));
    $fallbacks = [
        'oils'       => 'olive-oil.jpg',
        'cereals'    => 'pearl-barley.jpg',
        'honey'      => 'wild-honey.jpg',
        'spices'     => 'harissa.jpg',
        'artisanal'  => 'orange-blossom-water.jpg',
        'fruits'     => 'maltese-oranges.jpg',
        'vegetables' => 'green-peppers.jpg',
        'other'      => 'fallback-other.jpg',
    ];

    $file = $fallbacks[$category] ?? $fallbacks['other'];
    $relativePath = 'Products/views/assets/img/products/' . $file;
    if (is_file(NUTRITUNSI_ROOT . '/' . $relativePath)) {
        return baseUrl($relativePath);
    }
    return null;
}

function formatPrice(float|int|string $amount): string {
    return number_format((float)$amount, 2, '.', ' ') . ' ' . t('currency_dt');
}

function inputInt(array $source, string $key, int $default = 0): int {
    return isset($source[$key]) && is_numeric($source[$key]) ? (int)$source[$key] : $default;
}

function inputFloat(array $source, string $key, float $default = 0.0): float {
    return isset($source[$key]) && is_numeric($source[$key]) ? (float)$source[$key] : $default;
}

function inputStr(array $source, string $key, string $default = ''): string {
    return isset($source[$key]) && is_string($source[$key]) ? trim($source[$key]) : $default;
}

function tRole(string $role): string {
    return match ($role) {
        ROLE_ADMIN    => t('role_admin'),
        ROLE_PRODUCER => t('role_producer'),
        default       => t('role_user'),
    };
}

function tStatus(string $status): string {
    $key = 'status_' . strtolower($status);
    $val = t($key);
    return $val === $key ? ucfirst(str_replace('_', ' ', $status)) : $val;
}

function tCategory(string $category): string {
    $key = 'cat_' . strtolower($category);
    $val = t($key);
    return $val === $key ? ucfirst(str_replace('_', ' ', $category)) : $val;
}

function tSeason(string $season): string {
    $key = 'season_' . strtolower($season);
    $val = t($key);
    return $val === $key ? ucfirst(str_replace('_', ' ', $season)) : $val;
}

function tDifficulty(string $diff): string {
    $key = 'diff_' . strtolower($diff);
    $val = t($key);
    return $val === $key ? ucfirst($diff) : $val;
}

function tMealType(string $type): string {
    $key = 'meal_' . strtolower($type);
    $val = t($key);
    return $val === $key ? ucfirst($type) : $val;
}
