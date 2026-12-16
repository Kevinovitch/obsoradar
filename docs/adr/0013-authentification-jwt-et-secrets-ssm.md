# 0013 : authentification par JWT et secrets dans SSM

- Date : 16 décembre 2026
- Statut : accepté

## Contexte

L'API est publique, mais seul le compte de démo doit pouvoir lancer et lire des analyses. Il n'y a qu'un compte et pas de gestion d'utilisateurs.

Le dépôt est public : ni la clé de signature ni le hash du mot de passe ne peuvent y figurer.

## Décision

**Connexion.** `POST /v1/auth/token` appelle le cas d'usage `IssueAccessToken`, qui vérifie l'e-mail et le hash du mot de passe, puis émet un JWT HS256 valable 1 heure. Le port `AccessTokens` isole `lcobucci/jwt` de l'application. Ce n'est pas une commande CQRS : rien n'est écrit.

**Protection.** `AuthenticationMiddleware` s'exécute avant le routage et exige un jeton partout, sauf sur les chemins exacts `/v1/health` et `/v1/auth/token`.

**Erreurs.** Toutes suivent la RFC 9457 :

- 401 si les identifiants sont faux, sans dire lequel, ou si le jeton est absent, invalide ou expiré. Le hash est vérifié même si l'e-mail est faux, pour que le temps de réponse ne révèle rien.
- 422 si un champ manque. `errors` contient alors des objets `pointer` et `detail`, comme dans l'exemple de la RFC.
- 400 si le corps n'est pas un objet JSON.

**Secrets.** Ils sont dans SSM Parameter Store, en SecureString. Sur Lambda, les variables `DEMO_PASSWORD_HASH` et `JWT_SECRET` valent `bref-ssm:<nom du paramètre>`, et `bref/secrets-loader` les remplace par les vraies valeurs au démarrage. En local, elles viennent du shell ou d'un fichier `.env` ignoré par git. `public/index.php` est le seul à les lire.

## Conséquences

**Positives**

- Une route ajoutée plus tard est protégée sans y penser.
- Les secrets n'apparaissent ni dans le dépôt, ni dans CloudFormation, ni dans la configuration de la Lambda.
- Le code ne dépend pas de SSM : il lit des variables d'environnement, en local comme en ligne.

**Négatives**

- Un jeton émis reste valable jusqu'à son expiration : il n'y a pas de révocation.
- Changer un secret demande de redéployer, car les instances en cours gardent l'ancienne valeur.
- Si un paramètre manque dans SSM, la Lambda ne démarre pas, healthcheck compris. Les paramètres doivent donc être créés avant le déploiement.

**Écarts assumés**

- Une route inconnue appelée sans jeton renvoie 401, et non 404. Avec un jeton, elle renvoie 404.
- SSM est un service externe sans port dédié : c'est Bref qui le lit, avant que l'application démarre.
- Sans secrets, en local, l'API démarre et répond au healthcheck, mais la connexion échoue en 500. Aucune valeur par défaut ne les remplace.

## Alternatives écartées

- **`${ssm:…}` dans `serverless.yml`** : la valeur serait résolue au déploiement, puis visible en clair dans la configuration de la Lambda.
- **Adaptateur SSM écrit à la main** : du code et un cache à maintenir, pour ce que fait déjà `bref/secrets-loader`.
- **Secrets Manager** : payant, sans avantage ici puisqu'il n'y a pas de rotation automatique.
- **Authorizer JWT d'API Gateway** : il demande un fournisseur OpenID Connect et des clés asymétriques, et ne fonctionnerait pas en local.
- **Middleware posé sur le seul groupe de routes protégées** : une route ajoutée hors du groupe serait publique par oubli.
- **Refresh token** : inutile pour un seul compte et une session courte.
