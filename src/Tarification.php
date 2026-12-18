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
        $md = substr($nuit, 5, 5); // MM-JJ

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

    /**
     * R6 : vendredi (5) et samedi (6) => 120 %, sinon 100 %.
     */
    public function pourcentageWeekend(string $nuit): int
    {
        $date = Dates::lire($nuit);
        if ($date === null) {
            return 100;
        }
        $jour = (int) $date->format('N');

        return ($jour === 5 || $jour === 6) ? 120 : 100;
    }

    /**
     * R6 : prix d'une nuit en Ariary (entiers uniquement, 0,5 vers le haut).
     */
    public function prixNuit(int $prixBase, string $nuit): int
    {
        $saisonPct = $this->pourcentageSaison($this->saison($nuit));
        $weekendPct = $this->pourcentageWeekend($nuit);

        return intdiv($prixBase * $saisonPct * $weekendPct + 5000, 10000);
    }

    /**
     * R5 + R6 + R7 : détail nuit par nuit, sous-total et séjour minimal.
     *
     * @return array{
     *   nuits: int,
     *   min_nuits: int,
     *   a_haute_saison: bool,
     *   detail: list<array{0: string, 1: int}>,
     *   sous_total: int,
     *   haute_saison: bool,
     *   erreur_duree: ?string
     * }
     */
    public function calculerSejour(string $arrivee, string $depart, int $prixBase): array
    {
        $nuitsListe = Dates::nuits($arrivee, $depart);
        $detail = [];
        $sousTotal = 0;
        $aHaute = false;
        $aFetes = false;

        foreach ($nuitsListe as $nuit) {
            $saison = $this->saison($nuit);
            $md = substr($nuit, 5, 5);

            if ($saison === 'haute') {
                $aHaute = true;
            }
            if (($md >= '12-24' && $md <= '12-31') || $md === '01-01') {
                $aFetes = true;
            }

            $prix = $this->prixNuit($prixBase, $nuit);
            $detail[] = ["{$nuit} ({$saison})", $prix];
            $sousTotal += $prix;
        }

        $nbNuits = count($nuitsListe);
        $minNuits = $aFetes ? 5 : ($aHaute ? 3 : 1);
        $erreurDuree = $nbNuits < $minNuits
            ? "R7 : séjour minimal de {$minNuits} nuits requis (demandé : {$nbNuits})."
            : null;

        return [
            'nuits' => $nbNuits,
            'min_nuits' => $minNuits,
            'a_haute_saison' => $aHaute,
            'detail' => $detail,
            'sous_total' => $sousTotal,
            'haute_saison' => $aHaute,
            'erreur_duree' => $erreurDuree,
        ];
    }
}
