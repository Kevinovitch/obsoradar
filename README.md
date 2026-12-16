# Obsoradar

Radar d'obsolescence : analyse un `composer.lock` ou un `package-lock.json` et en tire un plan de migration priorisé.

## Prérequis

Docker et Docker Compose.

## Démarrage

Installer les dépendances, puis démarrer les services :

```bash
docker compose run --rm --user "$(id -u):$(id -g)" -e COMPOSER_HOME=/tmp/composer api composer install
docker compose up -d
```

L'API répond sur <http://localhost:8000/v1/health>. Ses routes et son format d'erreur sont décrits dans [openapi.yaml](openapi.yaml).

Le champ `version` de cette réponse vaut `dev` par défaut. Pour y voir le commit courant :

```bash
APP_VERSION=$(git rev-parse --short HEAD) docker compose up -d
```

Arrêter les services :

```bash
docker compose down
```

## Qualité

Style, types, architecture et tests, comme dans la CI :

```bash
make qa
```

## Déploiement

L'API tourne sur AWS Lambda (région `eu-west-3`), derrière API Gateway. Il faut en plus Node.js 24 ou plus récent, AWS CLI v2 et un profil AWS autorisé à déployer.

```bash
npm ci
AWS_PROFILE=<profil> make deploy
```

`make deploy` exige un dépôt sans modification en attente. Il installe les dépendances de production, lance `npx osls deploy`, vérifie que `/v1/health` renvoie le commit déployé, puis remet les dépendances de développement.

Lire les journaux des dix dernières minutes :

```bash
aws logs tail /aws/lambda/obsoradar-prod-api --since 10m --region eu-west-3 --profile <profil>
```

## Licence

[MIT](LICENSE)
