<!-- Managed by Foundation — do not edit in the project. -->
# AGENTS

This project follows **Foundation Standard v2** (`MVP-Development-Foundation/STANDARD.md`).

Read, in this order, before any change:

1. `AI/PROJECT.md` — what this project is (project-specific)
2. `AI/RULES.md` — the rules (same in every project)
3. `AI/WORKFLOW.md` — how to work (same in every project)
4. `foundation.json` — type, id, build settings

Commands: `npm run dev` · `npm run build` · `npm test` · `npm run check`.

## Deploy (MANDATORY)

One path only: commit → push the default branch → `.github/workflows/deploy.yml`
(check → build → deploy → verify the live site).

- **One workflow file.** Never add a second deploy or quality workflow.
- **Never** upload or edit `.env*`, `conf/`, uploads or the database on the server. Only exception: the deploy creates a default `.env` when none exists.
- **Never** run `composer update` / `npm update` on the server or in CI. Update locally and commit the lock file
  in the same commit as `composer.json` / `package.json`.
- Code, test and build errors, high/critical vulnerabilities and a broken site stop the deploy. Everything else only warns.
- Fix what fails. Never hide it or switch a check off to get a green run.
- Local = GitHub: both run `scripts/check.sh` inside `docker/check.yml`. Add checks there only.
- Before a push: `docker compose -f docker/check.yml run --rm --build check`
  (automatic after `git config core.hooksPath .githooks`). Updates: same command with `fix`.
- These files are managed: change them in Foundation (`kit/checked`, `kit/deploy`), then `node tools/sync.mjs <code>`.
- Done means: the run is green and `/api/health` shows the pushed commit.
