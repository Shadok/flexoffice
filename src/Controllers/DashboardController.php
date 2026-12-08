<?php
// src/Controllers/DashboardController.php

class DashboardController
{
    private PDO $db;
    private array $appConfig;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->appConfig = require __DIR__ . '/../../config/app.php';
    }

    /**
     * Affichage du dashboard
     */
    public function index(): void
    {
        $user           = $_SESSION['user'];
        $indexMessage   = $this->appConfig['index_message'] ?? '';
        $selectedDate   = $_SESSION['selected_date'] ?? date('Y-m-d');
        if (!Validator::isDate($selectedDate)) $selectedDate = date('Y-m-d');

        // Prochaines réservations de bureaux
        $stmt = $this->db->prepare("
            SELECT
                b.id,
                b.booking_date,
                b.period,
                o.number AS office_number,
                f.name AS floor_name,
                f.label AS floor_label,
                s.id AS sector_id,
                s.name AS sector_name,
                s.label AS sector_label
            FROM offices_bookings b
            JOIN offices o ON b.office_id = o.id
            JOIN building_floors f ON o.floor_id = f.id
            JOIN building_sectors s ON o.sector_id = s.id
            WHERE
                b.user_sam = :sam
                AND (
                    -- Réservations sur les prochains jours
                    b.booking_date > CURDATE()
                    OR
                    -- Réservations du jour : on vérifie que le créneau n'a pas encore commencé
                    (
                        b.booking_date = CURDATE()
                        AND (
                            -- Créneau morning : doit être avant l'heure de début de l'après-midi
                            (b.period = 'morning' AND TIME(CURTIME()) < :morning_start)
                            OR
                            -- Créneau afternoon : doit être avant l'heure de début de l'après-midi
                            (b.period = 'afternoon' AND TIME(CURTIME()) < :afternoon_start)
                            OR
                            -- Créneau full : doit être avant l'heure de début du matin
                            (b.period = 'full' AND TIME(CURTIME()) < :morning_start)
                        )
                    )
                )
                AND b.cancelled_at IS NULL
            ORDER BY b.booking_date ASC, b.period ASC
            LIMIT 10
        ");
        $stmt->execute([
            ':sam' => $user['sam'],
            ':morning_start' => $this->appConfig['booking_morning_start'],
            ':afternoon_start' => $this->appConfig['booking_afternoon_start']
        ]);
        $upcomingBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Prochaines réservations de salles de réunion
        $stmt = $this->db->prepare("
            SELECT
                rb.id,
                rb.booking_date,
                rb.start_time,
                rb.end_time,
                rb.subject,
                mr.name AS room_name,
                mr.label AS room_label,
                mr.capacity,
                f.name AS floor_name,
                f.label AS floor_label,
                s.id AS sector_id,
                s.name AS sector_name,
                s.label AS sector_label
            FROM meeting_rooms_bookings rb
            JOIN meeting_rooms mr ON mr.id = rb.room_id
            JOIN building_floors f ON f.id = mr.floor_id
            JOIN building_sectors s ON s.id = mr.sector_id
            WHERE 
                rb.user_sam = ?
                AND CONCAT( rb.booking_date, ' ', rb.start_time ) > NOW() 
                AND rb.cancelled_at IS NULL
            ORDER BY rb.booking_date ASC, rb.start_time ASC
            LIMIT 10
        ");
        $stmt->execute([$user['sam']]);
        $upcomingRoomBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Réservations de bureaux pour aujourd'hui
        $stmt = $this->db->prepare("
            SELECT
                b.id,
                b.booking_date,
                b.period,
                o.id AS office_id,
                o.number AS office_number,
                f.id AS floor_id,
                f.name AS floor_name,
                f.label AS floor_label,
                s.id AS sector_id,
                s.name AS sector_name,
                s.label AS sector_label
            FROM offices_bookings b
            JOIN offices o ON o.id = b.office_id
            JOIN building_floors f ON f.id = o.floor_id
            JOIN building_sectors s ON s.id = o.sector_id
            WHERE
                b.user_sam = :sam
                AND b.booking_date = :selected_date
                AND b.cancelled_at IS NULL
                -- Pour aujourd'hui, masquer le créneau du matin
                -- une fois l'après-midi commencé
                AND (
                    b.period IN ('full', 'afternoon')
                    OR (
                        b.period = 'morning'
                        AND (
                            b.booking_date <> CURDATE()
                            OR CURTIME() < CAST(:afternoon_start AS TIME)
                        )
                    )
                )
            ORDER BY CASE b.period
                WHEN 'full' THEN 1
                WHEN 'morning' THEN 2
                WHEN 'afternoon' THEN 3
                ELSE 4
            END
        ");
        $stmt->execute([
            ':sam'             => $user['sam'],
            ':selected_date'   => $selectedDate,
            ':afternoon_start' => $this->appConfig['booking_afternoon_start'],
        ]);
        $todayBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Réservations de salles pour aujourd'hui
        $stmt = $this->db->prepare("
            SELECT
                rb.id, rb.booking_date, rb.start_time, rb.end_time, rb.subject,
                mr.name AS room_name, mr.label AS room_label,
                f.name AS floor_name, f.label AS floor_label, 
                s.id AS sector_id, s.name AS sector_name, s.label AS sector_label
            FROM meeting_rooms_bookings rb
            JOIN meeting_rooms mr ON rb.room_id = mr.id
            JOIN building_floors f ON f.id = mr.floor_id
            JOIN building_sectors s ON s.id = mr.sector_id
            WHERE 
                rb.user_sam = ?
                AND rb.booking_date = ?
                AND CONCAT( rb.booking_date, ' ', rb.end_time ) > NOW() 
                AND rb.cancelled_at IS NULL
            ORDER BY rb.start_time ASC
        ");
        $stmt->execute([$user['sam'], $selectedDate]);
        $todayRoomBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Bureau en fixe ?
        $stmt = $this->db->prepare("
            SELECT 
                o.number AS office_number, 
                f.name AS floor_name, f.label AS floor_label, 
                s.id AS sector_id, s.name AS sector_name, s.label AS sector_label 
            FROM offices_assignments oa 
            JOIN offices o ON oa.office_id=o.id 
            JOIN building_floors f ON o.floor_id=f.id 
            JOIN building_sectors s ON o.sector_id=s.id 
            WHERE 
                oa.user_sam=? 
            LIMIT 1
        ");
        $stmt->execute([$user['sam']]); $fixedOffice = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        // Statistiques
        $totalFlex = (int)$this->db->query("SELECT COUNT(*) FROM offices WHERE status IN ('flex_full','flex_partial')")->fetchColumn();
        $stmt = $this->db->prepare("SELECT COUNT(DISTINCT office_id) FROM offices_bookings WHERE booking_date=? AND cancelled_at IS NULL"); $stmt->execute([$selectedDate]); $booked = (int)$stmt->fetchColumn();
        $stats = ['total_flex'=>$totalFlex, 'booked_today'=>$booked, 'available_today'=>$totalFlex-$booked, 'occupancy_rate'=>$totalFlex>0 ? round(($booked/$totalFlex)*100) : 0];
        $floors = $this->db->query("SELECT id, name, label FROM building_floors ORDER BY sort_order, name")->fetchAll(PDO::FETCH_ASSOC);

        // Réservations faites pour des tiers
        $stmt = $this->db->prepare("
            SELECT 
                b.id, b.booking_date, b.period, b.user_display_name AS guest_name, 
                o.number AS office_number, 
                f.name AS floor_name, f.label AS floor_label, 
                s.id AS sector_id, s.name AS sector_name, s.label AS sector_label 
            FROM offices_bookings b 
            JOIN offices o ON b.office_id=o.id 
            JOIN building_floors f ON o.floor_id=f.id 
            JOIN building_sectors s ON o.sector_id=s.id 
            WHERE 
                b.booked_by_sam=? 
                AND b.booking_date >= CURDATE() 
                AND b.cancelled_at IS NULL 
            ORDER BY b.booking_date ASC 
            LIMIT 10");
        $stmt->execute([$user['sam']]);
        $guestBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $pageTitle = __('nav.home');
        $extraCss = ['dashboard.min.css'];
        $extraJs = ['dashboard.min.js','search.min.js'];
        $uri = $_SERVER['REQUEST_URI'];
        include __DIR__.'/../../templates/layout.php';
        include __DIR__.'/../../templates/dashboard.php';
        include __DIR__.'/../../templates/layout_footer.php';
    }
}

?>