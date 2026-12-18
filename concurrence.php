<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Disponibilite;
use Bungalows\Reservation;

/** Connexion au même fichier SQLite avec une attente configurable. */
function ouvrirBaseConcurrence(string $chemin, int $attenteMs): PDO
{
    $db = new PDO('sqlite:' . $chemin);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = ' . $attenteMs);

    return $db;
}

/** Ajoute une réservation de démonstration déjà validée. */
function insererReservationDemonstration(PDO $db, string $nom, string $arrivee, string $depart): void
{
    $requete = $db->prepare(<<<'SQL'
        INSERT INTO reservation (
            id_bungalow, nom_client, email, arrivee, depart,
            adultes, enfants, net, taxe, verse, cree_le
        ) VALUES (1, :nom, :email, :arrivee, :depart, 1, 0, 1000, 2000, 1000, '2026-12-18')
        SQL);
    $requete->execute([
        ':nom' => $nom,
        ':email' => strtolower(str_replace(' ', '.', $nom)) . '@exemple.mg',
        ':arrivee' => $arrivee,
        ':depart' => $depart,
    ]);
}

$chemin = tempnam(sys_get_temp_dir(), 'bungalows-concurrence-');
if ($chemin === false) {
    fwrite(STDERR, "Impossible de créer la base SQLite temporaire.\n");
    exit(1);
}

$baseA = null;
$baseB = null;
try {
    $baseA = ouvrirBaseConcurrence($chemin, 0);
    $baseA->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $baseA->exec(file_get_contents(__DIR__ . '/seed.sql'));
    $baseB = ouvrirBaseConcurrence($chemin, 0);

    echo "Scénario sans verrou\n";
    $arrivee = '2027-04-10';
    $depart = '2027-04-12';
    $libreA = (new Disponibilite($baseA))->estDisponible(1, $arrivee, $depart);
    $libreB = (new Disponibilite($baseB))->estDisponible(1, $arrivee, $depart);
    echo 'A vérifie : ' . ($libreA ? 'libre' : 'occupé') . "\n";
    echo 'B vérifie avant insertion de A : ' . ($libreB ? 'libre' : 'occupé') . "\n";

    if (!$libreA || !$libreB) {
        throw new RuntimeException('Les dates de démonstration sans verrou devraient être libres.');
    }
    insererReservationDemonstration($baseA, 'Client A', $arrivee, $depart);
    insererReservationDemonstration($baseB, 'Client B', $arrivee, $depart);
    $nombreSansVerrou = (int) $baseA->query(
        "SELECT COUNT(*) FROM reservation WHERE id_bungalow = 1 AND arrivee = '{$arrivee}' AND depart = '{$depart}'"
    )->fetchColumn();
    echo "Insertions réussies pour les mêmes dates : {$nombreSansVerrou}\n\n";

    echo "Scénario avec BEGIN IMMEDIATE\n";
    $arrivee = '2027-04-20';
    $depart = '2027-04-22';
    $demandeB = [
        'id_bungalow' => 1,
        'nom_client' => 'Client B',
        'email' => 'client.b@exemple.mg',
        'arrivee' => $arrivee,
        'depart' => $depart,
        'adultes' => 1,
        'enfants' => 0,
    ];
    $reservationA = new Reservation($baseA);
    $reservationB = new Reservation($baseB);
    $refuseePendantTransaction = false;

    $reservationA->executer(function (PDO $db) use (
        $reservationB,
        $demandeB,
        $arrivee,
        $depart,
        &$refuseePendantTransaction
    ): void {
        if (!(new Disponibilite($db))->estDisponible(1, $arrivee, $depart)) {
            throw new RuntimeException('Les dates protégées devraient être libres au départ.');
        }

        try {
            $reservationB->reserver($demandeB, '2026-12-18');
        } catch (PDOException $erreur) {
            if (!str_contains(strtolower($erreur->getMessage()), 'database is locked')) {
                throw $erreur;
            }
            $refuseePendantTransaction = true;
            echo "B est bloqué/refusé pendant que A détient le verrou d'écriture SQLite.\n";
        }

        insererReservationDemonstration($db, 'Client A', $arrivee, $depart);
    });

    if (!$refuseePendantTransaction) {
        throw new RuntimeException('La seconde demande aurait dû être bloquée pendant la transaction de A.');
    }

    $resultatB = $reservationB->reserver($demandeB, '2026-12-18');
    echo 'Nouvel essai de B après validation de A : '
        . ($resultatB['erreurs'] !== [] ? implode(' ', $resultatB['erreurs']) : 'accepté') . "\n";

    $nombreAvecVerrou = (int) $baseA->query(
        "SELECT COUNT(*) FROM reservation WHERE id_bungalow = 1 AND arrivee = '{$arrivee}' AND depart = '{$depart}'"
    )->fetchColumn();
    echo "Réservations confirmées pour ces dates : {$nombreAvecVerrou}\n";
} finally {
    unset($baseA, $baseB);
    @unlink($chemin);
}
