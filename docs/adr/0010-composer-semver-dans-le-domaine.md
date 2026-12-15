# 0010 : composer/semver autorisé dans le domaine

- Date : 15 décembre 2026
- Statut : accepté

## Contexte

Selon l'ADR 0001, le domaine ne dépend d'aucune bibliothèque externe. Or le value object `Version` doit comparer des versions, préversions comprises, ce que `composer/semver` fait déjà et que Composer utilise lui-même.

## Décision

Le domaine peut utiliser `composer/semver`, et aucune autre bibliothèque. Deptrac le vérifie avec une couche `Semver`, accessible au seul domaine.

La bibliothèque reste encapsulée dans `Version` : aucun de ses types n'apparaît dans une signature publique, et ses erreurs sont converties en `InvalidVersion`.

## Conséquences

**Positives**

- Des règles de comparaison éprouvées, sans code à maintenir.
- La bibliothèque est en PHP pur, sans dépendance ni accès réseau : le domaine se teste toujours seul.

**Négatives**

- Le domaine dépend du rythme de publication d'un tiers.
- `composer/semver` suit les règles de Composer, pas celles de npm. Il refuse des préversions npm valides comme `1.0.0-next.3` ou `1.0.0-canary.20`.

**Écarts assumés**

- Exception à la règle « le domaine ne dépend de rien » de l'ADR 0001.
- Les versions non comparables lèvent `InvalidVersion` : ces préversions npm, et les branches comme `dev-main`, qui n'ont pas de version majeure. L'import des lockfiles devra signaler ces paquets sans faire échouer l'analyse.

## Alternatives écartées

- **Un port `VersionComparator` et son adaptateur** : le domaine resterait pur, mais `Version` perdrait son comportement au profit d'un service, pour une bibliothèque que l'on ne compte pas remplacer.
- **Une comparaison écrite à la main** : elle réécrirait, avec ses bogues, ce que la bibliothèque fait déjà.
