# Gestion des laboratoires pédagogiques : partie du membre 3

**Membre 3 : BOKO Cédric (développeur full-stack 1)**
**Modules : M5 (incidents, complet), écrans de M3 (inventaire) et de M4 (import / export Excel)**

Ce document explique ce qui a été développé, comment lancer l'application et comment l'assembler avec le travail des autres membres.

---

## 1. Ce qui a été réalisé

Les quatre tâches de la section 5 du document de répartition sont faites.

| Tâche prévue | Ce qui a été fait |
|---|---|
| Module des incidents de bout en bout | Déclaration d'un vol ou d'une panne avec le matériel concerné, la date du constat et la nature du problème. Statuts : ouvert, en cours, résolu, clôturé. Historique complet et commentaires. |
| Lier chaque incident au matériel et changer automatiquement son état | À la déclaration, le matériel passe « en panne » ou « volé ». À la résolution, on choisit son état final : « en service » ou « réformé ». Si le chef de département refuse la clôture, le matériel redevient indisponible. |
| Écrans de l'inventaire | Liste filtrable, fiche détaillée, ajout, modification et envoi de photo, pour le matériel durable comme pour les consommables. |
| Écrans d'import et d'export Excel avec l'affichage des erreurs | Import en deux étapes (vérification, puis confirmation) avec un rapport d'erreurs ligne par ligne. Export de la liste filtrée. Modèles de fichiers à télécharger. |

**Livrables :** module des incidents complet, écrans de l'inventaire et d'Excel, API JSON des incidents, 125 tests automatisés.

---

## 2. Technologies

| Élément | Choix |
|---|---|
| Framework | Laravel 13 (PHP 8.5) |
| Écrans | Blade + Tailwind CSS 4 (compilé avec Vite) |
| Base de données | SQLite pour le développement. MySQL ou PostgreSQL ensuite, sans changer le code. |
| API | Laravel Sanctum (jetons) |
| Fichiers Excel | OpenSpout (lecture et écriture .xlsx, sans tout charger en mémoire) |
| Tests | PHPUnit (125 tests, 338 vérifications) |

---

## 3. Installer et lancer le projet

### Prérequis
- PHP 8.4 ou plus récent, avec les extensions `pdo_sqlite`, `zip`, `gd`, `xml`
- Composer
- Node.js 20 ou plus récent

Sous Windows, le plus simple est d'installer l'outil officiel de Laravel (PHP + Composer) dans PowerShell :

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

### Installation (une seule fois)

Dans le dossier du projet :

```bash
composer install
copy .env.example .env          # sous Linux / macOS : cp .env.example .env
php artisan key:generate
php -r "touch('database/database.sqlite');"     # crée le fichier (vide) de la base SQLite
php artisan migrate --seed      # crée les tables et les données de démonstration
npm install
npm run build
```

### Lancer l'application

```bash
php artisan serve
```

Puis ouvrir **http://127.0.0.1:8000**.

### Comptes de démonstration

Le mot de passe est **`password`** pour tous les comptes.

