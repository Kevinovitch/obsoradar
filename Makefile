COMPOSER_INSTALL = docker compose run --rm --user "$$(id -u):$$(id -g)" -e COMPOSER_HOME=/tmp/composer api composer install --no-interaction --no-progress

.PHONY: qa
qa:
	docker compose run --rm --user "$$(id -u):$$(id -g)" api composer qa

# Déploie le commit courant, puis vérifie que l'API en ligne l'annonce (ADR 0006 et 0012).
.PHONY: deploy
deploy:
	@test -z "$$(git status --porcelain)" || { echo "Dépôt non commité : le SHA déployé serait faux." >&2; exit 1; }
	@set -e; \
	trap '$(COMPOSER_INSTALL)' EXIT; \
	$(COMPOSER_INSTALL) --no-dev; \
	APP_VERSION=$$(git rev-parse --short HEAD); export APP_VERSION; \
	npx osls deploy; \
	url=$$(aws cloudformation describe-stacks --region eu-west-3 --stack-name obsoradar-prod \
		--query 'Stacks[0].Outputs[?OutputKey==`HttpApiUrl`].OutputValue' --output text); \
	health=$$(curl --fail --silent --show-error "$$url/v1/health"); \
	echo "$$url/v1/health : $$health"; \
	case "$$health" in \
		*"\"version\":\"$$APP_VERSION\""*) ;; \
		*) echo "Version attendue : $$APP_VERSION" >&2; exit 1 ;; \
	esac
