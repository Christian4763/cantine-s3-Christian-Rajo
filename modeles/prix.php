<?php

declare(strict_types=1);

use App\Database;

function prixMenu(string $code): int
{
    $st = Database::connexion()->prepare('SELECT prix FROM menus WHERE code = ?');
    $st->execute([$code]);
    return (int) $st->fetchColumn();
}

function calculerMontant(int $prixCouvert, int $couverts, int $nbJours, int $ecart): int
{
    $repas = $couverts * $nbJours;
    $montant = $repas * $prixCouvert;                 // R5 : base

    if ($ecart >= 2 && $ecart <= 4) {                 // R5 : majoration express (+10 %)
        $montant += intdiv($montant, 10);
    }
    if ($repas >= 100) {                              // R6 : remise grand groupe (-10 %)
        $montant -= intdiv($montant, 10);
    }
    return intdiv($montant + 99, 100) * 100;          // R7 : centaine supérieure
}