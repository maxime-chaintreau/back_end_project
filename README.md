# BACK END PROJET

API Symfony de gestion Formule 1.

## Membres du groupe

- Chaintreau Maxime
- Mathis Dullin-Guias

## Installation

git clone <url-du-depot>
cd f1_infractions
composer install

Configurer la base dans `.env` (ou `.env.local`) :

// Si postgres :
DATABASE_URL="postgresql://postgres@127.0.0.1:5432/back_end_projet?serverVersion=16&charset=utf8"

Créer la base, les tables et les données de test :

php bin/console doctrine:database:create
php bin/console doctrine:schema:update --force
php bin/console doctrine:fixtures:load

Générer les clés JWT :

php bin/console lexik:jwt:generate-keypair

Lancer le serveur :

symfony server:start

L'API est disponible sur `http://127.0.0.1:8000/api`.

## Comptes de test (fixtures)

| Username | Password | Rôle       |
| -------- | -------- | ---------- |
| admin    | admin    | ROLE_ADMIN |
| user     | user     | ROLE_USER  |

## Authentification

1. `POST /api/login_check` avec `{"username": "admin", "password": "admin"}` renvoie `{"token": "..."}`
2. Envoyer le token sur toutes les autres routes : `Authorization: Bearer <token>`
