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

### Compte de démo

Toutes les routes exigent un jeton, sauf `/v1/health` et `/v1/auth/token`. Pour se connecter en local, choisir un mot de passe et générer les secrets dans `.env`, ignoré par git :

```bash
read -rsp 'Mot de passe : ' DEMO_PASSWORD
(
  umask 077
  hash=$(printf %s "$DEMO_PASSWORD" | docker compose run --rm -T --no-deps api php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT);')
  printf "DEMO_PASSWORD_HASH='%s'\nJWT_SECRET=%s\n" "$hash" "$(openssl rand -base64 32)" > .env
)
docker compose up -d
```

Demander un jeton, valable 1 heure :

```bash
jq -n --arg password "$DEMO_PASSWORD" '{email: "demo@obsoradar.dev", $password}' |
  curl -s http://localhost:8000/v1/auth/token -H 'Content-Type: application/json' -d @-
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

Avant le premier déploiement, créer les secrets du compte de démo dans SSM Parameter Store. S'ils manquent, la Lambda ne démarre pas.

```bash
export AWS_PROFILE=<profil>
read -rsp 'Mot de passe de démo : ' DEMO_PASSWORD
put_secret() {
  aws ssm put-parameter --region eu-west-3 --name "$1" --type SecureString --overwrite --value file:///dev/stdin
}
printf %s "$DEMO_PASSWORD" |
  docker compose run --rm -T --no-deps api php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT);' |
  put_secret /obsoradar/demo-password-hash
openssl rand -base64 32 | tr -d '\n' | put_secret /obsoradar/jwt-secret
```

Relancer ces commandes change les secrets, qui ne sont pris en compte qu'au déploiement suivant. Pour déployer :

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
