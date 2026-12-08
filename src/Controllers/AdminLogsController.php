<?php
// src/Controllers/AdminLogsController.php

class AdminLogsController
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Affiche les logs des actions, avec filtres date, type et CP
     */
    public function index(): void
    {
        // Filtres reçus (facultatifs)
        $dateFrom = $_GET['date_from'] ?? '';
        $dateTo   = $_GET['date_to'] ?? '';
        $type     = $_GET['type'] ?? '';
        $userSam  = trim($_GET['user_sam'] ?? '');

        // Validation
        $validTypes = ['access', 'assignment', 'booking', 'floor', 'office', 'room', 'sector', 'team', 'user_profile'];
        if (!in_array($type, $validTypes, true)) {
            $type = '';
        }
        if ($dateFrom !== '' && !$this->isValidDate($dateFrom)) {
            $dateFrom = '';
        }
        if ($dateTo !== '' && !$this->isValidDate($dateTo)) {
            $dateTo = '';
        }
        // Normaliser le CP (alphanumérique)
        if ($userSam !== '' && !preg_match('/^[a-zA-Z0-9]+$/', $userSam)) {
            $userSam = '';
        }

        // Construction dynamique de la clause WHERE
        $where = [];
        $params = [];

        if ($dateFrom !== '') {
            $where[] = 'created_at >= ?';
            $params[] = $dateFrom . ' 00:00:00';
        }
        if ($dateTo !== '') {
            $where[] = 'created_at <= ?';
            $params[] = $dateTo . ' 23:59:59';
        }
        if ($type !== '') {
            $where[] = 'action_type = ?';
            $params[] = $type;
        }
        if ($userSam !== '') {
            $where[] = 'user_sam = ?';
            $params[] = $userSam;
        }

        $sql = "SELECT * FROM action_logs";
        if ($where) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        $sql .= " ORDER BY created_at DESC LIMIT 1000";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Variables exposées au template
        $filters = [
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
            'type'      => $type,
            'user_sam'  => $userSam,
        ];
        $types = $validTypes;

        $pageTitle = __('admin.logs');
        $db = $this->db;
        $uri = $_SERVER['REQUEST_URI'];
        include __DIR__ . '/../../templates/admin/layout.php';
        include __DIR__ . '/../../templates/admin/logs.php';
        include __DIR__ . '/../../templates/admin/layout_footer.php';
    }

    /**
     * Valide une date au format YYYY-MM-DD
     */
    private function isValidDate(string $date): bool
    {
        return Validator::isDate($date);
    }
}

?>