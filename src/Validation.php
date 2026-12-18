<?php
declare(strict_types=1);

namespace Bungalows;

use DateTimeImmutable;

final class Validation
{
    /**
     * @param array<string, mixed> $d
     * @return list<string>
     */
    public function valider(array $d, string $jour): array
    {
        $erreurs = [];

        $arrivee = (string) ($d['arrivee'] ?? '');
        $depart  = (string) ($d['depart'] ?? '');

        $dateJour    = $this->parseIso($jour) ?? new DateTimeImmutable('today');
        $dateArrivee = $this->parseIso($arrivee);
        $dateDepart  = $this->parseIso($depart);

        if ($dateArrivee === null || $dateDepart === null) {
            $erreurs[] = 'R1 : les dates d\'arrivée et de départ doivent être valides (AAAA-MM-JJ).';
        } else {
            if ($dateArrivee < $dateJour) {
                $erreurs[] = 'R1 : la date d\'arrivée ne peut pas être dans le passé.';
            }
            if ($dateDepart <= $dateArrivee) {
                $erreurs[] = 'R1 : la date de départ doit être strictement après la date d\'arrivée.';
            }
        }

        return $erreurs;
    }

    private function parseIso(string $date): ?DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }
        [$y, $m, $j] = array_map('intval', explode('-', $date));
        if (!checkdate($m, $j, $y)) {
            return null;
        }

        return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $y, $m, $j));
    }
}