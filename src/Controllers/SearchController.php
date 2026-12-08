<?php
// src/Controllers/SearchController.php

class SearchController
{
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }

    /**
     * Recherche d'une personne ou équipe
     */
    public function search(): void
    {
        header('Content-Type: application/json');
        $q = trim($_GET['q'] ?? '');
        $type = $_GET['type'] ?? 'person';
        $date = $_SESSION['selected_date'] ?? date('Y-m-d');

        if (mb_strlen($q) < 2) { echo json_encode(['results' => []]); return; }

        $like = "%{$q}%";

        if ($type === 'team') {
            echo json_encode(['results' => $this->searchTeam($like)]);
        } else {
            echo json_encode(['results' => $this->searchPerson($like, $date)]);
        }
    }

    /**
     * Recherche d'une personne
     */
    private function searchPerson(string $like, string $date): array
    {
        $results = [];

        // Bureaux fixes (offices_assignments)
        $stmt = $this->db->prepare("
            SELECT o.id AS office_id, o.number, f.name AS floor_name, f.label AS floor_label,
                   s.id AS sector_id, s.name AS sector_name, s.label AS sector_label,
                   oa.user_display_name, oa.user_sam, 'fixed' AS type
            FROM offices_assignments oa
            JOIN offices o ON oa.office_id = o.id
            JOIN building_floors f ON o.floor_id = f.id
            JOIN building_sectors s ON o.sector_id = s.id
            WHERE oa.user_display_name LIKE ? OR oa.user_sam LIKE ?
            ORDER BY oa.user_display_name
        ");
        $stmt->execute([$like, $like]);
        $results = array_merge($results, $stmt->fetchAll(PDO::FETCH_ASSOC));

        // Réservations du jour (offices_bookings)
        $stmt = $this->db->prepare("
            SELECT o.id AS office_id, o.number, f.name AS floor_name, f.label AS floor_label,
                   s.id AS sector_id, s.name AS sector_name, s.label AS sector_label,
                   b.user_display_name, b.user_sam, b.period, 'booking' AS type
            FROM offices_bookings b
            JOIN offices o ON b.office_id = o.id
            JOIN building_floors f ON o.floor_id = f.id
            JOIN building_sectors s ON o.sector_id = s.id
            WHERE 
                (b.user_display_name LIKE ? OR b.user_sam LIKE ?)
                AND b.booking_date = ?
                AND b.cancelled_at IS NULL
            ORDER BY b.user_display_name
        ");
        $stmt->execute([$like, $like, $date]);
        $results = array_merge($results, $stmt->fetchAll(PDO::FETCH_ASSOC));

        return $results;
    }

    /**
     * Recherche d'une équipe
     */
    private function searchTeam(string $like): array
    {
        $stmt = $this->db->prepare("
            SELECT t.id, t.name AS team_name, t.ad_group,
                   GROUP_CONCAT(DISTINCT o.number ORDER BY o.number + 0 SEPARATOR ', ') AS offices,
                   f.name AS floor_name, f.label AS floor_label,
                   s.id AS sector_id, s.name AS sector_name, s.label AS sector_label
            FROM offices_team_restrictions otr
            JOIN teams t ON otr.team_id = t.id
            JOIN offices o ON otr.office_id = o.id
            JOIN building_floors f ON o.floor_id = f.id
            JOIN building_sectors s ON o.sector_id = s.id
            WHERE 
                t.name LIKE ? 
                OR t.ad_group LIKE ?
            GROUP BY t.id, t.name, t.ad_group, f.name, f.label, s.id, s.name
            ORDER BY t.name
        ");
        $stmt->execute([$like, $like]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($results as &$r) {
            $r['type'] = 'team';
        }
        unset($r);

        return $results;
    }
}

?>