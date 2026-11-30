SHELL = C:/Program Files/PowerShell/7/pwsh.exe
.PHONY: check deploy_dev deploy_prod

DEV_SSH ?= ssh ghosty-dev

PROD_SSH ?= ssh ghosty-prod

REMOTE_DEPLOY = bash /var/www/ghosty/deploy/deploy.sh

BUMP ?= patch

RELEASE_BUMPS = patch minor major

RESET ?= 0

RESET_OPTION = $(if $(filter 1,$(RESET)),--reset,)

DEPLOY_BRANCH := $(shell git rev-parse --abbrev-ref HEAD)

CONFIRM_DEPLOY = $$answer = Read-Host "Deployer $(DEPLOY_BRANCH) sur $(1) ? Tape $(1) pour confirmer"; if ($$answer -ne '$(1)') { Write-Host 'Deploiement annule.'; exit 1 }

ENSURE_BRANCH_PUSHED = git fetch origin --quiet; if ((git rev-parse HEAD) -ne (git rev-parse origin/$(DEPLOY_BRANCH))) { Write-Host 'Pousse $(DEPLOY_BRANCH) sur GitHub avant de deployer.'; exit 1 }

ENSURE_CLEAN_TREE = if (git status --porcelain) { Write-Host 'Commite ou range tes modifications avant de deployer.'; exit 1 }

PACKAGE_VERSION = (Get-Content frontend/package.json | ConvertFrom-Json).version

BRANCH_VERSION = $$slug = ('$(DEPLOY_BRANCH)' -split '/')[-1] -replace '[^A-Za-z0-9-]', '-'; $$version = "$$($(PACKAGE_VERSION))-$${slug}.$$(git rev-parse --short HEAD)"


check:
	cd backend && php vendor/bin/pint --test && php vendor/bin/phpstan analyse --memory-limit=2G --no-progress && php vendor/bin/phpunit
	cd frontend && npm run lint && npx vitest run

deploy_dev:
	@$(call CONFIRM_DEPLOY,dev)
	@$(ENSURE_BRANCH_PUSHED)
	@$(BRANCH_VERSION); Write-Host "Version deployee : $$version"; $(DEV_SSH) "$(REMOTE_DEPLOY) $(DEPLOY_BRANCH) $$version $(RESET_OPTION)"

deploy_prod:
	$(if $(filter $(RELEASE_BUMPS),$(BUMP)),,$(error BUMP doit valoir patch, minor ou major (ex. make deploy_prod BUMP=minor)))
	$(if $(filter main,$(DEPLOY_BRANCH)),,$(error La prod se deploie uniquement depuis main))
	$(if $(filter 1,$(RESET)),$(error RESET est interdit en prod),)
	@$(ENSURE_CLEAN_TREE)
	@$(ENSURE_BRANCH_PUSHED)
	@$(call CONFIRM_DEPLOY,prod)
	$(MAKE) check
	cd frontend && npm version $(BUMP) --no-git-tag-version
	@$$version = $(PACKAGE_VERSION); git add frontend/package.json frontend/package-lock.json && git commit -m "release v$$version" && git tag "v$$version" && git push origin main "v$$version" && $(PROD_SSH) "$(REMOTE_DEPLOY) main $$version"
