<?php
// src/Services/DisplayNameFormatter.php

trait DisplayNameFormatter
{
    /**
     * Nettoie et reformate le displayName.
     * "DUPONT Jean (CP12345 / Service)" → "Jean Dupont"
     * "NOM Prénom" → "Prénom Nom"
     */
    private function cleanDisplayName(string $name): string
    {
        // Retirer la partie entre parenthèses
        $name = trim(preg_replace('/\s*\(.*\)\s*$/', '', $name));

        // Séparer les parties
        $parts = preg_split('/\s+/', $name);
        if (count($parts) < 2) return $name;

        // Identifier les parties en majuscules (= nom de famille)
        $upper = [];
        $rest = [];
        foreach ($parts as $part) {
            if (mb_strtoupper($part) === $part && preg_match('/^\p{L}+$/u', $part)) {
                $upper[] = mb_convert_case($part, MB_CASE_TITLE, 'UTF-8');
            } else {
                $rest[] = $part;
            }
        }

        // Si on a trouvé une séparation claire, inverser : Prénom Nom
        if (!empty($upper) && !empty($rest)) {
            return implode(' ', $rest) . ' ' . implode(' ', $upper);
        }

        return $name;
    }
}
