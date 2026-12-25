# 0014 : déploiement continu par OIDC

- Date : 25 décembre 2026
- Statut : accepté

## Contexte

`make deploy` se lance à la main depuis un poste qui détient une clé AWS (ADR 0006). La version en ligne dépend donc de quelqu'un, et peut prendre du retard sur `main`.

GitHub Actions peut déployer à chaque fusion, mais il lui faut un accès à AWS. Le dépôt est public : on ne veut y stocker aucune clé d'accès permanente.

## Décision

**Déclenchement.** Un push sur `main` lance la QA, puis le job `deploy` si elle est verte. Ce job exécute `make deploy`, comme sur le poste : il échoue si `/v1/health` n'annonce pas le commit déployé. Une PR ne lance que la QA.

**Accès.** GitHub présente un jeton OIDC, qu'AWS échange contre des identifiants temporaires du rôle `obsoradar-github-deploy`. Le rôle exige l'égalité stricte de deux champs du jeton :

- `aud` : `sts.amazonaws.com`.
- `sub` : ce dépôt et la branche `main`. GitHub y met les identifiants numériques du compte et du dépôt, si bien qu'un dépôt recréé sous le même nom serait refusé.

**Droits.** Le rôle ne peut agir que sur les ressources de la stack `obsoradar-prod`. Un ticket qui ajoute un service AWS ajoute aussi les droits correspondants.

**Création.** Le rôle est décrit dans `infra/github-deploy-role.yml`, une stack CloudFormation à part, déployée depuis le poste. Son ARN est dans la variable GitHub `AWS_DEPLOY_ROLE_ARN`, pour ne pas publier le numéro de compte dans le code.

## Conséquences

**Positives**

- Aucune clé AWS à stocker ni à renouveler dans GitHub.
- `main` et la version en ligne restent alignées, et la QA passe toujours avant.
- Le poste et la CI déploient par la même commande.

**Négatives**

- Modifier les droits du rôle demande une commande depuis le poste, avant la fusion qui en a besoin.
- Le rôle refuse toute autre branche : un changement du déploiement ne se teste en réel qu'une fois fusionné.
- Ajouter un `environment` GitHub au job changerait le `sub`, et AWS refuserait l'accès.

**Écarts assumés**

- Le rôle peut modifier la politique du rôle d'exécution de la Lambda, pour lui donner accès aux futures tables DynamoDB. Un code malveillant fusionné sur `main` pourrait s'en servir pour élargir ses droits. Une permissions boundary l'empêcherait, mais elle est jugée excessive pour une démo à un seul mainteneur.
- Les droits API Gateway couvrent toutes les API HTTP de la région, car AWS génère leur identifiant.
- Le fournisseur OIDC de GitHub est unique par compte AWS, et un autre projet l'a déjà créé. Le template le référence sans le gérer : si cet autre projet le supprime, le déploiement s'arrête.

## Alternatives écartées

- **Clé d'accès IAM dans les secrets GitHub** : permanente, à renouveler, et utilisable de partout si elle fuit.
- **Rôle décrit dans `serverless.yml`** : il devrait exister avant le déploiement qui le crée, et pourrait modifier ses propres droits.
- **Politique `AdministratorAccess`** : plus simple, mais elle donnerait à la CI tout le compte, autres projets compris.
- **Workflow de déploiement séparé** (`workflow_run`) : un fichier et un déclencheur de plus, pour ce que fait déjà `needs`.
