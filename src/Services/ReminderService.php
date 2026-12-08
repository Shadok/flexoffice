<?php
// src/Services/ReminderService.php

class ReminderService
{
    private PDO $db;
    private MailService $mailService;

    public function __construct(PDO $db, MailService $mailService)
    {
        $this->db = $db;
        $this->mailService = $mailService;
    }

    /**
     * Rappels la veille de la réservation de bureaux
     */
    public function sendReminders(): void
    {
        $tomorrow = date('Y-m-d', strtotime('+1 day'));

        $stmt = $this->db->prepare("
            SELECT b.*, o.number AS office_number, f.name AS floor_name, f.label as floor_label, s.name AS sector_name, s.label as sector_label
            FROM offices_bookings b
            JOIN offices o ON b.office_id = o.id
            JOIN building_floors f ON o.floor_id = f.id
            JOIN building_sectors s ON o.sector_id = s.id
            WHERE 
                b.booking_date = ? 
                AND b.cancelled_at IS NULL 
                AND b.reminder_sent_at IS NULL 
                AND b.user_email != ''
        ");
        $stmt->execute([$tomorrow]);
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($bookings as $booking) {
            $this->mailService->sendBookingReminder( $booking, [
                'sam' => $booking['user_sam'],
                'display_name' => $booking['user_display_name'],
                'email' => $booking['user_email']
            ],
            [
                'number' => $booking['office_number'],
                'floor_name' => $booking['floor_name'],
                'floor_label' => $booking['floor_label'],
                'sector_name' => $booking['sector_name'],
                'sector_label' => $booking['sector_label']
            ]);
            $this->db->prepare("UPDATE offices_bookings SET reminder_sent_at = NOW() WHERE id = ?")->execute([$booking['id']]);
        }

        echo count( $bookings ) . " rappel(s) de bureau envoyé(s).\n";
    }

    /**
     * Rappels la veille de la réservation de salles
     */
    public function sendRoomReminders(): void
    {
        $tomorrow = date('Y-m-d', strtotime('+1 day'));

        $stmt = $this->db->prepare("
            SELECT rb.*,
                mr.name AS room_name, mr.label AS room_label,
                mr.capacity,
                f.name AS floor_name, f.label AS floor_label,
                s.name AS sector_name, s.label AS sector_label
            FROM meeting_rooms_bookings rb
            JOIN meeting_rooms mr ON rb.room_id = mr.id
            JOIN building_floors f ON mr.floor_id = f.id
            JOIN building_sectors s ON mr.sector_id = s.id
            WHERE 
                rb.booking_date = ?
                AND rb.cancelled_at IS NULL
                AND rb.reminder_sent_at IS NULL
                AND rb.user_email != ''
        ");
        $stmt->execute([$tomorrow]);
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($bookings as $booking) {
            $this->mailService->sendRoomBookingReminder($booking, [
                'sam'          => $booking['user_sam'],
                'display_name' => $booking['user_display_name'],
                'email'        => $booking['user_email'],
            ], [
                'name'        => $booking['room_label'] ?? $booking['room_name'],
                'floor_name'  => $booking['floor_label'] ?? $booking['floor_name'],
                'sector_name' => $booking['sector_label'] ?? $booking['sector_name'],
                'capacity'    => $booking['capacity'],
            ], 'day_before');

            $this->db
                ->prepare("UPDATE meeting_rooms_bookings SET reminder_sent_at = NOW() WHERE id = ?")
                ->execute([$booking['id']]);
        }

        echo count($bookings) . " rappel(s) de salle (veille) envoyé(s).\n";
    }

    /**
     * Rappels 30 minutes avant le début de réservation de salles
     */
    public function sendRoomRemindersImminent(): void
    {
        // Fenêtre : maintenant → +30 min. Le champ reminder_imminent_sent_at
        // évite les doublons entre deux exécutions
        $stmt = $this->db->prepare("
            SELECT rb.*,
                mr.name AS room_name, mr.label AS room_label,
                mr.capacity,
                f.name AS floor_name, f.label AS floor_label,
                s.name AS sector_name, s.label AS sector_label
            FROM meeting_rooms_bookings rb
            JOIN meeting_rooms mr ON rb.room_id = mr.id
            JOIN building_floors f ON mr.floor_id = f.id
            JOIN building_sectors s ON mr.sector_id = s.id
            WHERE 
                rb.booking_date = CURDATE()
                AND rb.cancelled_at IS NULL
                AND rb.reminder_imminent_sent_at IS NULL
                AND rb.user_email != ''
                AND TIMESTAMP(rb.booking_date, rb.start_time)
                    BETWEEN NOW() AND (NOW() + INTERVAL 30 MINUTE)
        ");
        $stmt->execute();
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($bookings as $booking) {
            $this->mailService->sendRoomBookingReminder($booking, [
                'sam'          => $booking['user_sam'],
                'display_name' => $booking['user_display_name'],
                'email'        => $booking['user_email'],
            ], [
                'name'        => $booking['room_label'] ?? $booking['room_name'],
                'floor_name'  => $booking['floor_label'] ?? $booking['floor_name'],
                'sector_name' => $booking['sector_label'] ?? $booking['sector_name'],
                'capacity'    => $booking['capacity'],
            ], 'imminent');

            $this->db
                ->prepare("UPDATE meeting_rooms_bookings SET reminder_imminent_sent_at = NOW() WHERE id = ?")
                ->execute([$booking['id']]);
        }

        echo count($bookings) . " rappel(s) de salle (30 min) envoyé(s).\n";
    }
}

?>