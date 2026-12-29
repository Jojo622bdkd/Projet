<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/models/WasteModel.php';

final class WasteController {
    private WasteModel $model;

    public function __construct() {
        $this->model = new WasteModel();
    }

    public function getCatalogData(): array {
        $search = inputStr($_GET, 'q');
        $city = inputStr($_GET, 'city');
        $category = inputStr($_GET, 'category');
        return [
            'offers'   => $this->model->getOffers($search, $city, $category, true),
            'cities'   => $this->model->getCities(),
            'search'   => $search,
            'city'     => $city,
            'category' => $category,
        ];
    }

    public function getDetail(int $id): ?array {
        return $this->model->findOffer($id);
    }

    public function handleReserve(int $offerId): void {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }
        requireLogin();
        verifyCsrf();

        $qty = max(1, inputInt($_POST, 'quantity', 1));
        if ($this->model->reserveOffer($offerId, currentUserId(), $qty)) {
            setFlash('success', t('waste_reserved_ok'));
            redirect(moduleUrl('Anti_Gaspillage', 'views/FrontOffice/reservations.php'));
        }
        setFlash('error', t('waste_qty_unavailable'));
        redirect(moduleUrl('Anti_Gaspillage', 'views/FrontOffice/detail.php', ['id' => $offerId]));
    }

    public function handleReservationAction(string $returnUrl): void {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }
        verifyCsrf();

        $action = inputStr($_POST, 'action');
        $resId = inputInt($_POST, 'reservation_id');
        if ($resId <= 0) {
            return;
        }

        if ($action === 'cancel_reservation') {
            $ok = $this->model->cancelReservation($resId, isAdmin() ? null : currentUserId());
            setFlash($ok ? 'success' : 'error', $ok ? t('waste_cancelled_ok') : t('auth_forbidden'));
            redirect($returnUrl);
        }

        if ($action === 'pickup_reservation') {
            $ok = $this->model->markPickedUp($resId, currentUserId(), isAdmin());
            setFlash($ok ? 'success' : 'error', $ok ? tStatus('picked_up') : t('auth_forbidden'));
            redirect($returnUrl);
        }
    }

    public function handleManageActions(bool $isBackOffice = false): void {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }
        verifyCsrf();

        $action = inputStr($_POST, 'action');
        $backUrl = $isBackOffice
            ? moduleUrl('Anti_Gaspillage', 'views/BackOffice/index.php')
            : moduleUrl('Anti_Gaspillage', 'views/FrontOffice/manage.php');

        if ($action === 'cancel_reservation' || $action === 'pickup_reservation') {
            $this->handleReservationAction($backUrl);
            return;
        }

        if ($action === 'save_offer') {
            $id = inputInt($_POST, 'offer_id');
            $title = inputStr($_POST, 'title');
            $store = inputStr($_POST, 'store_name');
            $city = inputStr($_POST, 'city');
            if ($title === '' || $store === '' || $city === '') {
                setFlash('error', t('error_required_fields'));
                return;
            }
            $category = inputStr($_POST, 'category', 'other');
            $status = inputStr($_POST, 'status', 'available');
            if (!in_array($category, WasteModel::CATEGORIES, true)) $category = 'other';
            if (!in_array($status, WasteModel::OFFER_STATUSES, true)) $status = 'available';

            $payload = [
                'merchant_id'        => currentUserId(),
                'title'              => $title,
                'description'        => inputStr($_POST, 'description'),
                'store_name'         => $store,
                'address'            => inputStr($_POST, 'address', $city),
                'city'               => $city,
                'category'           => $category,
                'original_price'     => max(0, inputFloat($_POST, 'original_price')),
                'discounted_price'   => max(0, inputFloat($_POST, 'discounted_price')),
                'quantity_available' => max(0, inputInt($_POST, 'quantity_available', 1)),
                'pickup_date'        => inputStr($_POST, 'pickup_date', date('Y-m-d')),
                'pickup_time_start'  => inputStr($_POST, 'pickup_time_start', '17:00'),
                'pickup_time_end'    => inputStr($_POST, 'pickup_time_end', '19:30'),
                'status'             => $status,
                'image'              => handleImageUpload('image', 'waste'),
            ];

            if ($id > 0) {
                $existing = $this->model->findOffer($id);
                if (!$existing || (!isAdmin() && (int)$existing['merchant_id'] !== currentUserId())) {
                    setFlash('error', t('auth_forbidden'));
                } else {
                    $this->model->updateOffer($id, $payload);
                    setFlash('success', t('waste_offer_updated'));
                }
            } else {
                $this->model->createOffer($payload);
                setFlash('success', t('waste_offer_created'));
            }
            redirect($backUrl);
        }

        if ($action === 'delete_offer') {
            $id = inputInt($_POST, 'offer_id');
            $existing = $this->model->findOffer($id);
            if ($existing && (isAdmin() || (int)$existing['merchant_id'] === currentUserId())) {
                $this->model->deleteOffer($id);
                setFlash('success', t('waste_offer_deleted'));
            } else {
                setFlash('error', t('auth_forbidden'));
            }
            redirect($backUrl);
        }
    }

    public function getUserReservations(): array {
        return $this->model->getReservationsByUser(currentUserId());
    }

    public function getManageData(): array {
        $editId = inputInt($_GET, 'edit');
        $editing = null;
        if ($editId > 0) {
            $cand = $this->model->findOffer($editId);
            if ($cand && (isAdmin() || (int)$cand['merchant_id'] === currentUserId())) {
                $editing = $cand;
            }
        }
        return [
            'offers'       => $this->model->getOffers('', '', '', false, isAdmin() ? null : currentUserId()),
            'reservations' => $this->model->getReservationsForMerchant(isAdmin() ? null : currentUserId()),
            'editing'      => $editing,
        ];
    }

    public function getAdminData(): array {
        return [
            'offers'       => $this->model->getOffers('', '', '', false, null),
            'reservations' => $this->model->getReservationsForMerchant(null),
        ];
    }
}
