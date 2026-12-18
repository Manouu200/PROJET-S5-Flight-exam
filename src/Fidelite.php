<?php

declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Fidelite
{
    public function __construct(private PDO $db) {}

    public function compterSejoursTermines(string $email, string $jour): int
    {
        $sql = <<<'SQL'
            SELECT COUNT(*)
            FROM reservation
            WHERE LOWER(TRIM(email)) = LOWER(TRIM(?))
              AND statut = 'CONFIRMEE'
              AND depart <= ?
            SQL;

        $requete = $this->db->prepare($sql);
        $requete->execute([$email, $jour]);

        return (int) $requete->fetchColumn();
    }
}
