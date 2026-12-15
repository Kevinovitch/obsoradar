.PHONY: qa
qa:
	docker compose run --rm --user "$$(id -u):$$(id -g)" api composer qa
