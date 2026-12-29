<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/models/RecipeModel.php';

final class RecipesController {
    private RecipeModel $model;

    public function __construct() {
        $this->model = new RecipeModel();
    }

    public function getListData(bool $publishedOnly = true): array {
        $search = inputStr($_GET, 'q');
        $category = inputStr($_GET, 'category');
        $difficulty = inputStr($_GET, 'difficulty');

        return [
            'recipes'      => $this->model->getAll($search, $category, $difficulty, $publishedOnly),
            'search'       => $search,
            'category'     => $category,
            'difficulty'   => $difficulty,
            'categories'   => RecipeModel::CATEGORIES,
            'difficulties' => RecipeModel::DIFFICULTIES,
        ];
    }

    public function getDetail(int $id): ?array {
        return $this->model->findById($id);
    }

    public function canEdit(array $recipe): bool {
        if (!isLoggedIn()) {
            return false;
        }
        return isAdmin() || (int)$recipe['user_id'] === currentUserId();
    }

    private function parseIngredientsFromPost(): array {
        $names = $_POST['ingredient_name'] ?? [];
        $qtys = $_POST['ingredient_quantity'] ?? [];
        $units = $_POST['ingredient_unit'] ?? [];
        $result = [];
        if (!is_array($names)) {
            return $result;
        }
        foreach ($names as $idx => $name) {
            $clean = trim((string)$name);
            if ($clean === '') {
                continue;
            }
            $result[] = [
                'name'     => $clean,
                'quantity' => is_numeric($qtys[$idx] ?? null) ? (float)$qtys[$idx] : 0,
                'unit'     => trim((string)($units[$idx] ?? 'g')) ?: 'g',
            ];
        }
        return $result;
    }

    public function handleSave(?array $existing = null): ?string {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return null;
        }
        verifyCsrf();

        $title = inputStr($_POST, 'title');
        $description = inputStr($_POST, 'description');
        $instructions = inputStr($_POST, 'instructions');
        $category = inputStr($_POST, 'category', 'traditional');
        $difficulty = inputStr($_POST, 'difficulty', 'easy');
        $status = inputStr($_POST, 'status', 'published');

        if (!in_array($category, RecipeModel::CATEGORIES, true)) $category = 'traditional';
        if (!in_array($difficulty, RecipeModel::DIFFICULTIES, true)) $difficulty = 'easy';
        if (!in_array($status, ['published', 'draft', 'archived'], true)) $status = 'published';

        if ($title === '' || $description === '' || $instructions === '') {
            return t('error_required_fields');
        }

        $image = handleImageUpload('image', 'recipes');
        $payload = [
            'user_id'                 => $existing ? (int)$existing['user_id'] : currentUserId(),
            'title'                   => $title,
            'description'             => $description,
            'category'                => $category,
            'preparation_time'        => max(0, inputInt($_POST, 'preparation_time')),
            'cooking_time'            => max(0, inputInt($_POST, 'cooking_time')),
            'difficulty'              => $difficulty,
            'servings'                => max(1, inputInt($_POST, 'servings', 4)),
            'instructions'            => $instructions,
            'nutritional_information' => inputStr($_POST, 'nutritional_information'),
            'allergens'               => inputStr($_POST, 'allergens'),
            'status'                  => isAdmin() ? $status : 'published',
            'image'                   => $image,
        ];
        $ingredients = $this->parseIngredientsFromPost();

        if ($existing) {
            $this->model->update((int)$existing['id'], $payload, $ingredients);
            setFlash('success', t('recipes_updated'));
            redirect(moduleUrl('Recipes', 'views/FrontOffice/detail.php', ['id' => (int)$existing['id']]));
        } else {
            $newId = $this->model->create($payload, $ingredients);
            setFlash('success', t('recipes_created'));
            redirect(moduleUrl('Recipes', 'views/FrontOffice/detail.php', ['id' => $newId]));
        }
    }

    public function handleDelete(bool $isBackOffice = false): void {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }
        verifyCsrf();

        $id = inputInt($_POST, 'recipe_id');
        if ($id <= 0) {
            return;
        }
        $recipe = $this->model->findById($id);
        if (!$recipe) {
            setFlash('error', t('recipes_not_found'));
        } elseif (!$this->canEdit($recipe)) {
            setFlash('error', t('auth_forbidden'));
        } else {
            $this->model->delete($id);
            setFlash('success', t('recipes_deleted'));
        }

        if ($isBackOffice) {
            redirect(moduleUrl('Recipes', 'views/BackOffice/index.php'));
        }
        redirect(moduleUrl('Recipes', 'views/FrontOffice/index.php'));
    }
}
