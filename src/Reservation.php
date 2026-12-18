<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use RuntimeException;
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

    /**
     * Valide et enregistre une demande sous BEGIN IMMEDIATE.
     *
     * @param array<string, mixed> $demande
     * @return array{erreurs: list<string>, id: ?int, devis: ?array}
     */
    public function reserver(array $demande, string $jour): array
    {
        try {
            return $this->executer(function (PDO $db) use ($demande, $jour): array {
                $erreurs = (new Validation($db))->valider($demande, $jour);
                if ($erreurs !== []) {
                    throw new DemandeReservationRefusee($erreurs);
                }

                $requete = $db->prepare('SELECT id, nom, prix_base FROM bungalow WHERE id = ?');
                $requete->execute([(int) $demande['id_bungalow']]);
                $bungalow = $requete->fetch();
                if ($bungalow === false) {
                    throw new DemandeReservationRefusee(['R2 : ce bungalow n\'existe pas.']);
                }

                if (!(new Disponibilite($db))->estDisponible(
                    (int) $demande['id_bungalow'],
                    (string) $demande['arrivee'],
                    (string) $demande['depart']
                )) {
                    throw new DemandeReservationRefusee([
                        'R2 : ce bungalow est déjà réservé ou fermé pour ces dates.',
                    ]);
                }

                $sejour = (new Tarification())->calculerSejour(
                    (string) $demande['arrivee'],
                    (string) $demande['depart'],
                    (int) $bungalow['prix_base']
                );
                if ($sejour['erreur_duree'] !== null) {
                    throw new DemandeReservationRefusee([$sejour['erreur_duree']]);
                }

                $sejoursTermines = (new Fidelite($db))->compterSejoursTermines(
                    (string) ($demande['email'] ?? ''),
                    $jour
                );
                $devis = (new CalculFinancier())->calculerDevis(
                    $sejour,
                    (int) $demande['adultes'],
                    $sejoursTermines,
                    (string) $demande['arrivee'],
                    $jour
                );

                $insertion = $db->prepare(<<<'SQL'
                    INSERT INTO reservation (
                        id_bungalow, nom_client, email, arrivee, depart,
                        adultes, enfants, net, taxe, verse, cree_le
                    ) VALUES (
                        :id_bungalow, :nom_client, :email, :arrivee, :depart,
                        :adultes, :enfants, :net, :taxe, :verse, :cree_le
                    )
                    SQL);
                $insertion->execute([
                    ':id_bungalow' => (int) $demande['id_bungalow'],
                    ':nom_client' => (string) ($demande['nom_client'] ?? ''),
                    ':email' => (string) ($demande['email'] ?? ''),
                    ':arrivee' => (string) $demande['arrivee'],
                    ':depart' => (string) $demande['depart'],
                    ':adultes' => (int) $demande['adultes'],
                    ':enfants' => (int) ($demande['enfants'] ?? 0),
                    ':net' => $devis['net'],
                    ':taxe' => $devis['taxe'],
                    ':verse' => $devis['acompte'],
                    ':cree_le' => $jour,
                ]);

                return [
                    'erreurs' => [],
                    'id' => (int) $db->lastInsertId(),
                    'devis' => $devis,
                ];
            });
        } catch (DemandeReservationRefusee $refus) {
            return ['erreurs' => $refus->erreurs, 'id' => null, 'devis' => null];
        }
    }
}

/** @internal Refus métier utilisé pour annuler la transaction proprement. */
final class DemandeReservationRefusee extends RuntimeException
{
    /** @param list<string> $erreurs */
    public function __construct(public readonly array $erreurs)
    {
        parent::__construct(implode(' ', $erreurs));
    }
}
