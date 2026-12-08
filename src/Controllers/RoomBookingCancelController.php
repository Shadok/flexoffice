<?php
// src/Controllers/RoomBookingCancelController.php

class RoomBookingCancelController
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Annulation d'une réservation de salle de réunion, via le site web
     */
    public function executeCancel(string $token): void
    {
        $booking = $this->getBookingByToken($token);
        if (!$booking) {
            http_response_code(404);
            $message = __('cancel.msg.room_not_found');
            $success = false;
            include __DIR__ . '/../../templates/room_booking_cancel_confirm.php';
            return;
        }

        // Annuler la réservation
        $stmt = $this->db->prepare("
            UPDATE meeting_rooms_bookings
            SET cancelled_at = NOW()
            WHERE cancel_token = ?
        ");
        $stmt->execute([$token]);

        // Envoyer le mail de confirmation d'annulation
        if (!empty($booking['user_email'])) {
            $mailService = new MailService(require __DIR__ . '/../../config/mail.php', $this->db);
            $mailService->sendRoomBookingCancellation(
                $booking,
                [
                    'sam'          => $booking['user_sam'],
                    'display_name' => $booking['user_display_name'],
                    'email'        => $booking['user_email'],
                ],
                [
                    'name'        => $booking['room_label'] ?? $booking['room_name'],
                    'floor_name'  => $booking['floor_label'] ?? $booking['floor_name'],
                    'sector_name' => $booking['sector_label'] ?? $booking['sector_name'],
                ]
            );
        }

        // Afficher la confirmation
        $message = __('cancel.msg.room_cancelled');
        $success = true;
        include __DIR__ . '/../../templates/room_booking_cancel_confirm.php';

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $booking['user_sam'],
            'booking',
            "Annulation salle : id {$booking['id']} / {$booking['room_label']} / {$booking['floor_label']} {$booking['sector_label']} / {$booking['booking_date']} {$booking['start_time']} -> {$booking['end_time']}"
        );
        unset( $logger );
    }

    /**
     * Récupération des informations de la réservation d'une salle à partir de son token
     */
    private function getBookingByToken(string $token): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                rb.id,
                rb.user_sam,
                rb.user_display_name,
                rb.user_email,
                rb.booking_date,
                rb.start_time,
                rb.end_time,
                rb.subject,
                mr.name AS room_name,
                mr.label AS room_label,
                f.name AS floor_name,
                f.label AS floor_label,
                s.name AS sector_name,
                s.label AS sector_label
            FROM meeting_rooms_bookings rb
            JOIN meeting_rooms mr ON mr.id = rb.room_id
            JOIN building_floors f ON f.id = mr.floor_id
            JOIN building_sectors s ON s.id = mr.sector_id
            WHERE rb.cancel_token = ?
            AND rb.cancelled_at IS NULL 
            AND CONCAT( rb.booking_date, ' ', rb.start_time ) > NOW() 
            LIMIT 1
        ");
        $stmt->execute([$token]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    /**
     * Demande d'annulation d'une réservation de salle de réunion, via un lien mail (écran de confirmation)
     */
    public function showConfirmation(string $token): void
    {
        $booking = $this->getBookingByToken($token);
        if (!$booking) {
            http_response_code(404);
            $message = __('cancel.msg.room_not_found');
            $success = false;
        }

        include __DIR__ . '/../../templates/room_booking_cancel_confirm.php';
    }
}
?>