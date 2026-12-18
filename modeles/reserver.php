<?php

    use App\Database;

    function checkMenu($menuCode) {
        $pdo = Database::connexion();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
        $stmt->execute(['code' => $menuCode]);
        return $stmt->fetchColumn() > 0;
    }
    const CAPACITE_PAR_JOUR = 120;

    function afficher(?string $message, string $type, array $saisie = [], string $dateJour = '2026-03-02'): void
    {
        $pdo = Database::connexion();

        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => $message,
            'type' => $type,
            'saisie' => $saisie,
            'dateJour' => $dateJour,
        ]);
    }

    function lireDate(string $texte): ?DateTimeImmutable
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $texte);
        return ($d !== false && $d->format('Y-m-d') === $texte) ? $d : null;
    }

    function verifierDelai(DateTimeImmutable $jour, DateTimeImmutable $debut): ?string
    {
        if ((int) $jour->diff($debut)->format('%r%a') < 2) {
            return 'R3 : le premier jour doit tomber au moins 2 jours après la date du jour.';
        }
        return null;
    }

    function verifierDisponibilite(PDO $pdo, string $debut, string $fin, int $couverts){
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0)
            FROM reservations
            WHERE statut = 'confirmee'
            AND date_debut <= :jour
            AND date_fin   >= :jour"
        );

        $jour = new DateTime($debut);
        $dernier = new DateTime($fin);

        while ($jour <= $dernier) {
            $texte = $jour->format('Y-m-d');
            $stmt->execute([':jour' => $texte]);
            $deja = (int) $stmt->fetchColumn();

            if ($deja + $couverts > CAPACITE_PAR_JOUR) {
                return "R4 - Plus assez de places le $texte ($deja déjà réservés, $couverts demandés)";
            }
            $jour->modify('+1 day');
        }
        return null;
    }

    function reserver()
{
    $pdo = Database::connexion();
    $p = Flight::request()->data;

    $client = trim((string) $p['client']);
    $menu = (string) $p['menu'];
    $couvertsTxt = (string) $p['couverts'];
    $debutTxt = trim((string) $p['date_debut']);
    $finTxt = trim((string) $p['date_fin']);
    $jourTxt = trim((string) $p['date_jour']);

    $saisie = [
        'client' => $client, 'menu' => $menu, 'couverts' => $couvertsTxt,
        'date_debut' => $debutTxt, 'date_fin' => $finTxt,
    ];
    $refus = function (string $msg) use ($saisie, $jourTxt): void {
        afficher($msg, 'erreur', $saisie, $jourTxt);
    };

    // R1 : saisies correctes
    $n = mb_strlen($client);
    if ($n < 1 || $n > 40) {
        return $refus('R1 : le nom du client doit faire de 1 à 40 caractères.');
    }
    if (!ctype_digit($couvertsTxt) || (int) $couvertsTxt < 1 || (int) $couvertsTxt > 50) {
        return $refus('R1 : les couverts par jour doivent être un entier de 1 à 50.');
    }
    if (!checkMenu($menu)) {
        return $refus("R1 : ce menu n'existe pas.");
    }
    $couverts = (int) $couvertsTxt;

    // R2 : dates correctes
    $debut = lireDate($debutTxt);
    $fin = lireDate($finTxt);
    $jour = lireDate($jourTxt);
    if ($debut === null || $fin === null || $jour === null) {
        return $refus('R2 : date invalide (format AAAA-MM-JJ, date qui existe).');
    }
    if ($fin < $debut) {
        return $refus('R2 : la date de fin ne peut pas être avant la date de début.');
    }
    $nbJours = $debut->diff($fin)->days + 1;
    if ($nbJours > 5) {
        return $refus('R2 : la durée est de 5 jours au maximum.');
    }

    // R3 et R4
    if ($msg = verifierDelai($jour, $debut)) {
        return $refus($msg);
    }
    if ($msg = verifierDisponibilite($pdo, $debut, $nbJours, $couverts)) {
        return $refus($msg);
    }

    // R5, R6, R7 : montant (fonctions de src/prix.php)
    $ecart = (int) $jour->diff($debut)->format('%r%a');
    $montant = calculerMontant(prixMenu($menu), $couverts, $nbJours, $ecart);

    $pdo->prepare(
        "INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES (?, ?, ?, ?, ?, ?, 'confirmee', ?)"
    )->execute([$client, $menu, $couverts, $debutTxt, $finTxt, $montant, $jourTxt]);

    afficher('Réservation enregistrée. Montant : ' . number_format($montant, 0, '', ' ') . ' Ar.', 'succes', [], $jourTxt);
}