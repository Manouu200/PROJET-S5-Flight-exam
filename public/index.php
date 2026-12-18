<?php

declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\Disponibilite;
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

    $bungalow = null;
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
        }
    }

    $calcul = null;
    $arrivee = $saisie['arrivee'];
    $depart = $saisie['depart'];
    $datesOk = Dates::lire($arrivee) !== null && Dates::lire($depart) !== null;

    if ($erreurs === [] && $datesOk && $bungalow !== null) {
        $prixBase = (int) $bungalow['prix_base'];
        $tarif = new Tarification();
        $calcul = $tarif->calculerSejour($arrivee, $depart, $prixBase);

        if ($calcul['erreur_duree'] !== null) {
            $erreurs[] = $calcul['erreur_duree'];
        }
    }

    $ok = ($erreurs === [] && $calcul !== null);

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => [
            'erreurs' => $erreurs,
            'lignes' => $ok
                ? [
                    ['Statut', 'demande acceptable'],
                    ['Nombre de nuits', $calcul['nuits']],
                    ['Haute saison (au moins 1 nuit)', $calcul['a_haute_saison'] ? 'oui' : 'non'],
                    ['Sous-total nuits', $calcul['sous_total']],
                ]
                : [],
            'detail' => $ok ? $calcul['detail'] : [],
            'reservable' => $ok,
        ],
        'message' => $ok
            ? ['type' => 'ok', 'texte' => 'demande acceptable']
            : null,
    ]);
});

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation
Flight::set('flight.handle_errors', false);
ini_set('display_errors', '1');
error_reporting(E_ALL);
Flight::start();