# Inventaire, stocks et Excel (M3 et M4, serveur), basé sur develop

## Installation
Il faut PHP 8.4.1 ou plus (exigé par le composer.lock du projet).

    composer install
    php artisan migrate
    php artisan db:seed
    php artisan db:seed --class=InventorySeeder
    php artisan storage:link

## Tester avec Postman
Renseigner INITIAL_ADMIN_EMAIL et INITIAL_ADMIN_PASSWORD dans .env avant `db:seed`, puis :

    php artisan tinker
    App\Models\User::first()->createToken('test')->plainTextToken

En-têtes : `Authorization: Bearer LE_JETON` et `Accept: application/json`.

## Routes (préfixe /api)
- categories (`name`, `type`: equipment|consumable)
- equipment ; POST equipment/{id}/photo (`photo`)
- consumables (`unit_id`) ; GET et POST consumables/{id}/movements (`type`: entry|usage, `quantity`)
- inventory/template|export/{equipment|consumables} ; inventory/export/equipment/{id}
- POST inventory/import/{equipment|consumables} (`file`, colonne `laboratory_code`)
- inventory/reports/added|usage (`from`, `to`) ; inventory/alerts ; inventory/needs (`format=xlsx`)

## Pour l'équipe
- M3 (écrans) : l'API exige un jeton Sanctum. Pour l'appeler avec la session web,
  il faut activer `$middleware->statefulApi()` dans bootstrap/app.php (à voir avec M1).
- M5 : changer `status` d'un matériel.
- M6 : `app(StockService::class)->move($id, 'usage', $quantite, $tpId)` après avoir vérifié les droits.
  Les droits du professeur sur l'inventaire restent à ouvrir.

## Excel
Bibliothèque : openspout (.xlsx et .csv, plus de .xls). Colonne `category` facultative : la catégorie doit déjà exister.
