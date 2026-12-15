# Obsoradar : outils et dépendances

Dec 14, 2026 · @Kevin Tutala

PHP 8.5, Slim 4, Angular 22 et Bref 3 sur AWS Lambda, déployés avec AWS
SAM : chaque outil ci-dessous sert une ligne de la proposition ou une
décision d'architecture, rien n'est ajouté « au cas où ». Versions
vérifiées le 14 décembre 2026 sur Packagist, npm et les sites officiels.

## Sur le poste (Ubuntu sous WSL)

**Indispensables**

- Docker Engine dans WSL, ou Docker Desktop avec l'intégration WSL, plus
  Docker Compose : tout le développement tourne en conteneurs.

- Git et GitHub CLI (gh) : dépôt public, PR et CI GitHub Actions.

- AWS CLI v2 : profil local et vérifications.

- osls (fork libre de Serverless Framework v3), installé via npm : build
  et déploiement de l'infrastructure (ADR 0006).

- Claude Code (déjà en place) et un IDE (PhpStorm ou VS Code avec
  l'extension WSL).

- jq et curl : tester l'API et lire les sorties JSON d'AWS.

**Facultatifs**

- PHP 8.5 et Composer en local, seulement pour le confort de l'IDE : la
  référence reste le conteneur.

- Node.js 24 ou 26 LTS en local pour ng serve hors conteneur.

**Compte AWS**

- Un utilisateur IAM Identity Center dédié, jamais le compte root, avec
  MFA.

- Une alerte AWS Budgets à 5 USD par mois.

- Région eu-west-3 (Paris).

## Environnement local (Docker Compose)

- api : image bref/php-85-dev:3, le même runtime que sur Lambda, ce qui
  évite les surprises au déploiement.

- dynamodb : amazon/dynamodb-local, pour l'adaptateur AnalysisRepository
  et le cache, sans compte AWS.

- front : node:24 avec ng serve.

- Pas de cache Redis ni de serveur de mails : le cache vit dans DynamoDB
  (TTL) et l'application n'envoie aucun e-mail.

## Dépendances de production

**API (PHP 8.5)**

- slim/slim ^4.16 et slim/psr7 ^1.8 : le framework que l’on souhaite
  utiliser, cantonné à la couche HTTP.

- php-di/php-di ^7.1 : conteneur d'injection qui branche chaque
  adaptateur sur son port.

- bref/bref ^3.0 : exécute l'application sur Lambda (runtime FPM). On
  reste sur la 3.x stable, la 4.0 est en bêta.

- async-aws/dynamo-db ^3.12 : client DynamoDB léger pour
  AnalysisRepository et le cache, bien plus petit que le SDK AWS
  complet.

- guzzlehttp/guzzle ^8.7 : client HTTP PSR-18 des adaptateurs
  endoflife.date, OSV, Packagist et npm.

- composer/semver ^3.6 : comparaison de versions, encapsulée dans le
  value object Version.

- lcobucci/jwt ^5.7 : émission et vérification du JWT du compte de démo.
  Pas de refresh token : un seul compte, une session courte.

- symfony/event-dispatcher ^8.2 : dispatcher PSR-14 pour
  AnalysisCompleted (choix 0004).

- monolog/monolog ^3.13 : journaux JSON sur la sortie d'erreur, repris
  tels quels par CloudWatch.

- Codés à la main, sans dépendance : le format d'erreur RFC 9457 (un
  middleware Slim d'une trentaine de lignes), le dispatcher de commandes
  et requêtes (choix 0003) et la validation, portée par les value
  objects.

**Front**

- Angular 22 (composants standalone, signals) et son HttpClient : rien
  d'autre. TypeScript reste en 6.0, la version que demande le build
  d'Angular 22.

## Dépendances de développement

**API**

- phpunit/phpunit ^13.5 : tests unitaires du domaine, avec des
  adaptateurs en mémoire, et tests fonctionnels des routes via le PSR-7
  de Slim.

- phpstan/phpstan ^2.4 au niveau max, avec phpstan/phpstan-strict-rules
  et phpstan/phpstan-phpunit.

- friendsofphp/php-cs-fixer ^3.95, règles PER-CS : formatage vérifié en
  CI.

- deptrac/deptrac ^4.7 : verrouille l'architecture hexagonale. Le
  domaine ne dépend de rien, l'application dépend du domaine, et seule
  l'infrastructure connaît Slim, Guzzle et AWS.

- league/openapi-psr7-validator ^0.24 : les tests fonctionnels vérifient
  chaque réponse contre openapi.yaml, ce qui empêche le contrat et le
  code de diverger.

- Fixtures de lockfiles (composer.lock ZF2 / Apigility sur PHP 7.4,
  package-lock.json Angular 8) et réponses enregistrées des API externes
  : les tests ne dépendent pas du réseau.

**Front**

- Vitest, le lanceur de tests par défaut d'Angular, ESLint avec
  angular-eslint, et Prettier.

## Cloud AWS et CI

Toutes les ressources sont décrites en infrastructure as code. Pas de
VPC, de répartiteur de charge ni de registre d'images : le serverless
les rend inutiles.

- **Lambda** : runtime provided.al2023 et couche Bref php-85, en mode
  FPM.

- **API Gateway HTTP API** : route /v1/\*, CORS configuré sur la
  passerelle, et limitation de débit native, ce qui évite d'en coder
  une.

- **DynamoDB** à la demande : une table pour les analyses et une table
  de cache avec TTL.

- **S3 + CloudFront** : hébergement du front Angular et de openapi.yaml.

- **SSM Parameter Store** (SecureString) : la clé de signature JWT et le
  hash du mot de passe de démo. C'est gratuit, contrairement à Secrets
  Manager.

- **CloudWatch Logs** : rétention de 7 jours.

- **État de l'IaC** : géré par CloudFormation côté AWS, donc aucun
  backend d'état distant à monter.

- **GitHub Actions** : lint, PHPStan, Deptrac et tests sur chaque PR,
  puis déploiement sur main. L'authentification se fait par OIDC vers un
  rôle IAM dédié, sans clé d'accès stockée.

**Outil d'IaC : osls** (le fork libre de Serverless Framework v3) avec
le plugin Bref, décidé le 14 décembre. Bref 3 documente ce chemin, qui
ne demande ni compte ni licence. Avec SAM, il aurait fallu référencer à
la main l'ARN de la couche Bref. L'écart avec le cadrage, qui prévoyait
AWS SAM, est tracé dans l'ADR 0006. Sur le poste, osls s'installe via
npm et remplace la SAM CLI.

## Écartés (YAGNI)

- PHP 8.6, sorti le 19 novembre 2026 : Bref ne le propose pas encore.
  PHP 8.5 est en support actif jusqu'à fin 2027.

- Symfony Validator, Respect, phpdotenv : les value objects valident
  eux-mêmes, et la configuration passe par les variables d'environnement
  Lambda.

- Bibliothèque de rate limiting et middleware CORS : API Gateway le fait
  nativement.

- Redis ou ElastiCache : payant, et DynamoDB avec TTL suffit pour mettre
  en cache les réponses des API externes.

- Behat : les critères Gherkin des tickets sont vérifiés par les tests
  fonctionnels PHPUnit, ce qui économise une heure de mise en place.

- SDK AWS complet pour PHP : trop lourd pour Lambda, async-aws couvre
  DynamoDB.

- Bref 4 : encore en bêta (4.0.0-beta1 du 3 décembre).

## Sources

- [PHP, versions supportées](https://www.php.net/supported-versions)

- [Bref, runtimes](https://bref.sh/docs/runtimes), [Bref
  3.0](https://bref.sh/news/03-bref-3.0), [mise à jour vers
  v3](https://bref.sh/docs/upgrading/v3)

- [AWS SAM CLI, versions](https://github.com/aws/aws-sam-cli/releases)

- Versions des paquets : API de Packagist (repo.packagist.org/p2) et
  registre npm, interrogés le 14 décembre 2026.
