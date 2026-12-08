<?php
// src/Controllers/FloorController.php

class FloorController
{
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }

    /**
     * Affichage d'un étage
     */
    public function show(int $floorId): void
    {
        $stmt = $this->db->prepare("SELECT * FROM building_floors WHERE id = ?"); $stmt->execute([$floorId]);
        $floor = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$floor) { http_response_code(404); echo "Étage introuvable."; return; }

        $today = $_SESSION['selected_date'] ?? date('Y-m-d');
        $stmt = $this->db->prepare("
            SELECT 
                s.*, 
                (
                    SELECT COUNT(*) 
                    FROM offices o 
                    WHERE 
                        o.sector_id = s.id 
                        AND o.status IN ('flex_full','flex_partial')
                ) AS total_flex, 
                (
                    SELECT COUNT(DISTINCT b.office_id) 
                    FROM offices_bookings b 
                    JOIN offices o ON b.office_id = o.id 
                    WHERE 
                        o.sector_id = s.id 
                        AND b.booking_date = :today 
                        AND b.cancelled_at IS NULL
                ) AS booked_today 
            FROM building_sectors s 
            WHERE 
                s.floor_id = :floor_id 
            ORDER BY s.sort_order, s.name
        ");
        $stmt->execute([':floor_id' => $floorId, ':today' => $today]);
        $sectors = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($sectors as &$s) {
            $s['available'] = $s['total_flex'] - $s['booked_today'];
        }

        $pageTitle = __('floor.title', ['floor' => $floor['label']]);
        $extraCss = ['plan.min.css'];
        $uri = $_SERVER['REQUEST_URI'];
        $selectedDate = $today;

        include __DIR__.'/../../templates/layout.php';
        include __DIR__.'/../../templates/floor_view.php';
        include __DIR__.'/../../templates/layout_footer.php';
    }
}

?>