<?php

declare(strict_types=1);

namespace Bungalows;

final class CalculFinancier
{
    public function tauxRemiseLongueDuree(int $nuits): int
    {
        if ($nuits >= 14) {
            return 15;
        }
        if ($nuits >= 7) {
            return 10;
        }

        return 0;
    }

    public function tauxRemiseFidelite(int $sejoursTermines, bool $hauteSaison): int
    {
        if ($hauteSaison) {
            return 0;
        }
        if ($sejoursTermines >= 5) {
            return 8;
        }
        if ($sejoursTermines >= 2) {
            return 5;
        }

        return 0;
    }

    /** @return array{type: string, pourcentage: int, montant: int, net: int} */
    public function calculerRemise(
        int $sousTotal,
        int $tauxLongueDuree,
        int $tauxFidelite
    ): array {
        if ($tauxLongueDuree >= $tauxFidelite && $tauxLongueDuree > 0) {
            $type = 'longue durée';
            $pourcentage = $tauxLongueDuree;
        } elseif ($tauxFidelite > 0) {
            $type = 'fidélité';
            $pourcentage = $tauxFidelite;
        } else {
            $type = 'aucune';
            $pourcentage = 0;
        }

        $montant = intdiv($sousTotal * $pourcentage + 50, 100);

        return [
            'type' => $type,
            'pourcentage' => $pourcentage,
            'montant' => $montant,
            'net' => $sousTotal - $montant,
        ];
    }

    public function calculerTaxeSejour(int $adultes, int $nuits): int
    {
        return 2000 * $adultes * min(7, $nuits);
    }

    public function calculerAcompte(int $net, string $arrivee, string $jour): int
    {
        if (Dates::ecartJours($jour, $arrivee) < 7) {
            return $net;
        }

        $acompte = intdiv($net * 30 + 99999, 100000) * 1000;
        return min($net, $acompte);
    }
}
