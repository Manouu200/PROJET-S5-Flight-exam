<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Throwable;

/** Encadre une opération de réservation dans une transaction SQLite verrouillée. */
final class Reservation
{
    public function __construct(private readonly PDO $db)
    {
    }

    /**
     * Exécute l'opération après avoir réservé le verrou d'écriture SQLite.
     * Le callback reçoit la connexion afin de faire ses contrôles et écritures
     * dans la même transaction.
     *
     * @template T
     * @param callable(PDO): T $operation
     * @return T
     */
    public function executer(callable $operation): mixed
    {
        $this->db->exec('BEGIN IMMEDIATE');

        try {
            $resultat = $operation($this->db);
            $this->db->exec('COMMIT');

            return $resultat;
        } catch (Throwable $erreur) {
            try {
                $this->db->exec('ROLLBACK');
            } catch (Throwable) {
                // Préserver l'erreur initiale, notamment si COMMIT a échoué.
            }

            throw $erreur;
        }
    }
}
