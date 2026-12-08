<?php
// src/Services/MailService.php

class MailService
{
    private array $config;
    private string $siteName;
    private ?UserPreferences $preferences;

    /**
     * @param PDO|null $db Permet de retrouver la langue du destinataire ;
     *                     sans connexion, les e-mails partent dans la langue par défaut.
     */
    public function __construct(array $config, ?PDO $db = null) {
        $this->config = $config;
        $this->config['app_url'] = rtrim($this->config['app_url'] ?? '', '/');
        $appConfig = require __DIR__.'/../../config/app.php';
        $this->siteName = $appConfig['site_name'] ?? '';
        $this->preferences = $db !== null ? new UserPreferences($db) : null;
    }

    /**
     * Langue dans laquelle écrire à un destinataire : celle qu'il a choisie dans
     * son profil, sinon la langue par défaut de l'application.
     */
    private function localeFor(array $user): string
    {
        if (Language::isSupported($user['locale'] ?? null)) {
            return $user['locale'];
        }

        try {
            $locale = $this->preferences?->locale($user['sam'] ?? null);
        } catch (Throwable $e) {
            error_log('Preference de langue indisponible : ' . $e->getMessage());
            $locale = null;
        }

        return $locale ?? Language::defaultLocale();
    }

    /**
     * Récupération du label d'une période à partir de son index
     */
    private function periodLabel(string $locale, string $p): string {
        return Language::translate($locale, 'period.' . $p);
    }

    /**
     * Préfixe le sujet des mails avec le nom du site
     */
    private function prefixSubject(string $subject): string {
        return $this->siteName ? "[{$this->siteName}] $subject" : $subject;
    }

    /**
     * Rendu du corps du mail via son template php.
     * Les templates reçoivent $locale ainsi que le traducteur $t.
     */
    private function render(string $tpl, string $locale, array $data): string {
        $data['locale'] = $locale;
        $data['t'] = static fn(string $key, array $replace = []): string => Language::translate($locale, $key, $replace);
        extract($data);
        ob_start(); 
        include __DIR__."/../../templates/emails/{$tpl}.php"; 
        return ob_get_clean(); 
    }

    /**
     * Envoi du mail
     */
    private function send(string $to, string $subject, string $body): void {
        $clean = fn(string $s) => trim(str_replace(["\r", "\n"], ' ', $s));
        $to = $clean($to);
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return;
        $subject = mb_encode_mimeheader($clean($subject), 'UTF-8');
        $from = $clean($this->config['from_name']) . ' <' . $clean($this->config['from_email']) . '>';
        @mail($to, $subject, $body, "From: {$from}\r\nMIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8");
    }

    /**
     * Mail post annulation d'une réservation de bureau
     */
    public function sendBookingCancellation(array $booking, array $user, array $office): void {
        $locale = $this->localeFor($user);

        $subject = $this->prefixSubject(Language::translate($locale, 'mail.booking_cancellation.subject', [
            'office' => $office['number'],
            'date'   => date('d/m/Y', strtotime($booking['booking_date'])),
            'period' => $this->periodLabel($locale, $booking['period']),
        ]));

        $this->send(
            $user['email'],
            $subject,
            $this->render('booking_cancellation', $locale, [
                'user'    => $user,
                'booking' => $booking,
                'office'  => $office,
            ])
        );
    }

    /**
     * Mail post réservation d'un bureau en flex
     */
    public function sendBookingConfirmation(array $booking, array $user, array $office, ?array $bookedBy = null): void
    {
        // Le destinataire est celui qui réserve lorsqu'il s'agit d'un tiers
        $recipient = empty($bookedBy) ? $user : $bookedBy;
        $locale = $this->localeFor($recipient);

        $subject = $this->prefixSubject(Language::translate($locale, 'mail.booking_confirmation.subject', [
            'office' => $office['number'],
            'date'   => date('d/m/Y', strtotime($booking['booking_date'])),
        ]));

        $data = [
            'user'         => $user,
            'booking'      => $booking,
            'office'       => $office,
            'cancel_url'   => $this->config['app_url'].'/booking/cancel/'.$booking['cancel_token'],
            'period_label' => $this->periodLabel($locale, $booking['period']),
        ];

        // Mail sur réservation directe
        if (empty($bookedBy)) {
            $this->send($user['email'], $subject, $this->render('booking_confirmation', $locale, $data));
        }
        // Mail sur réservation pour un tiers invité (non présent dans l'AD)
        else {
            $subject = Language::translate($locale, 'mail.booking_confirmation.subject_for', [
                'subject' => $subject,
                'name'    => $user['display_name'],
            ]);
            $this->send($bookedBy['email'], $subject, $this->render('booking_confirmation', $locale, $data + ['booked_by' => $bookedBy]));
        }
    }

