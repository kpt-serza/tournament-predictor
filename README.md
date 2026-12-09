# Tournament Predictor

A Czech-language sports prediction application built with PHP, PDO, MariaDB and Tailwind CSS. This standalone portfolio edition supports private, points-only tournaments; it is not a betting or payment platform.

## Features

- Invitation-only registration, password hashing and session-based authentication.
- Match administration, one immutable prediction per user per match, server-side UTC cutoff and score validation.
- Individual and team leaderboards; teams of one to three players.
- Predictions from other users remain private until the match starts.
- Docker Compose local environment, database schema, local Tailwind build and PHP checks in GitHub Actions.

## Local demo (Docker Compose)

Requirements: Docker with Compose v2, network access for building images and dependencies, and port 8080 available. Run from this repository's root:

```bash
cp .env.example .env
```

Generate three distinct values (for example `openssl rand -hex 32`, run three times). Put them in `.env` as `DB_PASSWORD`, `DB_ROOT_PASSWORD`, and `APP_INVITE_CODE`. Do not commit the file.

```bash
docker compose up --build -d
```

Open <http://localhost:8080>. The database starts empty. Create an administrator (Bash example, enter a password of 12–72 bytes; it is not echoed or passed as a command argument):

```bash
read -rsp 'Admin password: ' admin_pw; printf '\n'
printf '%s\n' "$admin_pw" | docker compose exec -T web php scripts/create-admin.php demo_admin
unset admin_pw
```

Sign in as `demo_admin`, create a future match (all dates are UTC), and register a separate demo player using the invitation code. Once the match starts, an admin can enter the final score. The schema is loaded on first initialization of the database volume. `docker compose down` stops the stack without deleting the data volume.

## Structure

```text
public/        HTTP entry points and UI (the only document root)
src/           Connection, session security, validation and scoring
assets/        Tailwind input stylesheet
database/      Fresh schema, no production data
scripts/       CLI-only administrator provisioning
tests/         Pure PHP unit checks
.github/       CI workflow
```

## Tests

```bash
find public src scripts tests -name '*.php' -print0 | xargs -0 -n1 php -l
php tests/unit.php
```

The local checks cover syntax, scoring, input validation, date parsing and HTML escaping. The Docker/database stack and complete browser workflow must be tested separately on a machine with Docker. The CI workflow runs the local checks. A manual acceptance checklist is in `TESTING.md`.

## Security boundaries

This version uses prepared statements, CSRF tokens, fresh session IDs at login, session expiration, password-change invalidation, POST logout, database-backed IP rate limiting, role checks and a unique database constraint for predictions. It has no persistent login cookies, public test/reset endpoints, real user records, payments or external runtime scripts. Database secrets are supplied via the environment. The browser never needs direct database access.

Compose is a **local-only demo**: it binds the web port to loopback and intentionally allows HTTP cookies. For a live installation use HTTPS, remove `APP_LOCAL_HTTP=1`, configure a trusted reverse proxy and per-client rate limits, secure database privileges/backups, review PHP and dependency updates, and run integration/security tests. The CSP permits existing inline styles and UI event handlers. Tailwind is pinned at the top-level version, but dependency trees and container tags are not fully locked to digests. The fixed-window IP throttle is basic abuse protection, not comprehensive protection against distributed attacks.

No existing database should be imported into this edition: its schema and login model differ. Registration uses pseudonyms only, timestamps are UTC, and the scoring rules follow the original active leaderboard (5/3/2/1/0 points). Administrators may submit a final score once; corrections are not implemented. See `public/rules.html`.

## License

This snapshot does not grant an additional open-source license. Confirm ownership and any applicable third-party rights before publishing or licensing your own code. No employer endorsement or affiliation is implied.
