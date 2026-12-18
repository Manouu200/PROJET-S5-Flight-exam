<?php
declare(strict_types=1);

namespace Bungalows;

use DateTimeImmutable;
use PDO;

final class Validation
{
    public function __construct(private readonly PDO $db)
    {
    }

    /**
     * @param array<string, mixed> $d
     * @return list<string>
     */
    public function valider(array $d, string $jour): array
    {
        $erreurs = [];

        $idBungalow = (int) ($d['id_bungalow'] ?? 0);
        $adultes    = (int) ($d['adultes'] ?? 0);
        $enfants    = (int) ($d['enfants'] ?? 0);
        $arrivee    = (string) ($d['arrivee'] ?? '');
        $depart     = (string) ($d['depart'] ?? '');

        // R4 : au moins 1 adulte, enfants >= 0
        if ($adultes < 1) {
            $erreurs[] = 'R4 : il faut au moins un adulte.';
        }
        if ($enfants < 0) {
            $erreurs[] = 'R4 : le nombre d\'enfants ne peut pas être négatif.';
        }

        // R1 : dates valides AAAA-MM-JJ, arrivée >= jour, départ > arrivée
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
            } else {
                // R4 : 30 nuits maximum
                $nuits = (int) $dateArrivee->diff($dateDepart)->days;
                if ($nuits > 30) {
                    $erreurs[] = 'R4 : un séjour dure 30 nuits au plus.';
                }
            }
        }

        // R3 : capacité du bungalow
        $capacite = $this->capaciteBungalow($idBungalow);
        if ($capacite === null) {
            $erreurs[] = 'R3 : bungalow introuvable.';
        } else {
            $places = $adultes + (int) intdiv($enfants + 1, 2);
            if ($places > $capacite) {
                $erreurs[] = "R3 : capacité dépassée ({$places} places demandées pour {$capacite} max).";
            }
        }

        return $erreurs;
    }

    private function capaciteBungalow(int $idBungalow): ?int
    {
        if ($idBungalow <= 0) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT capacite FROM bungalow WHERE id = :id');
        $stmt->execute([':id' => $idBungalow]);
        $val = $stmt->fetchColumn();

        return $val === false ? null : (int) $val;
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