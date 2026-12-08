<?php
// src/Controllers/AdminDashboardController.php

class AdminDashboardController
{
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }

    /**
     * Affichage du dashboard admin
     */
    public function index(): void
    {
        $stats = [
            'floors' => (int)$this->db->query("SELECT COUNT(*) FROM building_floors")->fetchColumn(),
            'sectors' => (int)$this->db->query("SELECT COUNT(*) FROM building_sectors")->fetchColumn(),
            'offices' => (int)$this->db->query("SELECT COUNT(*) FROM offices")->fetchColumn(),
            'offices_flex' => (int)$this->db->query("SELECT COUNT(*) FROM offices WHERE status IN ('flex_full','flex_partial')")->fetchColumn(),
            'offices_fixed' => (int)$this->db->query("SELECT COUNT(*) FROM offices WHERE status = 'fixed'")->fetchColumn(),
            'offices_closed' => (int)$this->db->query("SELECT COUNT(*) FROM offices WHERE status = 'closed'")->fetchColumn(),
            'rooms' => (int)$this->db->query("SELECT COUNT(*) FROM meeting_rooms")->fetchColumn(),
            'teams' => (int)$this->db->query("SELECT COUNT(*) FROM teams")->fetchColumn(),
            'bookings_today' => (int)$this->db->query("SELECT COUNT(*) FROM offices_bookings WHERE booking_date = CURDATE() AND cancelled_at IS NULL")->fetchColumn(),
            'bookings_week' => (int)$this->db->query("SELECT COUNT(*) FROM offices_bookings WHERE booking_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL (6 - WEEKDAY(CURDATE())) DAY) AND cancelled_at IS NULL")->fetchColumn(),
            'assignments' => (int)$this->db->query("SELECT COUNT(*) FROM offices_assignments")->fetchColumn(),
        ];
        $db = $this->db;
        $uri = $_SERVER['REQUEST_URI'];
        include __DIR__.'/../../templates/admin/layout.php';
        include __DIR__.'/../../templates/admin/dashboard.php';
        include __DIR__.'/../../templates/admin/layout_footer.php';
    }
}

?>