<?php
// src/Controllers/BookingCancelController.php

class BookingCancelController
{
    private PDO $db;
    private array $appConfig;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->appConfig = require __DIR__ . '/../../config/app.php';
    }

    /**
     * Annulation d'une réservation de bureau, via le site web
     */
    public function executeCancel(string $token): void
    {
        $booking = $this->getBookingByToken($token);
        if (!$booking) {
            http_response_code(404);
            $message = __('cancel.msg.not_found');
            $success = false;
            include __DIR__ . '/../../templates/booking_cancel_confirm.php';
            return;
        }

        // Refus si le créneau est déjà passé ou en cours
        if ($this->isBookingStarted($booking)) {
            http_response_code(403);
            $message = __('cancel.msg.too_late');
            $success = false;
            include __DIR__ . '/../../templates/booking_cancel_confirm.php';
            return;
        }

        $this->db->prepare("UPDATE offices_bookings SET cancelled_at = NOW() WHERE id = ?")->execute([$booking['id']]);

        // Mail de confirmation d'annulation
        if (!empty($booking['user_email'])) {
            $mailService = new MailService(require __DIR__ . '/../../config/mail.php', $this->db);
            $mailService->sendBookingCancellation(
                $booking,
                [
                    'sam'          => $booking['user_sam'],
                    'display_name' => $booking['user_display_name'],
                    'email'        => $booking['user_email'],
                ],
                ['number' => $booking['office_number']]
            );
        }

        $message = __('cancel.msg.office_cancelled', ['number' => $booking['office_number']]);
        $success = true;
        include __DIR__ . '/../../templates/booking_cancel_confirm.php';

        // Journalisation
        $logger = new Logger($this->db);
        if ($booking['user_sam'] === 'VISITEUR') {
            $logger->log(
                $booking['booked_by_sam'],
                'booking',
                "Annulation bureau : id {$booking['id']} / tiers {$booking['user_display_name']} / {$booking['office_number']} / {$booking['floor_label']} {$booking['sector_label']} / {$booking['booking_date']} {$booking['period']}"
            );
        } else {
            $logger->log(
                $booking['user_sam'],
                'booking',
                "Annulation bureau : id {$booking['id']} / {$booking['office_number']} / {$booking['floor_label']} {$booking['sector_label']} / {$booking['booking_date']} {$booking['period']}"
            );
        }
        unset($logger);
    }

    /**
     * Récupération des informations de la réservation d'un bureau à partir de son token
     */
    private function getBookingByToken(string $token): ?array
    {
        $stmt = $this->db->prepare("
            SELECT b.*, o.number AS office_number, f.name AS floor_name, f.label AS floor_label, s.name AS sector_name, s.label AS sector_label
            FROM offices_bookings b
            JOIN offices o ON b.office_id = o.id
            JOIN building_floors f ON o.floor_id = f.id
            JOIN building_sectors s ON o.sector_id = s.id
            WHERE b.cancel_token = ? AND b.cancelled_at IS NULL
        ");
        $stmt->execute([$token]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    /**
     * Demande d'annulation d'une réservation de bureau, via un lien mail (écran de confirmation)
     */
    public function showConfirmation(string $token): void
    {
        $booking = $this->getBookingByToken($token);

        if (!$booking) {
            http_response_code(404);
            $message = __('cancel.msg.not_found');
            $success = false;
        }
        // Empêcher la confirmation d'une réservation déjà passée ou en cours
        else if ($this->isBookingStarted($booking)) {
            http_response_code(403);
            $message = __('cancel.msg.too_late');
            $success = false;
        }

        include __DIR__ . '/../../templates/booking_cancel_confirm.php';
    }

    /**
     * Une réservation est-elle déjà passée ou entamée ?
     */
    private function isBookingStarted(array $booking): bool
    {
        $startTime = $booking['period'] === 'afternoon'
            ? $this->appConfig['booking_afternoon_start']
            : $this->appConfig['booking_morning_start'];

        $start = new DateTime($booking['booking_date'] . ' ' . $startTime);

        return $start <= new DateTime();
    }
}

?>