# 0005 : Slim 4 plutôt que Symfony

- Date : 15 décembre 2026
- Statut : accepté

## Contexte

Obsoradar expose une petite API JSON sur AWS Lambda. Elle a besoin d'un routeur, de middlewares et d'une gestion d'erreurs homogène, pas de rendu HTML, de formulaires ni d'ORM.

L'architecture hexagonale (ADR 0001) garde les règles métier hors du framework, dont le rôle se limite à l'entrée HTTP.

## Décision

L'API utilise Slim 4 avec `slim/psr7`, uniquement dans `src/Infrastructure/Http`. Deptrac interdit toute dépendance à Slim dans le domaine et l'application.

Les conventions HTTP sont posées sur Slim, sans autre bibliothèque de production :

- Les routes sont groupées sous `/v1`.
- Toute erreur sort au format RFC 9457 (`application/problem+json`), quel que soit l'en-tête `Accept`. `ProblemDetailsErrorHandler` étend le gestionnaire d'erreurs de Slim et ne publie jamais le message d'une exception.
- `openapi.yaml` décrit l'API, et les tests fonctionnels valident chaque réponse contre lui.

## Conséquences

**Positives**

- Peu de code et de dépendances à charger au démarrage de la Lambda.
- Les requêtes et réponses PSR-7 se testent sans serveur HTTP.
- Changer de framework ne toucherait que la couche HTTP.

**Négatives**

- Ce que Symfony fournit (injection de dépendances, validation, sécurité) est à brancher ou à écrire au besoin.
- `ProblemDetailsErrorHandler` s'appuie sur des méthodes protégées de Slim, à vérifier lors d'une montée de version.

**Écarts assumés**

- Slim répond 200 à une requête `OPTIONS` en erreur. L'API renvoie le vrai code (404 ou 405) : le CORS est géré par API Gateway.

## Alternatives écartées

- **Symfony** : complet et bien outillé, mais surdimensionné pour quelques routes JSON dont le métier est déjà isolé.
- **PHP sans framework** : il faudrait réécrire le routage et la chaîne de middlewares.
