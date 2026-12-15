# 0001 : Architecture hexagonale, ports et adaptateurs

- Date : 15 décembre 2026
- Statut : accepté

## Contexte

Obsoradar interroge plusieurs services externes (endoflife.date, OSV.dev, Packagist, registre npm) et stocke ses analyses dans DynamoDB. Ces services peuvent changer ou tomber en panne, et les règles métier doivent rester testables sans réseau.

Le projet illustre aussi une migration progressive : une application dont les dépendances sont isolées se migre par morceaux.

## Décision

Le code est réparti en trois couches, et les dépendances pointent vers le domaine :

| Couche | Rôle | Peut dépendre de |
|---|---|---|
| `src/Domain` | règles métier | rien |
| `src/Application` | cas d'usage | Domain |
| `src/Infrastructure` | HTTP (Slim) et adaptateurs | Domain, Application, bibliothèques externes |

Chaque service externe est un adaptateur derrière un port : `EndOfLifeProvider`, `VulnerabilityProvider`, `PackageRegistry`, `AnalysisRepository`, `Cache` et `Clock`. Les ports et leurs adaptateurs sont créés par les tickets qui en ont besoin. Les ports vivent dans `src/Application/Port`, avec les types de résultat qu'ils renvoient.

Deptrac vérifie ces règles dans `composer qa`, donc sur chaque PR. Les classes natives de PHP restent permises partout.

## Conséquences

**Positives**

- Changer de fournisseur ne touche pas au métier.
- Le cœur se teste sans réseau, avec des adaptateurs en mémoire.
- Une dépendance interdite fait échouer la CI, sans attendre une relecture.

**Négatives**

- Plus de fichiers et d'interfaces que dans une application Slim classique.

**Écarts assumés**

- `composer/semver` est autorisé dans le domaine (ADR 0010). Autoriser une autre bibliothèque externe dans le domaine ou l'application demande de modifier `deptrac.yaml` et de le justifier dans un ADR.

## Alternatives écartées

- **Contrôleurs Slim appelant directement les services externes** : plus rapide à écrire, mais le métier dépendrait du framework et du réseau.
- **Microservices** : ils isoleraient aussi les dépendances, au prix de plusieurs déploiements pour un seul petit domaine.
