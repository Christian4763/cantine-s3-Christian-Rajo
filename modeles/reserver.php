<?php

    use App\Database;

    function checkMenu($menuCode) {
        $pdo = Database::connexion();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
        $stmt->execute(['code' => $menuCode]);
        return $stmt->fetchColumn() > 0;
    }
    const CAPACITE_PAR_JOUR = 120;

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