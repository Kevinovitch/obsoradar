# 0012 : version déployée fournie par variable d'environnement

- Date : 15 décembre 2026
- Statut : accepté

## Contexte

`GET /v1/health` doit indiquer le SHA git court du code en ligne, pour savoir quel commit répond. Or ni la commande `git` ni le dossier `.git` ne sont censés être présents sur Lambda.

## Décision

Le SHA est fourni par la variable d'environnement `APP_VERSION`, définie au déploiement.

`public/index.php` est le seul à la lire. Il passe la valeur à `ApplicationFactory::create()`, qui la donne à `HealthController`. Si la variable est absente ou vide, la version vaut `dev`.

## Conséquences

**Positives**

- Aucun fichier à générer ni à embarquer dans le paquet déployé.
- Les tests choisissent la version sans modifier l'environnement.
- L'API démarre en local sans réglage.

**Négatives**

- Si le déploiement oublie `APP_VERSION`, l'API répond `dev` sans erreur. Le déploiement doit donc vérifier que `/v1/health` renvoie le SHA attendu.

**Écarts assumés**

- Ni port ni requête CQRS : la version décrit le déploiement, pas le métier, et reste dans la couche HTTP.

## Alternatives écartées

- **Appeler `git` à l'exécution** : impossible sans `git` ni `.git`, et coûteux à chaque requête.
- **Générer un fichier de version au build** : une étape et un fichier ignoré par git de plus, pour le même résultat.
- **Refuser de démarrer sans la variable** : un oubli se verrait aussitôt, mais il rendrait toute l'API indisponible pour une simple information de diagnostic.
