# Gestion des laboratoires pédagogiques

Application web de gestion des laboratoires pédagogiques de l'INSTI LOKOSSA (année académique 2026-2027).
Elle remplace les cahiers papier par un inventaire numérique du matériel et des consommables, le suivi des
travaux pratiques, des incidents (pertes, pannes) et des utilisateurs, avec des droits d'accès par rôle et par périmètre.

- Encadreur : Dr KONNON
- Chef de projet : LADANY Hamdiyath
- Équipe : LADANY Hamdiyath, BOSSA Ignace, BOKO Cédric, ATTEKA Ezéckiel, AZOKPOTA Jéconias

## Documents de référence

Les cahiers des charges **fonctionnel** et **technique** font foi. Le cahier des charges V3.0 n'est plus à jour
(rôles, états des incidents, périmètre). En cas de contradiction, ce sont les deux premiers qui l'emportent.

## Technologies

| Élément | Choix |
|---|---|
| Framework | Laravel 13, PHP 8.4 |
| Base de données | SQLite en développement, PostgreSQL 16 en production |
| API | JSON sous `/api`, authentification par Laravel Sanctum |
| Interface | Blade, Tailwind CSS, Vite |
| Fichiers Excel | OpenSpout |
| Qualité | PHPUnit (tests), Laravel Pint (style de code) |

## Prérequis

- PHP 8.4 avec les extensions : pdo, pdo_sqlite, pdo_pgsql, mbstring, openssl, tokenizer, xml, ctype, json, bcmath, fileinfo, gd
- Composer 2
- Node.js et npm
- Git

## Installation (nouveau membre)

```bash
git clone https://github.com/Hamdiyath/gestion-laboratoires.git
cd gestion-laboratoires
git switch develop

composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate

npm install
```

Le fichier `.env` est personnel : il n'est jamais envoyé sur GitHub. Ne mettez aucun secret dans `.env.example`.

## Commandes utiles

| Commande | Rôle |
|---|---|
| `php artisan serve` | Lance le serveur local |
| `npm run dev` | Lance Vite pour les ressources front-end |
| `php artisan test` | Lance les tests |
| `vendor/bin/pint --test` | Vérifie le style du code sans le modifier |
| `vendor/bin/pint` | Corrige le style du code |
| `php artisan migrate` | Exécute les migrations en attente |
| `php artisan migrate:fresh` | Recrée toute la base (développement uniquement, jamais en production) |

## Règles Git de l'équipe

- `main` : version stable et livrable. Personne n'y pousse directement.
- `develop` : assemblage du travail de l'équipe. Personne n'y pousse directement.
- Une branche par sujet, créée depuis `develop`, avec un préfixe :
  `feature/` (fonctionnalité), `fix/` (correction), `chore/` (tâche technique), `docs/` (documentation).
  Exemple : `feature/m1-m2-comptes`.
- Toute fusion passe par une pull request vers `develop`, avec la relecture d'un autre membre
  et la validation du testeur.
- Messages de commit : `feat:`, `fix:`, `chore:`, `docs:`, `test:` suivis d'un résumé court.
- Avant d'ouvrir une pull request : `php artisan test` et `vendor/bin/pint --test` doivent réussir.

## Structure du code

Application monolithique modulaire : chaque type de fichier est rangé par domaine.

| Dossier | Contenu |
|---|---|
| `app/Http/Controllers/<Domaine>` | Contrôleurs (Auth, Accounts, Referentials, Audit, ...) |
| `app/Http/Requests/<Domaine>` | Requêtes de validation |
| `app/Services/<Domaine>` | Logique métier |
| `app/Policies` | Politiques d'accès (rôle et périmètre) |
| `app/Enums` | Énumérations (rôles, états) |
| `app/Models` | Modèles |
| `database/migrations` | Migrations |
| `routes/api.php` | Routes de l'API |
| `tests` | Tests unitaires et d'intégration |

Les noms de tables, de colonnes et de dossiers sont en anglais (snake_case pour la base).
Les libellés visibles par l'utilisateur sont en français.