    /**
     * Mail de rappel de réservation d'un bureau flex à J+1
     */
    public function sendBookingReminder(array $booking, array $user, array $office): void {
        $locale = $this->localeFor($user);

        $subject = $this->prefixSubject(Language::translate($locale, 'mail.booking_reminder.subject', [
            'office' => $office['number'],
        ]));

        $this->send(
            $user['email'], 
            $subject, 
            $this->render('booking_reminder', $locale, [
                'user'          => $user,
                'booking'       => $booking,
                'office'        => $office,
                'cancel_url'    => $this->config['app_url'].'/booking/cancel/'.$booking['cancel_token'],
                'period_label'  => $this->periodLabel($locale, $booking['period'])
            ])
        );
    }

    /**
     * Mail post annulation d'une réservation de salle de réunion
     */
    public function sendRoomBookingCancellation(array $booking, array $user, array $room): void {
        $locale = $this->localeFor($user);
        $roomDisplayName = $room['name'];
        $timeRange = date('H:i', strtotime($booking['start_time'])) . ' – ' . date('H:i', strtotime($booking['end_time']));

        $subject = $this->prefixSubject(Language::translate($locale, 'mail.room_cancellation.subject', [
            'room' => $roomDisplayName,
            'date' => date('d/m/Y', strtotime($booking['booking_date'])),
        ]));

        $this->send(
            $user['email'],
            $subject,
            $this->render('room_booking_cancellation', $locale, [
                'user'       => $user,
                'booking'    => $booking,
                'room'       => $room,
                'time_range' => $timeRange,
            ])
        );
    }

    /**
     * Mail post réservation d'une salle de réunion
     */
    public function sendRoomBookingConfirmation(array $booking, array $user, array $room): void {
        $locale = $this->localeFor($user);
        $roomDisplayName = $room['label'] ?: $room['name'];

        $subject = $this->prefixSubject(Language::translate($locale, 'mail.room_confirmation.subject', [
            'room' => $roomDisplayName,
            'date' => date('d/m/Y', strtotime($booking['booking_date'])),
        ]));

        $this->send(
            $user['email'],
            $subject,
            $this->render('room_booking_confirmation', $locale, [
                'user'       => $user,
                'booking'    => $booking,
                'room'       => $room,
                'cancel_url' => $this->config['app_url']
                    . '/room-booking/cancel/'
                    . $booking['cancel_token'],
            ])
        );
    }

    /**
     * Mail de rappel de réservation d'une salle de réunion (J+1 par défaut ou H-30minutes)
     */
    public function sendRoomBookingReminder(array $booking, array $user, array $room, string $type = 'day_before'): void {
        $locale = $this->localeFor($user);
        $roomName = $room['name'];
        $timeRange = date('H:i', strtotime($booking['start_time'])) . ' – ' . date('H:i', strtotime($booking['end_time']));

        // Sujet différent selon le type de rappel
        $subject = $this->prefixSubject(Language::translate(
            $locale,
            $type === 'imminent' ? 'mail.room_reminder.subject_imminent' : 'mail.room_reminder.subject_day_before',
            ['room' => $roomName, 'time' => $timeRange]
        ));

        $this->send($user['email'], $subject, $this->render('room_booking_reminder', $locale, [
            'user'       => $user,
            'booking'    => $booking,
            'room'       => $room,
            'time_range' => $timeRange,
            'type'       => $type,
            'cancel_url' => $this->config['app_url'] . '/room-booking/cancel/' . ($booking['cancel_token'] ?? ''),
        ]));
    }
}

?>