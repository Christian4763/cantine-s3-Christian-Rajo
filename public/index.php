<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../modeles/reserver.php';

use App\Database;

const dateJour = '2026-03-02'; // Date du jour pour les tests (à remplacer par date('Y-m-d') en production)

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => dateJour,
    ]);
});

Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();

    // Récupération des données du formulaire
    $nom = Flight::request()->data->client;
    $dateDebut = Flight::request()->data->date_debut;
    $dateFin = Flight::request()->data->date_fin;
    $dateJour = Flight::request()->data->date_jour;
    $menuCode = Flight::request()->data->menu;
    $couverts = Flight::request()->data->couverts;

    // Validation des données (exemple simple)
    if (empty($nom) || empty($dateDebut) || empty($dateFin) || empty($menuCode) || empty($couverts) || empty($dateJour)) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => 'R1 - Tous les champs sont obligatoires.',
            'type' => 'erreur',
            'saisie' => $_POST,
            'dateJour' => dateJour,
        ]);
        return;
    }

    //nom
    if(mb_strlen(trim($nom)) < 1) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => 'R1 - Le nom et le prénom doivent contenir au moins 1 caractères.',
            'type' => 'erreur',
            'saisie' => $_POST,
            'dateJour' => dateJour,
        ]);
        return;
    }
    else if(mb_strlen(trim($nom)) > 40) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => 'R1 - Le nom et le prénom ne doivent pas dépasser 50 caractères.',
            'type' => 'erreur',
            'saisie' => $_POST,
            'dateJour' => dateJour,
        ]);
        return;
    }

    //couverts
    if(is_numeric($couverts) && (int)$couverts <= 0) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => 'R1 - Le nombre de couverts doit être un entier positif.',
            'type' => 'erreur',
            'saisie' => $_POST,
            'dateJour' => dateJour,
        ]);
        return;
    }
    else if(!is_numeric($couverts)) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => 'R1 - Le nombre de couverts doit être un entier.',
            'type' => 'erreur',
            'saisie' => $_POST,
            'dateJour' => dateJour,
        ]);
        return;
    }
    else if(!ctype_digit($couverts)) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => 'R1 - Le nombre de couverts doit être un entier.',
            'type' => 'erreur',
            'saisie' => $_POST,
            'dateJour' => dateJour,
        ]);
        return;
    }
    else if((int) $couverts < 1){
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => 'R1 - Le nombre de couverts doit être supérieur à 0.',
            'type' => 'erreur',
            'saisie' => $_POST,
            'dateJour' => dateJour,
        ]);
        return;
    }
    else if((int) $couverts > 50){
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => 'R1 - Le nombre de couverts ne doit pas dépasser 50.',
            'type' => 'erreur',
            'saisie' => $_POST,
            'dateJour' => dateJour,
        ]);
        return;
    }

    //menu
    if(!checkMenu($menuCode)) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => 'R1 - Le menu sélectionné n\'existe pas.',
            'type' => 'erreur',
            'saisie' => $_POST,
            'dateJour' => dateJour,
        ]);
        return;
    }

    //dates
    if(DateTime::createFromFormat('Y-m-d', $dateDebut) === false || DateTime::createFromFormat('Y-m-d', $dateFin) === false) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => 'R2 - Les dates doivent être au format AAAA-MM-JJ.',
            'type' => 'erreur',
            'saisie' => $_POST,
            'dateJour' => dateJour,
        ]);
        return;
    }
    else if(checkdate((int)substr($dateDebut, 5, 2), (int)substr($dateDebut, 8, 2), (int)substr($dateDebut, 0, 4)) === false || checkdate((int)substr($dateFin, 5, 2), (int)substr($dateFin, 8, 2), (int)substr($dateFin, 0, 4)) === false) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => 'R2 - Les dates doivent être valides.',
            'type' => 'erreur',
            'saisie' => $_POST,
            'dateJour' => dateJour,
        ]);
        return;
    }
    $dateDebutObj = new DateTime($dateDebut);
    $dateFinObj = new DateTime($dateFin);
    $dateJourObj = new DateTime($dateJour);

    if($dateDebutObj >= $dateFinObj) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => 'R2 - La date de début doit être antérieure à la date de fin.',
            'type' => 'erreur',
            'saisie' => $_POST,
            'dateJour' => dateJour,
        ]);
        return;
    }
    else if($dateDebutObj < $dateJourObj) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => 'R2 - La date de début doit être postérieure à la date du jour.',
            'type' => 'erreur',
            'saisie' => $_POST,
            'dateJour' => dateJour,
        ]);
        return;
    }
    else if($dateFinObj->diff($dateJourObj)->days <= 1 ) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => 'R3 - La date de fin doit être postérieure d\'au moins 2 jours à la date du jour.',
            'type' => 'erreur',
            'saisie' => $_POST,
            'dateJour' => dateJour,
        ]);
        return;
    }
    else if($dateFinObj->diff($dateDebutObj)->days > 5) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => 'R2 - La période de réservation ne doit pas dépasser 5 jours.',
            'type' => 'erreur',
            'saisie' => $_POST,
            'dateJour' => dateJour,
        ]);
        return;
    }

});

Flight::route('POST /annuler/@id', function (string $id) {
    $donnees  = Flight::request()->data->getData();
    $dateJour = trim($donnees['date_jour'] ?? '');
    $pdo      = Database::connexion();

    // Cherche la réservation
    $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $resa = $stmt->fetch();

    $message = '';
    $type    = 'erreur';

    if ($resa === false) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => "R8 : la réservation n° $id n'existe pas.",
            'type' => 'erreur',
            'saisie' => [],
            'dateJour' => $dateJour,
        ]);
        return;
    } elseif ($resa['statut'] === 'annulee') {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => "R8 : la réservation n° $id est déjà annulée.",
            'type' => 'erreur',
            'saisie' => [],
            'dateJour' => $dateJour,
        ]);
        return;
    } else {
        $ecart = (int) (new DateTime($dateJour))->diff(new DateTime($resa['date_debut']))->format('%r%a');

        if ($ecart < 0) {
            Flight::render('accueil', [
                'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
                'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
                'message' => "R8 : la réservation n° $id a déjà commencé, elle ne peut plus être annulée.",
                'type' => 'erreur',
                'saisie' => [],
                'dateJour' => $dateJour,
            ]);
            return;
        } else {
            if ($ecart >= 7) {
                $pourcentage = 100;
            } elseif ($ecart >= 3) {
                $pourcentage = 50;
            } else {
                $pourcentage = 0;
            }

            $remboursement = intdiv((int) $resa['montant'] * $pourcentage, 100);

            $stmt = $pdo->prepare(
                "UPDATE reservations
                 SET statut = 'annulee',
                     date_annulation = :date_annulation,
                     remboursement = :remboursement
                 WHERE id = :id"
            );
            $stmt->execute([
                ':date_annulation' => $dateJour,
                ':remboursement'   => $remboursement,
                ':id'              => $id,
            ]);

            $type    = 'succes';
            $message = "Réservation n° $id annulée : remboursement de $remboursement Ar ($pourcentage %).";
        }
    }

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'saisie'  => [],
        'message' => $message,
        'type'    => $type,
        'dateJour' => $dateJour,
    ]);
});

// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).

Flight::start();
