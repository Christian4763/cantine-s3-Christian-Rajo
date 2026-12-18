<?php

    use App\Database;

    function checkMenu($menuCode) {
        $pdo = Database::connexion();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
        $stmt->execute(['code' => $menuCode]);
        return $stmt->fetchColumn() > 0;
    }