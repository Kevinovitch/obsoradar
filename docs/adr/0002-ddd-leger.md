# 0002 : DDD léger, value objects et agrégat Analysis

- Date : 15 décembre 2026
- Statut : accepté

## Contexte

Le diagnostic repose sur des règles précises : écart de versions majeures, gravité d'une vulnérabilité, fin de support, score de risque. Portées par des chaînes et des entiers, ces règles se répètent et chaque appelant doit revérifier ses données.

Le domaine est petit : un seul contexte, une seule équipe.

## Décision

Des value objects immuables, dans `src/Domain`, valident leurs données à la création et portent les règles :

| Value object | Règle |
|---|---|
| `Version` | comparaison sémantique, nombre de versions majeures de retard |
| `Ecosystem` | `composer` ou `npm` |
| `PackageName` | format du nom selon l'écosystème |
| `Severity` | LOW < MEDIUM < HIGH < CRITICAL |
| `SupportStatus` | ENDING_SOON à moins de 6 mois de la fin de support, END_OF_LIFE dès le lendemain du dernier jour |
| `RiskScore` | de 0 à 100 ; A de 0 à 19, B de 20 à 39, C de 40 à 59, D de 60 à 79, E de 80 à 100 |

Une donnée invalide lève une exception du domaine : `InvalidVersion`, `InvalidPackageName` ou `InvalidRiskScore`. La date du jour est toujours passée en paramètre, jamais lue par le domaine.

L'agrégat `Analysis`, ses entités `Dependency` et le calcul du plan priorisé s'appuient sur ces objets. Ils sont créés par OBSO-16.

## Conséquences

**Positives**

- Un value object qui existe est valide : aucune vérification à refaire ailleurs.
- Les règles se testent sans réseau ni framework.

**Négatives**

- Plus de classes que des types natifs, et une conversion à faire aux frontières (JSON, DynamoDB).

**Écarts assumés**

- `Version` s'appuie sur une bibliothèque externe, voir l'ADR 0010.

## Alternatives écartées

- **Types natifs et services de calcul** : moins de classes, mais des règles dispersées et des états invalides possibles.
- **DDD complet** (bounded contexts multiples, context mapping) : sans intérêt pour un seul petit contexte.
