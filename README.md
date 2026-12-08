<div align="center">

# To-Do List - Application MVC en PHP

**Application web de gestion de tâches développée en PHP 8+ selon le patron d'architecture Model–View–Controller (MVC), avec Front Controller, PDO, sécurité CSRF/XSS et filtrage dynamique sans rechargement.**

![PHP](https://img.shields.io/badge/PHP-%3E%3D%208.0-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0%20%2F%20MariaDB-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Architecture](https://img.shields.io/badge/Architecture-MVC%20%2B%20Front%20Controller-0071e3?style=flat-square)
![Security](https://img.shields.io/badge/PDO-Prepared%20Statements%20%7C%20CSRF%20%7C%20XSS-16803c?style=flat-square)

</div>

---

## Sommaire

- [Architecture MVC](#architecture-mvc)
- [Fonctionnalités](#fonctionnalités)
- [Sécurité & Bonnes Pratiques](#sécurité--bonnes-pratiques)
- [Routage HTTP](#routage-http)
- [Prérequis](#prérequis)
- [Installation & Démarrage](#installation--démarrage)
- [Configuration de la base de données](#configuration-de-la-base-de-données)
- [Structure du projet](#structure-du-projet)
- [Auteur](#auteur)

---

## Architecture MVC

Toutes les requêtes passent par un point d'entrée unique (`index.php`), qui valide l'action et la méthode HTTP via une liste blanche avant de déléguer à `TaskController`.

```mermaid
flowchart LR
    Browser["Navigateur (HTML5 / CSS3 / JS)"] -->|HTTP GET / POST| Index["index.php (Front Controller & Whitelist Router)"]
    Index -->|action autorisée| Ctrl["TaskController"]
    Index -->|action inconnue / méthode invalide| Err["Page 404 / 405 propre"]
    Ctrl -->|CRUD via PDO| Model["Task (Model)"]
    Model -->|Requêtes préparées| DB[("MySQL : todolist")]
    Ctrl -->|Rendu complet| View["layout.php + task_list.php"]
    Ctrl -->|Rendu partiel ?partial=1| Partial["_tasks_panel.php (AJAX fetch)"]
    Ctrl -->|POST réussi : PRG| Redirect["302 Redirect -> index.php?action=index"]
```

---

## Fonctionnalités

- **Gestion complète des tâches (CRUD)** :
  - **Ajouter** une tâche avec validation côté client et côté serveur.
  - **Afficher** la liste des tâches avec date de création et compteurs par statut.
  - **Modifier** le titre d'une tâche directement **en ligne** (`Enregistrer` / `Annuler`).
  - **Changer d'état** (`En cours` ↔ `Terminée`) avec distinction visuelle (texte barré et couleur atténuée).
  - **Supprimer** une tâche avec demande de confirmation JavaScript.
- **Filtrage instantané sans rechargement** :
  - Onglets **Segmented Control** (`Toutes`, `En cours`, `Terminées`) avec badges numériques (`tabular-nums`).
  - Mise à jour partielle du composant `#tasks-panel` via `fetch()` (`?partial=1`) + `history.pushState()` (support des boutons Précédent/Suivant du navigateur et repli progressif si JS est désactivé).
- **Messages flash en session** : notifications claires de succès et d'erreur après chaque action.
- **Interface soignée et accessible** :
  - Design épuré (contrastes ≥ 4.5:1, zones tactiles ≥ 44px sur mobile, support `prefers-reduced-motion` et navigation clavier `:focus-visible`).
  - Mise en page responsive avec Flexbox/Grid et media query `@media (max-width: 600px)`.

---

## Sécurité & Bonnes Pratiques

| Mesure                 | Implémentation                                                                                                                                         |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **Injections SQL**     | 100 % des requêtes utilisent des requêtes préparées PDO (`prepare` / `execute`), avec `PDO::ATTR_EMULATE_PREPARES => false`.                           |
| **Failles XSS**        | Toutes les données dynamiques affichées sont échappées avec `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.                                              |
| **Protection CSRF**    | Jeton cryptographique stocké en session (`bin2hex(random_bytes(32))`) et vérifié via `hash_equals()` sur chaque formulaire `POST`.                     |
| **Pattern PRG**        | Toutes les actions modificatrices (`add`, `update`, `toggle`, `delete`) passent exclusivement par `POST` et redirigent en `302` (`Post-Redirect-Get`). |
| **Validation serveur** | Titre nettoyé par `trim()`, obligatoire, limité à `255` caractères (`mb_strlen(..., 'UTF-8')`).                                                        |
| **Routage sécurisé**   | Liste blanche explicite d'actions et de méthodes HTTP dans `index.php` (renvoi propre `404` / `405`).                                                  |

---

## Routage HTTP

| URL                                     | Méthode HTTP | Méthode `TaskController` | Description                                                                         |
| --------------------------------------- | ------------ | ------------------------ | ----------------------------------------------------------------------------------- |
| `index.php` ou `index.php?action=index` | `GET`        | `index()`                | Affiche la liste des tâches (supporte `&filter=all\|pending\|done` et `&partial=1`) |
| `index.php?action=add`                  | `POST`       | `add()`                  | Valide et ajoute une tâche puis redirige (PRG)                                      |
| `index.php?action=edit&id={id}`         | `GET`        | `edit()`                 | Active le formulaire d'édition en ligne pour la tâche ciblée                        |
| `index.php?action=update`               | `POST`       | `update()`               | Met à jour le titre d'une tâche puis redirige (PRG)                                 |
| `index.php?action=toggle`               | `POST`       | `toggle()`               | Bascule l'état `done` (`0` ↔ `1`) puis redirige (PRG)                               |
| `index.php?action=delete`               | `POST`       | `delete()`               | Supprime la tâche puis redirige (PRG)                                               |

---

## Prérequis

- **Option Docker** : Docker Desktop (aucune installation locale de PHP ou MySQL requise)
- **Option locale classique** :
  - **PHP** ≥ 8.0 (extensions `pdo_mysql` et `mbstring` activées)
  - **MySQL** ≥ 5.7 / 8.0 ou **MariaDB**
  - Serveur web Apache (XAMPP / WAMP / Laragon) ou serveur intégré PHP (`php -S`)

---

## Installation & Démarrage

### Option 1 — Avec Docker (recommandé)

Depuis le dossier parent contenant `docker-compose.yml` :

```powershell
docker compose up -d --build
```

- La base `todolist` et les données de test (`database/todolist.sql`) sont importées automatiquement au premier démarrage.
- Accéder à l'application : **[http://localhost:8088/index.php](http://localhost:8088/index.php)**

### Option 2 — Avec XAMPP / WAMP / Laragon

1. Copier le dossier `todolist` dans `htdocs` (XAMPP) ou `www` (Laragon/WAMP).
2. Démarrer **Apache** et **MySQL**.
3. Importer `database/todolist.sql` via **phpMyAdmin** ou en ligne de commande :
   ```bash
   mysql -u root -p < database/todolist.sql
   ```
4. Ouvrir `http://localhost/todolist/index.php`.

### Option 3 — Avec le serveur intégré PHP

```bash
cd todolist
php -S localhost:8000
```

Puis ouvrir `http://localhost:8000/index.php` (après avoir importé `database/todolist.sql` dans MySQL).

---

## Configuration de la base de données

Le fichier [`config/database.php`](config/database.php) utilise les variables d'environnement si elles sont définies (mode Docker), et se rabat sinon sur les valeurs par défaut XAMPP/Laragon :

| Paramètre       | Variable d'environnement | Valeur par défaut (XAMPP/Laragon) |
| --------------- | ------------------------ | --------------------------------- |
| Hôte            | `DB_HOST`                | `127.0.0.1`                       |
| Port            | `DB_PORT`                | `3306`                            |
| Base de données | `DB_NAME`                | `todolist`                        |
| Utilisateur     | `DB_USER`                | `root`                            |
| Mot de passe    | `DB_PASS`                | `""` (vide)                       |
| Encodage        | —                        | `utf8mb4`                         |

---

## Structure du projet

```text
todolist/
├── index.php                       # Front controller & routage par liste blanche
├── README.md                       # Documentation du projet
├── app/
│   ├── controllers/
│   │   └── TaskController.php      # Contrôleur : validation, CSRF, flash, PRG, rendu partiel
│   ├── models/
│   │   └── Task.php                # Modèle PDO : CRUD & compteurs (requêtes préparées)
│   └── views/
│       ├── layout.php              # Gabarit HTML5 commun (header, main, footer)
│       ├── task_list.php           # Page principale (alertes, ajout, conteneur #tasks-panel)
│       └── _tasks_panel.php        # Composant partiel : filtres & liste des tâches
├── config/
│   └── database.php                # Singleton PDO (ERRMODE_EXCEPTION, utf8mb4)
├── database/
│   └── todolist.sql                # Script SQL : base, table `tasks` et données de test
└── public/
    ├── css/
    │   └── style.css               # Design system responsive (Flexbox/Grid, media query)
    └── js/
        └── app.js                  # Validation bouton, filtrage AJAX fetch, confirmation suppression
```

---

## Auteur

**Mohamed Aziz Krifa** — 2ème Année Cycle Ingénieur (Génie Logiciel), ISSAT Sousse  
GitHub : [@krifa-med-aziz](https://github.com/krifa-med-aziz)
