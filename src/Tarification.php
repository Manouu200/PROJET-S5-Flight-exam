<?php
declare(strict_types=1);

namespace Bungalows;

final class Tarification
{
    /**
     * R5 : saison d'une nuit ('haute', 'moyenne' ou 'basse'), bornes incluses.
     */
    public function saison(string $nuit): string
    {
        $md = substr($nuit, 5, 5);

        if (
            ($md >= '07-15' && $md <= '09-15')
            || ($md >= '12-15' && $md <= '12-31')
            || ($md >= '01-01' && $md <= '01-05')
        ) {
            return 'haute';
        }

        if (($md >= '05-01' && $md <= '07-14') || ($md >= '09-16' && $md <= '11-30')) {
            return 'moyenne';
        }

        return 'basse';
    }

    public function pourcentageSaison(string $saison): int
    {
        return match ($saison) {
            'haute' => 150,
            'moyenne' => 120,
            default => 100,
        };
    }
}