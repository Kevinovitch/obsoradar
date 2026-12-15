# 0011 : Barème de risque et seuil critique

- Date : 15 décembre 2026
- Statut : accepté

## Contexte

Le plan de migration trie les dépendances par score de risque, de 0 à 100 (ADR 0002). Le barème d'OBSO-16 laisse deux points ouverts : le cumul de plusieurs vulnérabilités, et la définition d'un « risque critique », compté dans `AnalysisCompleted`.

## Décision

Le score d'une dépendance est la somme de ces points, plafonnée à 100 :

| Raison | Points |
|---|---|
| Vulnérabilité critique | 50 |
| Vulnérabilité haute, sans vulnérabilité critique | 30 |
| Fin de support | 30 |
| Paquet abandonné | 20 |
| Versions majeures de retard | 5 par version, 20 au plus |

- Seule la vulnérabilité la plus grave compte, quel que soit leur nombre.
- Une donnée inconnue et une fin de support proche valent 0 point.
- Un risque critique est une dépendance notée E, donc de score 80 ou plus.
- Le plan exclut les dépendances de score 0. À score égal, il suit l'ordre alphabétique.

## Conséquences

**Positives**

- Chaque score s'explique par une courte liste de raisons, que l'API pourra afficher.
- Le classement distingue un paquet vulnérable et abandonné d'un paquet seulement vulnérable.

**Négatives**

- Le nombre de vulnérabilités n'influence pas le score.
- Les gravités moyenne et basse n'apparaissent pas dans le score.

**Écarts assumés**

- Une vulnérabilité critique seule vaut 50, donc la note C : elle n'est pas comptée comme risque critique.
- Une source en panne abaisse les scores, faute de données. OBSO-26 le signalera dans `warnings`.

## Alternatives écartées

- **Cumuler toutes les vulnérabilités** : deux critiques suffiraient à atteindre 100, et le classement ne distinguerait plus ces paquets.
- **Compter comme critique toute dépendance ayant une vulnérabilité critique** : le compteur ignorerait l'abandon et la fin de support, et contredirait la note affichée.
