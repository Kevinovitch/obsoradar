# 0004 : Événement AnalysisCompleted en mémoire (PSR-14), sans broker

- Date : 15 décembre 2026
- Statut : accepté

## Contexte

La fin d'une analyse doit être journalisée (nombre de dépendances, nombre de risques critiques, durée) sans que le domaine connaisse le journal. L'analyse est synchrone : la réponse HTTP contient déjà son résultat.

## Décision

Un seul événement métier existe : `AnalysisCompleted`. `Analysis::complete()` l'enregistre dans l'agrégat, et `releaseEvents()` le rend une seule fois.

L'événement est une classe PHP simple, sans dépendance à PSR-14, que Deptrac interdit dans le domaine. Il porte l'identifiant de l'analyse, l'écosystème, le nombre de dépendances, le nombre de risques critiques (ADR 0011) et la durée en millisecondes.

Sa distribution se fait en mémoire, par un dispatcher PSR-14 placé dans l'infrastructure. OBSO-26 libère l'événement après la sauvegarde, et OBSO-29 ajoute le dispatcher et le handler qui écrit le journal.

## Conséquences

**Positives**

- Le domaine se teste sans dispatcher : il suffit de lire les événements enregistrés.
- Ajouter une réaction à la fin d'une analyse ne modifie pas l'agrégat.

**Négatives**

- Un événement non libéré est perdu sans bruit : le cas d'usage doit appeler `releaseEvents()`.
- Si la Lambda s'arrête entre la sauvegarde et la distribution, l'événement est perdu. C'est acceptable pour un journal.

## Alternatives écartées

- **Broker (SQS, EventBridge)** : de la latence et du coût pour un traitement synchrone.
- **Journaliser directement dans le cas d'usage** : plus court, mais le cas d'usage dépendrait du journal.
- **Agrégat qui appelle le dispatcher** : le domaine dépendrait de PSR-14, et l'événement partirait avant la sauvegarde.
