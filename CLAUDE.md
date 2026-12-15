# Obsoradar

Projet vitrine : radar d'obsolescence qui analyse un `composer.lock` ou un `package-lock.json` et en tire un plan de migration priorisé. Stack : PHP 8.5, Slim 4.16, Angular 22, AWS Lambda via Bref 3, déployé avec osls.
Jira : kevinovitch-projects.atlassian.net, projet OBSO.

## Documents de référence
@docs/architecture/choix-architecturaux.md
- Outils et dépendances : docs/stack/outils-et-dependances.md
- Ordre d'implémentation : docs/ordre-implementation.md
- DoD commune : docs/dod.md
- ADR : docs/adr/NNNN-titre.md (lis ceux qui existent avant tout plan)

## Règle de priorité
Le code respecte les best practices, SOLID, KISS, YAGNI et applique des design patterns
quand c'est utile. Mais surtout, il applique totalement les décisions de
docs/architecture/choix-architecturaux.md (hexagonal avec un port par service externe,
serverless sur Lambda, DDD et CQRS en version légère, un seul événement traité en mémoire ;
pas d'Event Sourcing, pas de microservices, pas de BFF). En cas de conflit, c'est ce
document qui prévaut. Tout écart passe par un nouvel ADR, avec mon accord.

## Méthode de travail
1. Tu lis le ticket Jira (connecteur Atlassian) et tu proposes un plan, puis tu attends
   ma validation. Aucun fichier modifié avant mon « oui ».
2. Après validation, tu écris toi-même le code, qui doit impérativement concerner
   UNIQUEMENT LE PÉRIMÈTRE DU TICKET. Si une autre modification te paraît nécessaire,
   tu t'arrêtes et tu me demandes.
3. Si le ticket ne nécessite pas de code, tu me le dis en le justifiant et tu me donnes
   les instructions pas à pas : je les exécute moi-même.
4. On vérifie chaque critère et on fait un bilan (skill bilan-dod-ticket).
5. Pour chaque PR que tu proposes d'ouvrir, y compris les PR de correctif, tu écris sa
   description complète, prête à coller, dans le même message (modèle de ticket-vers-code).
6. Dans la skill ticket-vers-code, l'étape 3 « instructions pour Claude Code » ne
   s'applique pas ici : c'est toi qui exécutes le plan validé.

## Git et actions sensibles
- Dépôt public GitHub : Kevinovitch/obsoradar.
- Une branche par ticket, OBSO-<n>-<nom-court>, créée depuis origin/main à jour.
- Message de commit : « OBSO-<n> <titre du ticket> ».
- Jamais sans mon accord explicite : push, ouverture de PR, écriture dans Jira
  (commentaire, création, transition), commande AWS ou osls destructive
  (dont `osls remove`), suppression de volume.
- Jamais de --force ; --force-with-lease seulement avec mon accord.

## Commandes
- Qualité : make qa (à compléter quand le socle existe)
