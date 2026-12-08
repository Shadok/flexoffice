<?php
// src/Services/Request.php

class Request
{
    private static ?array $trustedProxies = null;

    /**
     * Adresse IP du client. X-Forwarded-For n'est pris en compte que si la requête
     * provient d'un proxy déclaré dans config/app.php (trusted_proxies).
     */
    public static function clientIp(): string
    {
        $remote = $_SERVER['REMOTE_ADDR'] ?? '';
        if (!self::isTrustedProxy($remote)) {
            return $remote;
        }

        // On remonte la chaîne depuis la droite : le premier saut non fiable est le client
        $chain = array_reverse(array_map('trim', explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '')));
        foreach ($chain as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
                return $remote;
            }
            if (!self::isTrustedProxy($ip)) {
                return $ip;
            }
        }

        return $remote;
    }

    /**
     * La connexion du client est-elle en HTTPS (directement ou via un proxy de confiance) ?
     */
    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') {
            return true;
        }

        return self::isTrustedProxy($_SERVER['REMOTE_ADDR'] ?? '')
            && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }

    private static function isTrustedProxy(string $ip): bool
    {
        if (self::$trustedProxies === null) {
            $appConfig = require __DIR__ . '/../../config/app.php';
            self::$trustedProxies = array_values((array)($appConfig['trusted_proxies'] ?? []));
        }

        foreach (self::$trustedProxies as $entry) {
            if (self::matches($ip, (string)$entry)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Correspondance d'une IP avec une adresse ou un réseau CIDR (IPv4 / IPv6).
     */
    private static function matches(string $ip, string $entry): bool
    {
        [$network, $bits] = array_pad(explode('/', trim($entry), 2), 2, null);
        $ipBin  = @inet_pton($ip);
        $netBin = @inet_pton((string)$network);
        if ($ipBin === false || $netBin === false || strlen($ipBin) !== strlen($netBin)) {
            return false;
        }

        $max  = strlen($ipBin) * 8;
        $bits = $bits === null ? $max : (int)$bits;
        if ($bits < 0 || $bits > $max) {
            return false;
        }

        $bytes = intdiv($bits, 8);
        $rest  = $bits % 8;
        if ($bytes > 0 && substr($ipBin, 0, $bytes) !== substr($netBin, 0, $bytes)) {
            return false;
        }
        if ($rest === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $rest)) & 0xFF;
        return (ord($ipBin[$bytes]) & $mask) === (ord($netBin[$bytes]) & $mask);
    }
}