| Compte | Rôle |
|---|---|
| `admin@labo.test` | Administrateur |
| `cd.electrique@labo.test` | Chef du département Génie électrique (laboratoires d'électronique et de machines électriques) |
| `cd.civil@labo.test` | Chef du département Génie civil (laboratoire de résistance des matériaux) |
| `laborantin.electronique@labo.test` | Laborantin du laboratoire d'électronique |
| `laborantin.machines@labo.test` | Laborantin du laboratoire de machines électriques |
| `laborantin.rdm@labo.test` | Laborantin du laboratoire de résistance des matériaux |

Les données de démonstration contiennent 3 laboratoires, 18 matériels durables et 16 consommables (dont des stocks faibles et un produit périmé). Elles contiennent aussi 4 incidents, un à chaque étape du suivi.

Pour repartir de zéro : `php artisan migrate:fresh --seed`

---

## 4. Parcours pour une démonstration

1. **Laborantin** (`laborantin.electronique@labo.test`)
   - *Inventaire* : il ne voit que son laboratoire. Il filtre, ouvre une fiche, ajoute un matériel avec une photo.
   - *Consommables* : le bandeau signale les stocks faibles.
   - *Import Excel* : il télécharge le modèle, le remplit, l'envoie. Si le fichier contient une erreur, le rapport s'affiche. Sinon, l'aperçu s'affiche, puis il confirme.
   - Sur la fiche d'un matériel, il clique sur *Signaler un incident*. Le matériel passe « En panne ».
   - Dans *Incidents*, il ouvre l'incident, le prend en charge, puis le marque résolu (solution + état final du matériel).
2. **Chef de département** (`cd.electrique@labo.test`)
   - Il voit les deux laboratoires de son département, en lecture seule pour l'inventaire.
   - Il ouvre l'incident résolu et valide la clôture, ou la refuse en donnant une raison.
3. **Administrateur** (`admin@labo.test`) : il voit et gère tout.

---

## 5. Règles de fonctionnement

### Incidents (M5)

```
            prendre en charge          marquer résolu           valider la clôture
  Ouvert ───────────────────► En cours ──────────────► Résolu ──────────────────► Clôturé
     │                                                   │
     └──────────── marquer résolu directement ───────────┤
                                                         │ refuser la clôture (raison obligatoire)
                                    En cours ◄───────────┘
```

| Règle | Détail |
|---|---|
| Un seul incident actif par matériel | On ne peut pas déclarer un incident sur un matériel qui en a déjà un « ouvert » ou « en cours ». |
| Pas d'incident sur un matériel réformé | Le matériel réformé n'apparaît plus dans la liste de déclaration. |
| Date du constat | Elle ne peut pas être dans le futur. |
| État du matériel | Panne → « En panne », vol → « Volé ». À la résolution : « En service » (réparé ou retrouvé) ou « Réformé » (irréparable ou jamais retrouvé). |
| Refus de clôture | L'incident revient « en cours » et le matériel redevient « en panne » ou « volé ». |
| Historique | Chaque changement de statut et chaque commentaire est enregistré avec son auteur et sa date. Rien n'est modifiable après coup. |
| Laboratoire de l'incident | Il est enregistré au moment de la déclaration : si le matériel change de laboratoire plus tard, l'incident reste dans le bon laboratoire. |

### Droits par rôle (section 3 du document)

| Action | Laborantin | Chef de département | Administrateur |
|---|---|---|---|
| Voir l'inventaire et les incidents | Son laboratoire | Son département | Tout |
| Ajouter ou modifier le matériel et les consommables | Son laboratoire | Non | Tout |
| Importer un fichier Excel | Son laboratoire | Non | Tout |
| Exporter vers Excel | Ce qu'il voit | Ce qu'il voit | Tout |
| Déclarer un incident | Oui | Oui | Oui |
| Prendre en charge, marquer résolu | Son laboratoire | Non | Oui |
| Valider ou refuser la clôture | Non | Son département | Oui |
| Commenter | Ce qu'il voit | Ce qu'il voit | Oui |

Un utilisateur qui essaie d'ouvrir un incident, un matériel ou une photo d'un autre laboratoire reçoit « introuvable » (404) et non « interdit » (403). On ne lui révèle ainsi même pas que l'élément existe.

### Photos
- Formats JPG, PNG ou WebP, 4 Mo au plus. Aperçu immédiat avant l'envoi.
- Les photos sont rangées hors du dossier public (`storage/app/private/equipment-photos`). Elles ne sont envoyées qu'aux personnes qui ont le droit de voir le matériel.
- Remplacer ou supprimer une photo efface l'ancienne du disque.

### Import Excel
- **Deux étapes** : vérification, puis aperçu et confirmation. Rien n'est enregistré avant la confirmation.
- **Tout ou rien** : une seule ligne invalide bloque le fichier entier. On corrige et on renvoie le même fichier, sans risque de doublons.
- **Rapport d'erreurs** : un tableau *Ligne · Colonne · Problème*, avec les numéros de ligne d'Excel. Exemple : « Ligne 3 · Nom · Le champ Nom est obligatoire. »
- **Contrôles** :
  - champs obligatoires, nombres, dates, années ;
  - code d'inventaire en double, dans le fichier ou déjà dans la base ;
  - colonne obligatoire absente ;
  - fichier vide ou qui n'est pas un vrai classeur Excel.
- **Souplesse** :
  - colonnes dans n'importe quel ordre, majuscules et accents ignorés dans les titres ;
  - colonnes inconnues ignorées ;
  - dates acceptées en `15/09/2022`, en `2022-09-15` ou en cellule date ;
  - nombres décimaux acceptés avec une virgule (`12,5`).
- **Limites** : 10 Mo et 2 000 lignes par fichier.
- **Seconde vérification** : le fichier est revérifié au moment de la confirmation, au cas où l'inventaire aurait changé entre-temps.

### Export Excel
- Il exporte exactement ce que la liste affiche : mêmes droits, mêmes filtres.
- Le fichier contient les colonnes d'import, plus « Laboratoire » (et « État » pour le matériel durable). Il peut donc être réimporté.

---

## 6. Organisation du code

```
app/
├── Enums/
│   ├── IncidentStatus.php        statuts et transitions autorisées
│   ├── IncidentType.php          panne / vol, et l'état que prend le matériel
│   ├── EquipmentStatus.php       en service, en panne, volé, réformé
│   ├── InventoryKind.php         matériel durable / consommables, colonnes Excel
│   └── UserRole.php              laborantin, chef de département, administrateur
├── Services/
│   ├── IncidentWorkflow.php      ★ cœur de M5 : chaque changement d'incident passe par ici
│   └── Inventory/
│       ├── InventoryImport.php       lecture, vérification et enregistrement d'un import
│       ├── InventorySpreadsheet.php  lecture et écriture des fichiers .xlsx
│       ├── ImportAnalysis.php        résultat d'une vérification
│       └── ImportError.php           une erreur (ligne, colonne, message)
├── Policies/                     droits par rôle (incidents, matériel, consommables)
├── Events/                       IncidentReported, IncidentStatusChanged (pour le journal du membre 1)
├── Http/
│   ├── Controllers/              écrans (incidents, inventaire, photo, import, export)
│   ├── Controllers/Api/          API JSON des incidents
│   ├── Requests/                 validation des formulaires (messages en français)
│   └── Resources/                format JSON de l'API
└── Models/                       Incident, IncidentUpdate, Equipment, Consumable, Laboratory, Department, User

resources/views/
├── incidents/                    liste, déclaration, fiche avec actions et historique
├── equipment/                    liste, fiche, ajout, modification (+ formulaire commun)
├── consumables/                  liste, ajout, modification (+ formulaire commun)
├── inventory/                    import (avec rapport d'erreurs) et aperçu avant confirmation
└── components/                   gabarit de page, onglets, badges de statut

database/
├── migrations/                   structure des tables
├── factories/                    données de test
└── seeders/DatabaseSeeder.php    données de démonstration

tests/                            125 tests (Feature et Unit)
lang/fr/                          messages de validation en français
```

### Principes suivis
- **Contrôleurs minces** : ils reçoivent la requête, vérifient les droits et appellent un service.
- **Logique métier dans les services** : `IncidentWorkflow` est le seul endroit qui change un incident. L'état du matériel, l'historique et les événements restent donc toujours cohérents. Chaque opération se fait dans une transaction, avec un verrou sur la ligne : deux personnes ne peuvent pas déclarer le même matériel au même moment.
- **Droits centralisés dans les Policies**, validation dans les Form Requests. Le formulaire et l'import Excel partagent les mêmes règles de validation.
- **Sécurité** :
  - mots de passe chiffrés, protection CSRF, échappement de l'affichage ;
  - nombre de tentatives de connexion limité ;
  - photos privées ;
  - aucune donnée d'un laboratoire visible depuis un autre.

---

## 7. API des incidents

Toutes les routes demandent un jeton Sanctum (en-tête `Authorization: Bearer <jeton>`).

| Méthode | Route | Action |
|---|---|---|
| GET | `/api/incidents` | Lister les incidents visibles. Filtres : `status`, `type`, `laboratory_id`, `search`, `from`, `to`. |
| POST | `/api/incidents` | Déclarer : `equipment_id`, `type` (`breakdown` / `theft`), `occurred_on`, `description` |
| GET | `/api/incidents/{id}` | Consulter un incident et son historique |
| PATCH | `/api/incidents/{id}/status` | Changer le statut : `status` (`in_progress`, `resolved`, `closed`). Avec `resolution` et `equipment_outcome` pour « résolu », et `comment` obligatoire pour un refus de clôture. |
| POST | `/api/incidents/{id}/comments` | Commenter : `comment` |
| GET | `/api/equipment/{id}/incidents` | Historique des incidents d'un matériel |

---

## 8. Lancer les tests

```bash
php artisan test
```

Les 125 tests vérifient notamment :
- les transitions de statut autorisées et interdites ;
- la matrice des droits pour chaque rôle ;
- l'isolation entre laboratoires ;
- les messages d'erreur en français ;
- l'envoi, le remplacement et la protection des photos ;
- l'import (valide, erroné, doublons, fichier illisible, confirmation, annulation) ;
- l'export (filtres, réimport possible).

---

## 9. Assemblage avec les autres membres

Pour que ma partie fonctionne seule, j'ai créé des versions **provisoires** des éléments qui appartiennent aux autres membres. Ces fichiers sont marqués « Provisional » dans leur commentaire d'en-tête.

| Élément provisoire | Appartient à | À l'assemblage |
|---|---|---|
| Rôles des utilisateurs, départements, laboratoires, affectations des laborantins | Membre 1 (M1, M2) | Remplacer par ses tables. Garder les noms de méthodes `canAccess`, `canManage`, `worksIn` et `headsDepartmentOf` de `User`, ou les adapter dans les Policies. |
| Page de connexion | Membre 1 (M1) | Remplacer par son authentification. |
| Tables `equipment` et `consumables` | Membre 2 (M3) | Aligner les noms de champs. Les écrans utilisent ceux de la section 4 du document. |
| Lecture et vérification des imports (`InventoryImport`) | Membre 2 (M4) | Les écrans n'appellent que `analyse()` et `commit()` : le membre 2 peut changer l'implémentation sans toucher aux écrans. |
| Gabarit des pages et navigation (`components/layouts/app.blade.php`) | Membre 4 | Remplacer par sa charte graphique. |
| Journal des actions | Membre 1 (M2-4) | Il suffit d'écouter les événements `IncidentReported` et `IncidentStatusChanged`, qui transportent l'utilisateur et les anciennes et nouvelles valeurs. Aucun changement n'est nécessaire dans mon code. |

## 10. Points à valider avec le groupe

1. **Le statut « Clôturé »** : le document parle de « valider la clôture », mais ne listait que ouvert, en cours et résolu. Je l'ai ajouté.
2. **L'import « tout ou rien »** : une ligne fausse bloque tout le fichier. L'autre option serait d'importer seulement les lignes valides.
3. **Les incidents** ne concernent que le matériel durable, pas les consommables.
4. **La bibliothèque Excel OpenSpout** : le membre 2 doit utiliser la même.
5. **La réforme d'un matériel à la main**, sans incident (par exemple un vieil ordinateur) : non prévue pour l'instant. Aujourd'hui, un matériel ne devient « réformé » que par la résolution d'un incident.
