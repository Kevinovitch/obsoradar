Dépôt public obsoradar, environnement Docker, outillage qualité et CI
GitHub Actions.

**DoD commune (rappelée dans chaque bilan de ticket)**

- \[ \] Chaque critère d'acceptation est vérifié, avec une preuve (test,
  commande ou capture).

- \[ \] Les tests du ticket sont écrits et verts.

- \[ \] La suite qualité est verte : PHPUnit, PHPStan niveau max, PHP CS
  Fixer, Deptrac (et Vitest, ESLint pour le front).

- \[ \] La couverture du domaine et de l'application est d'au moins 90
  %, et celle du projet d'au moins 80 %.

- \[ \] openapi.yaml est à jour, et les tests fonctionnels valident les
  réponses contre lui.

- \[ \] Un ADR est écrit si une décision est prise ou modifiée.

- \[ \] La PR est relue et fusionnée, et la CI est verte sur main.
