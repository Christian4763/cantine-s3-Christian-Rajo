# NOTES du binôme

## Le binôme

| | Nom et prénom | Numéro d'étudiant | Identifiant GitHub ou GitLab |
|---|---|---|---|
| Étudiant A | MAMISOA Christian Franck | ETU004763 | Christian4763 |
| Étudiant B | | ETU | |

Adresse du dépôt public : 
    https://github.com/Christian4763/cantine-s3-Christian-Rajo
---

## Aide-mémoire

### Flight : lire un formulaire et réafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = $donnees['client'] ?? '';              // '' si le champ est absent

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});
```

### PDO : requête préparée

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();        // false si aucune ligne

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();             // tableau, ou false si aucune ligne
```

- `INSERT` et `UPDATE` : même principe, avec `execute([...])`. `$pdo->lastInsertId()` donne le numéro créé.
- `SUM(colonne)` additionne, `COALESCE(SUM(colonne), 0)` donne 0 quand il n'y a aucune ligne.
- Les dates `AAAA-MM-JJ` se comparent comme du texte : `'2026-03-10' <= '2026-03-12'` est vrai, en PHP comme en SQL.

### Dates en PHP

```php
// Écart en jours entre deux dates (négatif si la seconde est avant la première)
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');      // 8

// Vérifier qu'une date existe vraiment
$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;   // 2026-02-30 : faux

// Passer au jour suivant
$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');                           // 2026-03-11
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);   // division entière : pas de virgule
```

Pour l'arrondi à la centaine supérieure, les résultats à obtenir sont : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
Cherchez une méthode avec `intdiv` ou avec `%` (le reste de la division), puis vérifiez-la sur ces trois valeurs.

---

## Nos décisions

| Règle | Où elle se trouve | Pourquoi ce choix | Qui |
|---|---|---|---|
| Date du jour | champ `date_jour` du formulaire, lu dans `POST /reserver` | Les jeux d'essai sont écrits pour le 2026-03-02 : aucune lecture de l'horloge | A et B |
| R1 | `public/index.php`, route `POST /reserver` *(à confirmer)* | Premier contrôle de l'ordre R1, R2, R3, R4 ; le premier refus s'affiche seul | A |
| R2 | idem *(à confirmer)* | Une date est valide si le texte reformaté est identique au texte saisi (cas du 2026-02-30) | A |
| R3, R4 | <fichier de B> | Un fichier par tâche pour limiter les conflits Git | B |
| Réservations annulées | requête de R4 : `statut = 'confirmee'` | Une annulation libère les places (cas N1-22) | B |
| Requêtes SQL | partout `prepare` / `execute` | Aucune variable collée dans le SQL | A et B |

**Difficultés**
- <Date : format et date inexistante, usage de la fonction `checkdate()` avant de transformer les chaines de caractere en date.>
- <Autre problème, sa cause et ta solution.>

---

## Réponses aux questions de réflexion

### Niveau 1

1. Ces contrôles sont côté client : on peut les contourner.
   Le serveur peut donc recevoir `abc` ou `2026-02-30`. Seul le contrôle en PHP est fiable.

2. Dans la requête SQL de R4, avec la condition `statut = 'confirmee'`.
   Si on l'oubliait, une réservation annulée garderait ses places et Mme Hanta verrait
   des refus « plus assez de places » à tort (cas N1-22).

3. Pour que le même résultat s'affiche toujours : le premier refus s'affiche seul.
   Exemple : couverts `abc` et fin avant début violent R1 et R2 ; R1 s'affiche, car elle est contrôlée en premier.

### Niveau 2

1. 
2. 
3. 
