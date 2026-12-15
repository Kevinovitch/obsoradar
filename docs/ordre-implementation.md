# Obsoradar : ordre d'implémentation

Dec 14, 2026 · @Kevin Tutala

Les 23 stories du périmètre tiennent en 14 vagues, dont 9 en paires de
worktrees. L'API est en ligne mardi midi (walking skeleton) et la démo
complète mercredi soir. Les clés sont celles de Jira.

## Ordre par couches

Une paire (∥) se mène en deux worktrees, et la vague suivante ne démarre
que lorsque ses dépendances sont fusionnées.

1.  **Socle** : OBSO-12, le dépôt et Docker.

2.  **Socle** : OBSO-13, la QA et la CI. Ce ticket passe en premier,
    pour que tout ce qui suit soit vérifié automatiquement.

3.  **Conventions et domaine** : OBSO-14 ∥ OBSO-15. Le format d'erreur
    précède tout endpoint, et les value objects ne touchent pas le HTTP.

4.  **Domaine et healthcheck** : OBSO-16 ∥ OBSO-17. L'agrégat dépend de
    15, le healthcheck de 14.

5.  **Déploiement au plus tôt** : OBSO-18 ∥ OBSO-20. On règle AWS tant
    que le code est simple. L'authentification ne dépend que du format
    d'erreur, et elle doit précéder les routes métier.

6.  **Déploiement continu** : OBSO-19, qui a besoin de la stack créée
    par 18.

7.  **Persistance** : OBSO-21 ∥ OBSO-25, les deux adaptateurs DynamoDB.
    Le cache vient avant les sources externes, qui s'appuient dessus.

8.  **Sources externes** : OBSO-22 ∥ OBSO-23.

9.  **Dernière source et front** : OBSO-24 ∥ OBSO-31. Le front de
    connexion n'a besoin que de 20.

10. **Cœur** : OBSO-26, RunAnalysis, seul. C'est le point de convergence
    de 16, 20 et 21 à 25.

11. **Requêtes** : OBSO-27 ∥ OBSO-28.

12. **Observabilité et protection** : OBSO-29 ∥ OBSO-30. La limitation
    de débit vient après la connexion, et le journal suppose l'événement
    émis par 26.

13. **Front** : OBSO-32 ∥ OBSO-33.

14. **Finitions** : OBSO-34, le README et la démo. Les ADR s'écrivent au
    fil de l'eau, chacun dans le ticket où la décision s'applique.

15. **Bonus, par ordre de valeur** : OBSO-35 (rapport de risques
    résiduels, livrable cité par l'offre), puis OBSO-36 (Go sur Lambda).

## Planning et jalons

Le planning repose sur 6 heures mardi et 6 heures mercredi, plus un
début lundi soir si tu le peux. Les durées sont des estimations.

| Créneau | Vagues | Tickets | Jalon |
|----|----|----|----|
| Lundi 14, soir (environ 1 h 30) | 1 à 2 | OBSO-12, 13 | Avant de commencer : instructions du projet (étape 6) |
| Mardi 15, matin | 3 à 5 | OBSO-14 à 18, 20 | Guide worktrees avant la vague 3, guide de déploiement pour la vague 5 ; **API en ligne mardi midi** |
| Mardi 15, après-midi | 6 à 8 | OBSO-19, 21 à 23, 25 | Déploiement continu actif |
| Mercredi 16, matin | 9 à 11 | OBSO-24, 26 à 28, 31 | Analyse ZF2 de bout en bout par l'API |
| Mercredi 16, après-midi | 12 à 14 | OBSO-29, 30, 32 à 34 | **Démo complète en ligne** |
| Nuit de mercredi à jeudi | 15 | OBSO-35, puis 36 | Bonus seulement si tout le reste est fini |

Si un créneau dérape, on coupe d'abord le bonus, puis OBSO-30
(limitation de débit), puis OBSO-29 (journal), en gardant toujours la
démo en ligne.
