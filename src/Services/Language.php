<?php
// src/Services/Language.php

final class Language
{
    /** Langue utilisée lorsque celle du navigateur n'est pas disponible. */
    public const DEFAULT_LOCALE = 'en';

    /** Langues retenues lorsque la configuration n'en déclare aucune. */
    private const FALLBACK_LOCALES = ['fr', 'en'];

    /** @var list<string>|null Langues déclarées dans config/app.php, mises en cache. */
    private static ?array $supported = null;

    private static ?string $locale = null;

    /** @var array<string, array<string, string>> Catalogues déjà chargés, indexés par code langue. */
    private static array $catalogues = [];

    /**
     * Détermine la langue de la requête courante : préférence en session
     * (alimentée à la connexion), sinon langue du navigateur, sinon langue par défaut.
     */
    public static function init(): void
    {
        $locale = $_SESSION['locale'] ?? null;

        self::$locale = self::isSupported($locale)
            ? $locale
            : self::detectBrowserLocale();
    }

    /**
     * Vérifie qu'un code langue est pris en charge par l'application.
     */
    public static function isSupported(mixed $locale): bool
    {
        return is_string($locale) && in_array($locale, self::locales(), true);
    }

    /**
     * Langue préférée du navigateur (en-tête Accept-Language), ou langue par défaut.
     */
    public static function detectBrowserLocale(): string
    {
        $header = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
        if (!is_string($header) || $header === '') {
            return self::defaultLocale();
        }

        $candidates = [];
        foreach (explode(',', $header) as $part) {
            $chunks = explode(';', trim($part));
            $tag = strtolower(trim($chunks[0]));
            if ($tag === '') {
                continue;
            }

            $quality = 1.0;
            foreach (array_slice($chunks, 1) as $parameter) {
                if (preg_match('/^\s*q\s*=\s*([0-9.]+)\s*$/', $parameter, $matches)) {
                    $quality = (float)$matches[1];
                }
            }

            // Seul le sous-tag principal nous intéresse : fr-BE → fr
            $candidates[] = ['locale' => explode('-', $tag)[0], 'quality' => $quality];
        }

        usort($candidates, static fn(array $a, array $b) => $b['quality'] <=> $a['quality']);

        foreach ($candidates as $candidate) {
            if (self::isSupported($candidate['locale'])) {
                return $candidate['locale'];
            }
        }

        return self::defaultLocale();
    }

    /**
     * Change la langue courante et la mémorise en session.
     *
     * @return bool false si le code langue n'est pas pris en charge
     */
    public static function setLocale(string $locale): bool
    {
        if (!self::isSupported($locale)) {
            return false;
        }

        self::$locale = $locale;
        $_SESSION['locale'] = $locale;

        return true;
    }

    public static function locale(): string
    {
        if (self::$locale === null) {
            self::init();
        }

        return self::$locale;
    }

    /**
     * Codes des langues disponibles, dans l'ordre d'affichage du sélecteur.
     *
     * Ils sont déclarés par la clé `locales` de `config/app.php` ; seuls les codes
     * disposant d'un catalogue dans `lang/` sont retenus.
     *
     * @return list<string>
     */
    public static function locales(): array
    {
        if (self::$supported !== null) {
            return self::$supported;
        }

        $configFile = __DIR__ . '/../../config/app.php';
        $config = is_file($configFile) ? require $configFile : [];
        if (!is_array($config)) {
            $config = [];
        }

        $locales = array_values(array_filter(
            (array)($config['locales'] ?? []),
            static fn(mixed $code): bool => is_string($code)
                && preg_match('/^[a-z]{2,3}$/', $code) === 1
                && is_file(__DIR__ . '/../../lang/' . $code . '.php')
        ));

        return self::$supported = $locales !== [] ? $locales : self::FALLBACK_LOCALES;
    }

    /**
     * Langue utilisée à défaut d'une autre : l'anglais s'il est déclaré,
     * sinon la première langue de la configuration.
     */
    public static function defaultLocale(): string
    {
        $locales = self::locales();

        return in_array(self::DEFAULT_LOCALE, $locales, true) ? self::DEFAULT_LOCALE : $locales[0];
    }

    /**
     * Nom natif d'une langue, tel qu'affiché dans le sélecteur.
     */
    public static function localeName(string $locale): string
    {
        return self::t('app.locale.' . $locale);
    }

    /**
     * URL d'un guide de `public/docs` dans la langue courante.
     * Les fichiers sont nommés `<nom>.<langue>.html` ; à défaut de traduction,
     * la version anglaise est renvoyée.
     */
    public static function docUrl(string $name): string
    {
        foreach ([self::locale(), self::DEFAULT_LOCALE] as $code) {
            if (is_file(__DIR__ . '/../../public/docs/' . $name . '.' . $code . '.html')) {
                return '/docs/' . $name . '.' . $code . '.html';
            }
        }

        return '/docs/' . $name . '.' . self::DEFAULT_LOCALE . '.html';
    }

    /**
     * Catalogue de traduction d'une langue, chargé une seule fois.
     *
     * @return array<string, string>
     */
    public static function catalogue(string $locale): array
    {
        if (!self::isSupported($locale)) {
            $locale = self::defaultLocale();
        }

        return self::$catalogues[$locale] ??= require __DIR__ . '/../../lang/' . $locale . '.php';
    }

    /**
     * Identifiant ICU de la langue courante, utilisé pour le formatage des dates côté PHP.
     */
    public static function intlLocale(): string
    {
        return self::t('app.intl_locale');
    }

    /**
     * Identifiant ICU d'une langue donnée (utile hors contexte de session, par exemple les e-mails).
     */
    public static function intlLocaleFor(string $locale): string
    {
        return self::translate($locale, 'app.intl_locale');
    }

    /**
     * Identifiant BCP 47 de la langue courante, utilisé par l'API Intl côté JavaScript.
     */
    public static function jsLocale(): string
    {
        return str_replace('_', '-', self::intlLocale());
    }

    /**
     * Traduit une clé dans la langue courante.
     */
    public static function t(string $key, array $replace = []): string
    {
        return self::translate(self::locale(), $key, $replace);
    }

    /**
     * Traduit une clé dans une langue explicite, indépendamment de la session.
     * Utilisé notamment pour les e-mails, envoyés dans la langue du destinataire.
     */
    public static function translate(string $locale, string $key, array $replace = []): string
    {
        $text = self::catalogue($locale)[$key] ?? $key;
        foreach ($replace as $name => $value) {
            $text = str_replace('{' . $name . '}', (string)$value, $text);
        }

        return $text;
    }

    public static function javascript(): string
    {
        return json_encode(
            self::catalogue(self::locale()),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );
    }
}

function __(string $key, array $replace = []): string
{
    return Language::t($key, $replace);
}
