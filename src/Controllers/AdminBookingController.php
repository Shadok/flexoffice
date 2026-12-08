<?php
// src/Controllers/AdminBookingController.php

class AdminBookingController
{
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }

    /**
     * Annulation réservation de bureau
     */
    public function cancel(int $id): void
    {
        header('Content-Type: application/json');
        $this->db->prepare("UPDATE offices_bookings SET cancelled_at=NOW() WHERE id=? AND cancelled_at IS NULL")->execute([$id]);
        echo json_encode(['success'=>true]);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'booking',
            "Annulation réservation (admin) : bureau / id {$id}"
        );
        unset( $logger );
    }

    /**
     * Annulation réservation de salle
     */
    public function cancelRoom(int $id): void
    {
        header('Content-Type: application/json');
        $this->db->prepare("UPDATE meeting_rooms_bookings SET cancelled_at=NOW() WHERE id=? AND cancelled_at IS NULL")->execute([$id]);
        echo json_encode(['success'=>true]);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'booking',
            "Annulation réservation (admin) : salle / id {$id}"
        );
        unset( $logger );
    }

    /**
     * Accueil admin réservations (bureaux + salles)
     */
    public function index(): void
    {
        $date = $_SESSION['selected_date'] ?? date('Y-m-d');
        $floorId = (int)($_GET['floor_id'] ?? 0);
        $sectorId = (int)($_GET['sector_id'] ?? 0);
        $status = $_GET['status'] ?? 'active';

        // Récupérer tous les étages et secteurs (pour les filtres)
        $floors = $this->db->query("SELECT id, name, label FROM building_floors ORDER BY sort_order, name")->fetchAll(PDO::FETCH_ASSOC);

        // Récupérer TOUS les secteurs avec leur floor_id (pour le filtrage dynamique)
        $sectors = $this->db->query("
            SELECT s.id, s.name, s.label, f.id AS floor_id, f.label AS floor_label, f.name AS floor_name
            FROM building_sectors s
            JOIN building_floors f ON f.id = s.floor_id 
            ORDER BY f.sort_order, f.label, s.label
        ")->fetchAll(PDO::FETCH_ASSOC);

        $pageTitle = __('admin.bookings');
        $db = $this->db;
        $uri = $_SERVER['REQUEST_URI'];

        include __DIR__.'/../../templates/admin/layout.php';
        include __DIR__.'/../../templates/admin/bookings.php';
        include __DIR__.'/../../templates/admin/layout_footer.php';
    }

    /**
     * Liste des réservations de bureaux et salles
     */
    public function list(): void
    {
        header('Content-Type: application/json');

        $date = $_SESSION['selected_date'] ?? date('Y-m-d');
        $floorId = (int)($_GET['floor_id'] ?? 0);
        $sectorId = (int)($_GET['sector_id'] ?? 0);
        $status = $_GET['status'] ?? '';
        $type = $_GET['type'] ?? ''; // 'desk', 'room', ou vide pour tous

        $isCancelled = ($status === 'cancelled');
        $filterAllStatus = ($status === '');
        $filterAllTypes = ($type === '');

        $bookings = [];

        // Réservations de bureaux
        if ($filterAllTypes || $type === 'desk') {
            $sql = "
                SELECT
                    b.id,
                    b.user_display_name,
                    b.user_sam,
                    b.period,
                    b.booking_date,
                    b.booked_by_sam,
                    b.booked_by_display_name, 
                    b.cancelled_at,
                    o.number AS office_number,
                    f.id AS floor_id, f.name AS floor_name, f.label AS floor_label,
                    s.id AS sector_id, s.name AS sector_name, s.label AS sector_label
                FROM offices_bookings b
                JOIN offices o ON b.office_id = o.id
                JOIN building_floors f ON o.floor_id = f.id
                JOIN building_sectors s ON o.sector_id = s.id
                WHERE b.booking_date = ?
            ";
            $params = [$date];
            if ($floorId)  { $sql .= " AND f.id = ?"; $params[] = $floorId; }
            if ($sectorId) { $sql .= " AND s.id = ?"; $params[] = $sectorId; }
            if ($isCancelled) {
                $sql .= " AND b.cancelled_at IS NOT NULL";
            } else if (!$filterAllStatus) {
                $sql .= " AND b.cancelled_at IS NULL";
            }
            $sql .= " ORDER BY o.number";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $deskBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($deskBookings as $b) {
                // Si c'est une réservation pour un tiers, on indique le SAM du commanditaire
                if ($b['user_sam'] === 'VISITEUR') { $b['user_sam'] .= ' (via ' . $b['booked_by_sam'] . ')'; }

                $bookings[] = [
                    'id' => $b['id'],
                    'type' => 'desk',
                    'location' => 'Bureau ' . $b['office_number'],
                    'floor_id' => $b['floor_id'],
                    'floor_label' => $b['floor_label'],
                    'floor_name' => $b['floor_name'],
                    'sector_id' => $b['sector_id'],
                    'sector_label' => $b['sector_label'],
                    'sector_name' => $b['sector_name'],
                    'user_display_name' => $b['user_display_name'],
                    'user_sam' => $b['user_sam'],
                    'slot' => ['full' => 'Journée', 'morning' => 'Matin', 'afternoon' => 'Après-midi'][$b['period']] ?? $b['period'],
                    'is_cancelled' => !empty($b['cancelled_at']),
                ];
            }
        }

        // Réservations de salles
        if ($filterAllTypes || $type === 'room') {
            $sql = "
                SELECT
                    rb.id,
                    rb.user_display_name,
                    rb.user_sam,
                    rb.start_time,
                    rb.end_time,
                    rb.booking_date,
                    rb.cancelled_at,
                    mr.name AS room_name, mr.label AS room_label,
                    f.id AS floor_id, f.name AS floor_name, f.label AS floor_label,
                    s.id AS sector_id, s.name AS sector_name, s.label AS sector_label
                FROM meeting_rooms_bookings rb
                JOIN meeting_rooms mr ON rb.room_id = mr.id
                JOIN building_floors f ON mr.floor_id = f.id
                JOIN building_sectors s ON mr.sector_id = s.id
                WHERE rb.booking_date = ?
            ";
            $params = [$date];
            if ($floorId)  { $sql .= " AND f.id = ?"; $params[] = $floorId; }
            if ($sectorId) { $sql .= " AND s.id = ?"; $params[] = $sectorId; }
            if ($isCancelled) {
                $sql .= " AND rb.cancelled_at IS NOT NULL";
            } else if (!$filterAllStatus) {
                $sql .= " AND rb.cancelled_at IS NULL";
            }
            $sql .= " ORDER BY rb.start_time";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $roomBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($roomBookings as $b) {
                $bookings[] = [
                    'id' => $b['id'],
                    'type' => 'room',
                    'location' => 'Salle ' . ($b['room_label'] ?: $b['room_name']),
                    'floor_id' => $b['floor_id'],
                    'floor_label' => $b['floor_label'],
                    'floor_name' => $b['floor_name'],
                    'sector_id' => $b['sector_id'],
                    'sector_label' => $b['sector_label'],
                    'sector_name' => $b['sector_name'],
                    'user_display_name' => $b['user_display_name'],
                    'user_sam' => $b['user_sam'],
                    'slot' => date('H:i', strtotime($b['start_time'])) . ' – ' . date('H:i', strtotime($b['end_time'])),
                    'is_cancelled' => !empty($b['cancelled_at']),
                ];
            }
        }

        echo json_encode(['bookings' => $bookings]);
    }
}

?>