<?php
declare(strict_types=1);

namespace Bungalows;

final class Annulation
{
    /**
     * R13 + R14 : seuils doublés si la nuit d'arrivée est en haute saison.
     *
     * @param array<int, array{0: int, 1: int}> $paliers
     * @return array{
     *   jours_avant_arrivee: int,
     *   arrivee_haute_saison: bool,
     *   taux_penalite_pct: int,
     *   penalite: int,
     *   remboursement: int,
     *   reste_du: int
     * }
     */
    public function calculer(
        string $dateAnnulation,
        string $arrivee,
        int $net,
        int $verse,
        array $paliers,
        int $tauxDefautPct
    ): array {
        $jours = Dates::ecartJours($dateAnnulation, $arrivee);

        $estHauteArrivee = (new Tarification())->saison($arrivee) === 'haute';
        $facteurSeuil = $estHauteArrivee ? 2 : 1;

        $tauxPct = $tauxDefautPct;
        foreach ($paliers as [$seuil, $pct]) {
            if ($jours >= $seuil * $facteurSeuil) {
                $tauxPct = $pct;
                break;
            }
        }

        $penalite = intdiv($net * $tauxPct + 50, 100);
        $remboursement = max(0, $verse - $penalite);
        $resteDu = max(0, $penalite - $verse);

        return [
            'jours_avant_arrivee' => $jours,
            'arrivee_haute_saison' => $estHauteArrivee,
            'taux_penalite_pct' => $tauxPct,
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'reste_du' => $resteDu,
        ];
    }
}