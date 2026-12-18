<?php

declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Annulation;
use Bungalows\Base;
use Bungalows\CalculFinancier;
use Bungalows\Dates;
use Bungalows\Disponibilite;
use Bungalows\Fidelite;
use Bungalows\Reservation;
use Bungalows\Tarification;
use Bungalows\Validation;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn() => page());

Flight::route('POST /devis', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    $validation = new Validation($db);
    $erreurs = $validation->valider($saisie, $jour);
    $sejour = null;
    $devis = null;
    $bungalow = null;

    $datesOk = Dates::lire($saisie['arrivee']) !== null
        && Dates::lire($saisie['depart']) !== null;
    if ($erreurs === [] && !$datesOk) {
        $erreurs[] = 'R1 : les dates d\'arrivée et de départ doivent être valides (AAAA-MM-JJ).';
    }

    if ($erreurs === []) {
        $requete = $db->prepare('SELECT id, nom, prix_base FROM bungalow WHERE id = ?');
        $requete->execute([$saisie['id_bungalow']]);
        $bungalow = $requete->fetch();

        if ($bungalow === false) {
            $erreurs[] = 'R2 : ce bungalow n\'existe pas.';
            $bungalow = null;
        } else {
            $disponibilite = new Disponibilite($db);
            if (!$disponibilite->estDisponible(
                $saisie['id_bungalow'],
                $saisie['arrivee'],
                $saisie['depart']
            )) {
                $erreurs[] = 'R2 : ce bungalow est déjà réservé ou fermé pour ces dates.';
            }

            $tarification = new Tarification();
            $sejour = $tarification->calculerSejour(
                $saisie['arrivee'],
                $saisie['depart'],
                (int) $bungalow['prix_base']
            );
            if ($sejour['erreur_duree'] !== null) {
                $erreurs[] = $sejour['erreur_duree'];
            }

            if ($erreurs === []) {
                $sejoursTermines = (new Fidelite($db))->compterSejoursTermines($saisie['email'], $jour);
                $devis = (new CalculFinancier())->calculerDevis(
                    $sejour,
                    $saisie['adultes'],
                    $sejoursTermines,
                    $saisie['arrivee'],
                    $jour
                );
            }
        }
    }

    $ok = $erreurs === [] && $devis !== null;
    $lignes = [];
    if ($devis !== null) {
        $lignes = [
            ['Statut', 'demande acceptable'],
            ['Bungalow', $bungalow['nom']],
            ['Nombre de nuits', (string) $devis['nuits']],
            ['Haute saison (au moins 1 nuit)', ($sejour['a_haute_saison'] ?? false) ? 'oui' : 'non'],
            ['Sous-total', $devis['sous_total']],
            ['Remise', $devis['remise']['type'] . ' (' . $devis['remise']['pourcentage'] . ' %)'],
            ['Montant de la remise', $devis['remise']['montant']],
            ['Net', $devis['net']],
            ['Taxe de séjour (à payer sur place)', $devis['taxe']],
            ['Total', $devis['total']],
            ['Acompte à verser', $devis['acompte']],
        ];
    }

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => [
            'erreurs' => $erreurs,
            'lignes' => $lignes,
            'detail' => $devis['detail'] ?? [],
            'reservable' => $ok,
        ],
        'message' => $ok
            ? ['type' => 'ok', 'texte' => 'Devis calculé avec succès.']
            : null,
    ]);
});

Flight::route('POST /annuler/@id', function (string $id): void {
    $db = Base::ouvrir();
    $jour = jourDuFormulaire();

    if (Dates::lire($jour) === null) {
        page([
            'jour' => $jour,
            'message' => ['type' => 'erreur', 'texte' => 'Date du jour invalide (AAAA-MM-JJ).'],
        ]);
        return;
    }

    $stmt = $db->prepare('SELECT * FROM reservation WHERE id = ?');
    $stmt->execute([(int) $id]);
    $resa = $stmt->fetch();

    if ($resa === false) {
        page([
            'jour' => $jour,
            'message' => ['type' => 'erreur', 'texte' => 'Réservation introuvable.'],
        ]);
        return;
    }

    if (($resa['statut'] ?? '') === 'annulee') {
        page([
            'jour' => $jour,
            'message' => ['type' => 'erreur', 'texte' => 'Cette réservation est déjà annulée.'],
        ]);
        return;
    }

    // Remplace $paliers et $tauxDefautPct par le barème exact de ton sujet
    $paliers = [
        [30, 0],
        [15, 25],
    ];
    $tauxDefautPct = 50;

    $calcul = (new Annulation())->calculer(
        $jour,
        (string) $resa['arrivee'],
        (int) $resa['net'],
        (int) $resa['verse'],
        $paliers,
        $tauxDefautPct
    );

    $db->beginTransaction();
    try {
        $upd = $db->prepare(
            'UPDATE reservation
             SET statut = ?, date_annulation = ?, penalite_ar = ?, remboursement_ar = ?, reste_du_ar = ?
             WHERE id = ?'
        );
        $upd->execute([
            'annulee',
            $jour,
            $calcul['penalite'],
            $calcul['remboursement'],
            $calcul['reste_du'],
            (int) $resa['id'],
        ]);
        $db->commit();
    } catch (\Throwable $e) {
        $db->rollBack();
        throw $e;
    }

    page([
        'jour' => $jour,
        'resultat' => [
            'erreurs' => [],
            'lignes' => [
                ['Statut', 'annulée'],
                ['Délai (jours)', $calcul['jours_avant_arrivee']],
                ['Arrivée haute saison (R14)', $calcul['arrivee_haute_saison'] ? 'oui' : 'non'],
                ['Taux pénalité', $calcul['taux_penalite_pct'] . ' %'],
                ['Pénalité', $calcul['penalite']],
                ['Remboursement', $calcul['remboursement']],
                ['Reste dû', $calcul['reste_du']],
            ],
            'detail' => [],
            'reservable' => false,
        ],
        'message' => ['type' => 'ok', 'texte' => 'Réservation annulée.'],
    ]);
});

Flight::route('POST /reserver', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $resultat = (new Reservation(Base::ouvrir()))->reserver($saisie, $jour);
    $erreurs = $resultat['erreurs'];
    $devis = $resultat['devis'];
    $ok = $erreurs === [] && $resultat['id'] !== null && $devis !== null;

    $lignes = [];
    $detail = [];
    if ($ok) {
        $lignes = [
            ['Statut', 'réservation confirmée'],
            ['Numéro de réservation', (string) $resultat['id']],
            ['Net', $devis['net']],
            ['Taxe de séjour (à payer sur place)', $devis['taxe']],
            ['Acompte versé', $devis['acompte']],
        ];
        $detail = $devis['detail'];
    }

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => [
            'erreurs' => $erreurs,
            'lignes' => $lignes,
            'detail' => $detail,
            'reservable' => false,
        ],
        'message' => $ok
            ? ['type' => 'ok', 'texte' => 'Réservation confirmée et acompte enregistré.']
            : null,
    ]);
});

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
Flight::set('flight.handle_errors', false);
ini_set('display_errors', '1');
error_reporting(E_ALL);
Flight::start();
