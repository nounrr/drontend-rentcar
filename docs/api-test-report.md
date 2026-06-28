# Rapport de test API

Date du test: 2026-04-07

Retest confirme le: 2026-04-07

Environnement de test:
- Application Laravel servie localement sur `http://127.0.0.1:8000`
- Script execute: `scripts/test-routes.ps1`
- Authentification testee: Sanctum
- Gestion des roles et permissions testee: Spatie Laravel Permission

## Resume global

Resultat global: succes

Retest final: succes

Tous les endpoints principaux ont ete testes avec des requetes reelles en terminal.
Les flux verifies couvrent:
- inscription et connexion `users`
- inscription et connexion `customers`
- recuperation du profil avec token Sanctum
- forgot/reset password par email pour `users` et `customers`
- gestion admin des permissions
- gestion admin des roles
- creation et gestion des users depuis l'espace admin
- rejet d'un token `customer` sur une route admin
- logout `users` et `customers`

## Resultats par route

| Route | Methode | Resultat | Detail |
| --- | --- | --- | --- |
| `/api/users/register` | `POST` | succes | user cree |
| `/api/users/login` | `POST` | succes | token recu |
| `/api/users/me` | `GET` | succes | user authentifie retourne |
| `/api/users/forgot-password` | `POST` | succes | email de reset declenche |
| `/api/users/reset-password` | `POST` | succes | mot de passe reinitialise |
| `/api/users/logout` | `POST` | succes | deconnexion effectuee |
| `/api/customers/register` | `POST` | succes | customer cree |
| `/api/customers/login` | `POST` | succes | token recu |
| `/api/customers/me` | `GET` | succes | customer authentifie retourne |
| `/api/customers/forgot-password` | `POST` | succes | email de reset declenche |
| `/api/customers/reset-password` | `POST` | succes | mot de passe reinitialise |
| `/api/customers/logout` | `POST` | succes | deconnexion effectuee |
| `/api/admin/permissions` | `POST` | succes | permission creee |
| `/api/admin/permissions` | `GET` | succes | permissions listees |
| `/api/admin/permissions/{permission}` | `GET` | succes | detail permission retourne |
| `/api/admin/permissions/{permission}` | `PUT` | succes | permission modifiee |
| `/api/admin/permissions/{permission}` | `DELETE` | succes | permission supprimee |
| `/api/admin/roles` | `POST` | succes | role cree |
| `/api/admin/roles` | `GET` | succes | roles listes |
| `/api/admin/roles/{role}` | `GET` | succes | detail role retourne |
| `/api/admin/roles/{role}` | `PUT` | succes | role modifie |
| `/api/admin/roles/{role}/permissions` | `PUT` | succes | permissions du role synchronisees |
| `/api/admin/roles/{role}` | `DELETE` | succes | role supprime |
| `/api/admin/users` | `GET` | succes | users listes |
| `/api/admin/users` | `POST` | succes | user cree avec token admin |
| `/api/admin/users/{user}` | `GET` | succes | detail user retourne |
| `/api/admin/users/{user}/roles` | `PUT` | succes | roles user synchronises |
| `/api/admin/users/{user}/permissions` | `PUT` | succes | permissions directes user synchronisees |
| `/api/admin/roles` avec token customer | `GET` | succes | acces refuse correctement avec `403` |

## Points verifies

- Les routes admin exigent bien un token Sanctum valide.
- Les routes admin refusent un token venant d'un `Customer`.
- La creation d'un user par l'API admin exige bien un token.
- La creation et la modification des roles fonctionnent avec les permissions associees.
- Le reset password fonctionne pour les deux modeles `User` et `Customer`.

## Fichiers utilises pour les tests

- `scripts/test-routes.ps1`
- `docs/curl-api-tests.md`

## Conclusion

L'API actuelle est operationnelle pour:
- l'authentification separee `users` / `customers`
- le reset password par email
- la gestion admin des roles et permissions
- l'affectation des roles et permissions aux users

## Note sur le retest

Un retest intermediaire a echoue avec des erreurs `500` et `401` en cascade.
La cause n'etait pas l'API elle-meme, mais un changement de configuration dans `.env`:

- `DB_CONNECTION=mysql`
- `DB_HOST=127.0.0.1`
- `DB_PORT=3307`
- `DB_DATABASE=smartlocation`

La base MySQL configuree n'existait pas encore a ce moment-la, ce qui produisait l'erreur `Unknown database 'smartlocation'`.

Apres creation de la base et reexecution de `php artisan migrate:fresh`, le retest complet a de nouveau reussi avec succes sur l'ensemble des routes verifiees.
