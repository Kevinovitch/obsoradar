# 0006 : serverless sur AWS avec Bref, déployé avec osls

- Date : 16 décembre 2026
- Statut : accepté

## Contexte

Obsoradar est une démo publique à faible trafic, sans équipe pour maintenir un serveur. Elle doit être en ligne tôt, coûter presque rien et se déployer par une seule commande.

Le cadrage prévoyait AWS SAM pour décrire l'infrastructure. Or Bref, qui fait tourner PHP sur Lambda, fournit un plugin pour Serverless Framework et son fork libre osls, pas pour SAM.

## Décision

L'application est serverless, dans la région `eu-west-3` :

- L'API Slim tourne sur Lambda avec Bref 3 (PHP 8.5, mode FPM), derrière une API Gateway HTTP API qui ne lui transmet que `/v1/*`.
- Les analyses et le cache iront dans DynamoDB, le front sur S3 et CloudFront. Chaque ressource est ajoutée par le ticket qui l'utilise.
- Les journaux vont dans CloudWatch, conservés 7 jours.

L'infrastructure est décrite dans `serverless.yml` et déployée avec osls 4, en version exacte dans `package.json`. Il n'y a qu'un environnement, `prod`.

`make deploy` déploie le commit courant, puis échoue si `/v1/health` n'annonce pas son SHA (ADR 0012).

## Conséquences

**Positives**

- Aucun serveur à maintenir, et un coût quasi nul à ce niveau de trafic.
- Le plugin Bref choisit la couche PHP adaptée à la version installée par Composer.
- CloudFormation garde l'état de l'infrastructure : aucun état distant à gérer.

**Négatives**

- Une requête est coupée à 29 secondes par API Gateway. La Lambda s'arrête à 28 secondes.
- La première requête après une période d'inactivité est plus lente (démarrage à froid).
- Node.js devient nécessaire pour déployer, mais pas pour développer l'API.

**Écarts assumés**

- osls remplace AWS SAM, prévu au cadrage.
- osls 4 est utilisé, alors que les documents du projet le décrivent comme le fork de Serverless Framework v3. La branche 3 est étiquetée `legacy` sur npm, et les deux génèrent les mêmes ressources pour cette stack.
- Hors de `/v1`, l'erreur 404 vient d'API Gateway et ne suit pas la RFC 9457. En contrepartie, ces requêtes ne déclenchent pas la Lambda.

## Alternatives écartées

- **AWS SAM** : outil officiel d'AWS, mais l'ARN de la couche Bref serait à référencer et à mettre à jour à la main.
- **Serverless Framework 4** : demande un compte, et une licence payante au-delà d'un certain chiffre d'affaires.
- **Conteneurs (ECS Fargate) ou serveur EC2** : un coût permanent et plus d'infrastructure à gérer pour un trafic presque nul.
