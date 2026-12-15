# Obsoradar : choix architecturaux

Dec 14, 2026 · @Kevin Tutala

Obsoradar retient une architecture hexagonale, un DDD et un CQRS légers,
un seul événement métier interne et un déploiement serverless sur AWS
Lambda. Il écarte l'Event Sourcing et les microservices. Ce document est
la référence supérieure du projet.

## Règle de priorité

> Le code doit respecter les best practices, les principes SOLID, KISS,
> YAGNI et appliquer des design patterns quand c'est utile. Mais
> surtout, il doit appliquer totalement les décisions d'architecture du
> présent document. En cas de conflit entre ces principes et une
> décision du document, **c'est le document qui prévaut**.

Tout écart ultérieur passe par un nouvel ADR, avec l'accord de Kevin.

## Verdicts par style

**Architecture hexagonale : oui.** Chaque source externe est un
adaptateur derrière un port : EndOfLifeProvider (endoflife.date),
VulnerabilityProvider (OSV.dev), PackageRegistry (Packagist, registre
npm), AnalysisRepository (DynamoDB), Cache et Clock. On change de
fournisseur sans toucher au métier, et le cœur se teste sans réseau
grâce à des adaptateurs en mémoire. Slim 4 reste dans la couche d'entrée
HTTP : les contrôleurs ne font qu'appeler un cas d'usage. C'est aussi le
meilleur argument pour la mission : une application dont les dépendances
sont isolées se migre par morceaux.

**DDD : oui, en version légère.** Des value objects immuables portent
les règles : PackageName, Version (comparaison sémantique et écart de
versions majeures), Ecosystem (composer ou npm), Severity, SupportStatus
(supporté, fin proche, fin de support) et RiskScore. L'agrégat Analysis
regroupe les entités Dependency et calcule le plan de migration
priorisé. Pas de bounded contexts multiples ni de context mapping : le
domaine est un seul petit contexte.

**CQRS : oui, en version légère.** Les écritures passent par une
commande, RunAnalysis (import du lockfile puis diagnostic), traitée par
son handler. Les lectures passent par des requêtes dédiées :
GetAnalysis, ListAnalyses et GetMigrationPlan. Un petit dispatcher
maison suffit, sans bibliothèque de bus. Pas de base séparée en lecture
et en écriture, ni de projections asynchrones.

**Event-Driven : à petite dose.** Un seul événement métier,
AnalysisCompleted, émis par l'agrégat et distribué en mémoire via un
dispatcher PSR-14. Son handler écrit un journal structuré dans
CloudWatch (nombre de dépendances, nombre de risques critiques, durée).
Pas de broker (SQS, EventBridge) : l'analyse est synchrone, et un broker
n'apporterait que de la latence et du coût.

**Event Sourcing : non.** Aucun besoin métier de rejouer l'historique :
une analyse est un instantané, stocké tel quel. Le coût (store
d'événements, projections, versionnement des événements) mangerait une
bonne part des 15 heures. En entretien, expliquer pourquoi on l'a écarté
vaut plus que l'avoir fait.

**Serverless : oui.** L'offre cite AWS Lambda : l'API Slim tourne sur
Lambda via Bref derrière API Gateway (HTTP API), le front sur S3 +
CloudFront, les analyses dans DynamoDB. Coût quasi nul dans l'offre
gratuite, et aucun serveur à maintenir. Limite assumée : 29 secondes
maximum par requête côté API Gateway, d'où les appels groupés à OSV
(querybatch) et le cache.

**Microservices : non.** Une seule API, un seul déploiement : découper
un domaine aussi petit multiplierait la CI, les déploiements et les
pannes réseau sans bénéfice. Écart prévu si le bonus Go est fait : un
scanner OSV en Go sur une seconde Lambda, branché comme un simple
adaptateur derrière le port VulnerabilityProvider. C'est un service
isolé, pas une architecture microservices.

**BFF : non.** Le front Angular consomme directement l'API publique
versionnée : un seul client, donc aucune raison d'ajouter une couche
intermédiaire.

## Vue d'ensemble

<img src="media/image1.png" style="width:6in;height:3.53571in"
alt="Obsoradar · ports et adaptateurs" />

Obsoradar · ports et adaptateurs

Les requêtes entrent par la gauche et ne touchent le cœur qu'à travers
les cas d'usage ; à droite, chaque service externe est un adaptateur
remplaçable derrière son port.

## ADR à écrire dans le dépôt

Un ADR court par choix et par rejet, dans docs/adr/NNNN-titre.md, écrit
au moment où la décision est appliquée dans le code.

| N° | Titre | Nature |
|----|----|----|
| 0001 | Architecture hexagonale, ports et adaptateurs | Choix |
| 0002 | DDD léger : value objects et agrégat Analysis | Choix |
| 0003 | CQRS léger sans bus ni base de lecture | Choix |
| 0004 | Événement AnalysisCompleted en mémoire (PSR-14), sans broker | Choix |
| 0005 | Slim 4 plutôt que Symfony | Choix |
| 0006 | Serverless : Lambda via Bref, S3 + CloudFront, DynamoDB, déployés avec osls (écart avec SAM, décidé le 14/12) | Choix |
| 0007 | Pas d'Event Sourcing | Rejet |
| 0008 | Pas de microservices (et statut du scanner Go en bonus) | Rejet |
| 0009 | Pas d'Oracle en production | Rejet |

Modèle : titre, date et statut (accepté ou remplacé par NNNN), puis
Contexte, Décision, Conséquences (positives, négatives, écarts assumés)
et Alternatives écartées.
