<?php

declare(strict_types=1);

namespace Bungalows;

use PDO;

class Disponibilite
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function estDisponible(
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $idReservationAIgnorer = null
    ): bool {
        $sql = <<<'SQL'
            SELECT COUNT(*)
            FROM (
                SELECT 1
                FROM reservation
                WHERE id_bungalow = ?
                  AND statut = 'CONFIRMEE'
                  AND arrivee < ?
                  AND depart > ?
                  AND id <> COALESCE(?, -1)

                UNION ALL

                SELECT 1
                FROM fermeture
                WHERE id_bungalow = ?
                  AND debut < ?
                  AND fin > ?
            ) AS conflits
            SQL;

        $requete = $this->db->prepare($sql);
        $requete->execute([
            $idBungalow,
            $depart,
            $arrivee,
            $idReservationAIgnorer,
            $idBungalow,
            $depart,
            $arrivee,
        ]);

        return (int) $requete->fetchColumn() === 0;
    }
}
