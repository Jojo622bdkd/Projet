<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/models/ProductModel.php';

final class ProductsController {
    private ProductModel $model;

    public function __construct() {
        $this->model = new ProductModel();
    }

    public function getCatalogData(): array {
        $search = inputStr($_GET, 'q');
        $category = inputStr($_GET, 'category');
        $season = inputStr($_GET, 'season');
        $seasonalOnly = (inputStr($_GET, 'seasonal') === '1');
        $producerId = inputInt($_GET, 'producer_id');

        return [
            'products'     => $this->model->getProducts($search, $category, $season, $seasonalOnly, $producerId > 0 ? $producerId : null),
            'search'       => $search,
            'category'     => $category,
            'season'       => $season,
            'seasonalOnly' => $seasonalOnly,
            'producerId'   => $producerId,
        ];
    }

    public function getDetail(int $id): ?array {
        return $this->model->findProduct($id);
    }

    public function getProducers(bool $activeOnly = true): array {
        return $this->model->getProducers($activeOnly);
    }

    public function handleManageActions(): void {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }
        verifyCsrf();

        $action = inputStr($_POST, 'action');
        $producer = $this->model->ensureProducerProfile(currentUserId());

        if ($action === 'update_producer') {
            $bName = inputStr($_POST, 'business_name');
            $city = inputStr($_POST, 'city');
            if ($bName === '' || $city === '') {
                setFlash('error', t('error_required_fields'));
                return;
            }
            $this->model->updateProducer((int)$producer['id'], [
                'business_name' => $bName,
                'description'   => inputStr($_POST, 'description'),
                'phone'         => inputStr($_POST, 'phone'),
                'address'       => inputStr($_POST, 'address'),
                'city'          => $city,
                'profile_image' => handleImageUpload('profile_image', 'producers'),
            ]);
            setFlash('success', t('products_producer_updated'));
            redirect(moduleUrl('Products', 'views/FrontOffice/manage.php'));
        }

        if ($action === 'save_product') {
            $productId = inputInt($_POST, 'product_id');
            $name = inputStr($_POST, 'name');
            if ($name === '') {
                setFlash('error', t('error_required_fields'));
                return;
            }

            $category = inputStr($_POST, 'category', 'other');
            $season = inputStr($_POST, 'season', 'all_year');
            $status = inputStr($_POST, 'availability_status', 'available');
            if (!in_array($category, ProductModel::CATEGORIES, true)) $category = 'other';
            if (!in_array($season, ProductModel::SEASONS, true)) $season = 'all_year';
            if (!in_array($status, ProductModel::STATUSES, true)) $status = 'available';

            $payload = [
                'producer_id'         => (int)$producer['id'],
                'name'                => $name,
                'description'         => inputStr($_POST, 'description'),
                'category'            => $category,
                'price'               => max(0, inputFloat($_POST, 'price')),
                'quantity'            => max(0, inputFloat($_POST, 'quantity')),
                'unit'                => inputStr($_POST, 'unit', 'kg') ?: 'kg',
                'is_seasonal'         => !empty($_POST['is_seasonal']) ? 1 : 0,
                'season'              => $season,
                'harvest_region'      => inputStr($_POST, 'harvest_region'),
                'availability_status' => $status,
                'image'               => handleImageUpload('image', 'products'),
            ];

            if ($productId > 0) {
                $existing = $this->model->findProduct($productId);
                if (!$existing || (!isAdmin() && (int)$existing['producer_user_id'] !== currentUserId())) {
                    setFlash('error', t('auth_forbidden'));
                } else {
                    $this->model->updateProduct($productId, $payload);
                    setFlash('success', t('products_updated'));
                }
            } else {
                $this->model->createProduct($payload);
                setFlash('success', t('products_created'));
            }
            redirect(moduleUrl('Products', 'views/FrontOffice/manage.php'));
        }

        if ($action === 'delete_product') {
            $productId = inputInt($_POST, 'product_id');
            $existing = $this->model->findProduct($productId);
            if ($existing && (isAdmin() || (int)$existing['producer_user_id'] === currentUserId())) {
                $this->model->deleteProduct($productId);
                setFlash('success', t('products_deleted'));
            } else {
                setFlash('error', t('auth_forbidden'));
            }
            $back = inputStr($_POST, 'back') === 'admin'
                ? moduleUrl('Products', 'views/BackOffice/index.php')
                : moduleUrl('Products', 'views/FrontOffice/manage.php');
            redirect($back);
        }
    }

    public function getManageData(): array {
        $producer = $this->model->ensureProducerProfile(currentUserId());
        $editId = inputInt($_GET, 'edit');
        $editing = null;
        if ($editId > 0) {
            $cand = $this->model->findProduct($editId);
            if ($cand && (isAdmin() || (int)$cand['producer_user_id'] === currentUserId())) {
                $editing = $cand;
            }
        }
        return [
            'producer' => $producer,
            'products' => $this->model->getProducts('', '', '', false, isAdmin() ? null : (int)$producer['id']),
            'editing'  => $editing,
        ];
    }

    public function getAdminData(): array {
        return [
            'products'  => $this->model->getProducts(inputStr($_GET, 'q')),
            'producers' => $this->model->getProducers(false),
            'search'    => inputStr($_GET, 'q'),
        ];
    }
}
