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

L'API répond sur <http://localhost:8000>. Elle n'expose encore aucune route : une page 404 de Slim est la réponse attendue.

Arrêter les services :

```bash
docker compose down
```

## Qualité

Style, types, architecture et tests, comme dans la CI :

```bash
make qa
```

## Licence

[MIT](LICENSE)
