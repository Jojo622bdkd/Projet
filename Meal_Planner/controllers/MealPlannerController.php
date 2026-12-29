<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/models/MealPlanModel.php';

final class MealPlannerController {
    private MealPlanModel $model;

    public function __construct() {
        $this->model = new MealPlanModel();
    }

    public function handleActions(bool $isBackOffice = false): void {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }
        verifyCsrf();

        $action = inputStr($_POST, 'action');
        $userId = currentUserId();

        if ($action === 'save_plan') {
            $planId = inputInt($_POST, 'plan_id');
            $title = inputStr($_POST, 'title');
            $start = inputStr($_POST, 'start_date', date('Y-m-d'));
            $end = inputStr($_POST, 'end_date', date('Y-m-d', strtotime('+6 days')));
            if ($title === '') {
                setFlash('error', t('error_required_fields'));
                return;
            }
            $payload = [
                'user_id'       => $userId,
                'title'         => $title,
                'start_date'    => $start,
                'end_date'      => $end,
                'weekly_budget' => max(0, inputFloat($_POST, 'weekly_budget')),
                'notes'         => inputStr($_POST, 'notes'),
            ];

            if ($planId > 0) {
                $existing = $this->model->findPlan($planId);
                if ($existing && (isAdmin() || (int)$existing['user_id'] === $userId)) {
                    $this->model->updatePlan($planId, $payload);
                    setFlash('success', t('planner_updated'));
                    redirect(moduleUrl('Meal_Planner', 'views/FrontOffice/index.php', ['plan' => $planId]));
                }
                setFlash('error', t('auth_forbidden'));
            } else {
                $newId = $this->model->createPlan($payload);
                setFlash('success', t('planner_created'));
                redirect(moduleUrl('Meal_Planner', 'views/FrontOffice/index.php', ['plan' => $newId]));
            }
        }

        if ($action === 'delete_plan') {
            $planId = inputInt($_POST, 'plan_id');
            $existing = $this->model->findPlan($planId);
            if ($existing && (isAdmin() || (int)$existing['user_id'] === $userId)) {
                $this->model->deletePlan($planId);
                setFlash('success', t('planner_deleted'));
            } else {
                setFlash('error', t('auth_forbidden'));
            }
            redirect($isBackOffice
                ? moduleUrl('Meal_Planner', 'views/BackOffice/index.php')
                : moduleUrl('Meal_Planner', 'views/FrontOffice/index.php'));
        }

        if ($action === 'add_meal') {
            $planId = inputInt($_POST, 'meal_plan_id');
            $recipeId = inputInt($_POST, 'recipe_id');
            $date = inputStr($_POST, 'meal_date', date('Y-m-d'));
            $type = inputStr($_POST, 'meal_type', 'lunch');
            $servings = max(1, inputInt($_POST, 'servings', 2));
            if (!in_array($type, MealPlanModel::MEAL_TYPES, true)) $type = 'lunch';

            $plan = $this->model->findPlan($planId);
            if ($plan && $recipeId > 0 && (isAdmin() || (int)$plan['user_id'] === $userId)) {
                $this->model->addMealItem($planId, $recipeId, $date, $type, $servings);
                setFlash('success', t('planner_meal_added'));
            } else {
                setFlash('error', t('auth_forbidden'));
            }
            redirect(moduleUrl('Meal_Planner', 'views/FrontOffice/index.php', ['plan' => $planId]));
        }

        if ($action === 'delete_meal') {
            $itemId = inputInt($_POST, 'item_id');
            $item = $this->model->findMealItem($itemId);
            if ($item && (isAdmin() || (int)$item['owner_id'] === $userId)) {
                $this->model->deleteMealItem($itemId);
                setFlash('success', t('planner_meal_removed'));
                redirect(moduleUrl('Meal_Planner', 'views/FrontOffice/index.php', ['plan' => (int)$item['meal_plan_id']]));
            }
            setFlash('error', t('auth_forbidden'));
            redirect(moduleUrl('Meal_Planner', 'views/FrontOffice/index.php'));
        }
    }

    public function getFrontData(): array {
        $userId = currentUserId();
        $plans = $this->model->getPlansByUser($userId);
        $selectedId = inputInt($_GET, 'plan');
        $activePlan = null;

        if ($selectedId > 0) {
            foreach ($plans as $p) {
                if ((int)$p['id'] === $selectedId) {
                    $activePlan = $p;
                    break;
                }
            }
        }
        if (!$activePlan && !empty($plans)) {
            $activePlan = $plans[0];
        }

        $items = $activePlan ? $this->model->getPlanItems((int)$activePlan['id']) : [];
        $grouped = [];
        foreach ($items as $it) {
            $grouped[$it['meal_date']][] = $it;
        }

        return [
            'plans'      => $plans,
            'activePlan' => $activePlan,
            'grouped'    => $grouped,
            'recipes'    => $this->model->getAvailableRecipes(),
        ];
    }

    public function getShoppingData(int $planId): ?array {
        $plan = $this->model->findPlan($planId);
        if (!$plan) {
            return null;
        }
        if (!isAdmin() && (int)$plan['user_id'] !== currentUserId()) {
            setFlash('error', t('auth_forbidden'));
            redirect(moduleUrl('Meal_Planner', 'views/FrontOffice/index.php'));
        }
        return [
            'plan'  => $plan,
            'items' => $this->model->getDynamicShoppingList($planId),
        ];
    }

    public function getAdminData(): array {
        return ['plans' => $this->model->getAllPlans()];
    }
}
