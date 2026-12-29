<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/models/InventoryModel.php';

final class InventoryController {
    private InventoryModel $model;

    public function __construct() {
        $this->model = new InventoryModel();
    }

    public function handleActions(bool $isBackOffice = false): void {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }
        verifyCsrf();

        $action = inputStr($_POST, 'action');
        $userId = currentUserId();

        if ($action === 'save_item') {
            $id = inputInt($_POST, 'item_id');
            $name = inputStr($_POST, 'name');
            if ($name === '') {
                setFlash('error', t('error_required_fields'));
                return;
            }
            $category = inputStr($_POST, 'category', 'other');
            if (!in_array($category, InventoryModel::CATEGORIES, true)) $category = 'other';

            $payload = [
                'user_id'         => $userId,
                'name'            => $name,
                'category'        => $category,
                'quantity'        => max(0.01, inputFloat($_POST, 'quantity', 1)),
                'unit'            => inputStr($_POST, 'unit', 'pcs') ?: 'pcs',
                'expiration_date' => inputStr($_POST, 'expiration_date'),
                'purchase_date'   => inputStr($_POST, 'purchase_date'),
                'notes'           => inputStr($_POST, 'notes'),
            ];

            if ($id > 0) {
                $existing = $this->model->findById($id);
                if ($existing && (isAdmin() || (int)$existing['user_id'] === $userId)) {
                    $this->model->update($id, $payload);
                    setFlash('success', t('inventory_updated'));
                } else {
                    setFlash('error', t('auth_forbidden'));
                }
            } else {
                $this->model->create($payload);
                $this->model->generateRecipeIdeas($userId);
                setFlash('success', t('inventory_created'));
            }
            redirect(moduleUrl('Inventory', 'views/FrontOffice/index.php'));
        }

        if ($action === 'delete_item') {
            $id = inputInt($_POST, 'item_id');
            $existing = $this->model->findById($id);
            if ($existing && (isAdmin() || (int)$existing['user_id'] === $userId)) {
                $this->model->delete($id);
                setFlash('success', t('inventory_deleted'));
            } else {
                setFlash('error', t('auth_forbidden'));
            }
            redirect($isBackOffice
                ? moduleUrl('Inventory', 'views/BackOffice/index.php')
                : moduleUrl('Inventory', 'views/FrontOffice/index.php'));
        }

        if ($action === 'generate_ideas') {
            $count = $this->model->generateRecipeIdeas($userId);
            setFlash('success', t('inventory_ideas_generated', ['count' => $count]));
            redirect(moduleUrl('Inventory', 'views/FrontOffice/index.php'));
        }
    }

    public function getFrontData(): array {
        $userId = currentUserId();
        $filter = inputStr($_GET, 'filter', 'all');
        $editId = inputInt($_GET, 'edit');
        $editing = null;
        if ($editId > 0) {
            $cand = $this->model->findById($editId);
            if ($cand && (int)$cand['user_id'] === $userId) {
                $editing = $cand;
            }
        }
        return [
            'items'   => $this->model->getItemsByUser($userId, $filter),
            'stats'   => $this->model->getStats($userId),
            'ideas'   => $this->model->getRecipeIdeas($userId),
            'filter'  => $filter,
            'editing' => $editing,
        ];
    }

    public function getAdminData(): array {
        return ['items' => $this->model->getAllItems()];
    }
}
