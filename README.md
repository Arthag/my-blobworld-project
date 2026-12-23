# Blobworld

A browser-based creature breeding and collection game. Players collect, raise and breed
3D Blob creatures to discover new genetic combinations.

**Stack:** Laravel 13 (PHP 8.4), PostgreSQL 17, React 19, TypeScript, Inertia.js 3, Three.js,
Tailwind CSS 4, Vite, Docker Compose.

Game rules and genetics are calculated in Laravel. React and Three.js only display the result.

## Documentation

- [CLAUDE.md](CLAUDE.md): rules for working on this repository
- [PLAN.md](PLAN.md): milestones and their status
- [docs/game-design.md](docs/game-design.md): game mechanics and open design questions
- [docs/architecture.md](docs/architecture.md): technical architecture
- [docs/decisions.md](docs/decisions.md): review notes, technical decisions, missing decisions

## Requirements

Docker with Compose. Nothing else: PHP, Composer and Node run in containers.

## Start locally

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install      # first time only
docker compose exec app php artisan key:generate   # first time only
docker compose exec app php artisan migrate --seed   # --seed adds demo data (local only)
```

Then open <http://localhost:8000>. With the demo data you can log in as `demo@blobworld.test` / `password`,
or create your own account (new accounts get empty habitats and no Blobs).

The `vite` container runs `npm install` on every start, then the dev server with hot reload
(<http://localhost:5173>). The first start takes a minute before the page styles appear.
The database is ready when `docker compose ps` shows `database` as healthy.

| Service | URL / port | Purpose |
|---|---|---|
| `app` | http://localhost:8000 | Laravel (`php artisan serve`) |
| `vite` | http://localhost:5173 | Vite dev server with hot module replacement |
| `database` | localhost:5432 (`blobworld` / `blobworld` / `secret`) | PostgreSQL |

Ports can be changed with `APP_PORT`, `VITE_PORT` and `DB_FORWARD_PORT` in the shell environment.
`VITE_PORT` also needs a matching change in `vite.config.ts`.

## Common commands

```bash
docker compose exec app php artisan test        # PHPUnit (uses database blobworld_testing)
docker compose exec app php artisan migrate     # run migrations
docker compose exec app php artisan migrate:fresh --seed   # reset the database with demo data
docker compose exec app php vendor/bin/pint     # PHP code style
docker compose exec vite npm run typecheck      # TypeScript check
docker compose exec vite npm run build          # typecheck + production build
docker compose down                             # stop; add -v to also delete the database
```

The `blobworld_testing` database is created only when the database volume is first created.
If your volume is older, run `docker compose down -v` once, or create it by hand.

`node_modules` lives in a Docker volume. For editor type information on the host, run
`npm install` locally as well (Node 22 or newer).

## Project layout

```text
app/Http/Middleware/HandleInertiaRequests.php   Inertia setup
app/Models, app/Enums, app/ValueObjects          Blob, Habitat, BreedingSession, BlobGenes
app/Http/Resources/                             the shapes React receives (mirrored in resources/js/types/)
app/Services/{Players,Habitats,Genetics,Breeding}/  game rules (Breeding stays empty until Milestone 8)
lang/{en,de}/app.php                            UI translations shared with React
config/blobworld.php                            balancing values and placeholders for open decisions
docker/                                         PHP Dockerfile, PostgreSQL init script
resources/js/app.tsx                            Inertia entry point
resources/js/pages/                             one .tsx file per Inertia page (Auth/, Blobs/, Habitats/, Prototype/)
resources/js/components/blobs/                  shared Three.js renderer, BlobViewer, Blob model
resources/js/components/habitats/               light switch and "move to" control
resources/js/prototype/                         hard-coded sample Blobs (Milestone 2 only)
resources/js/types/                             shared TypeScript types
compose.yaml
```

## Status

Milestones 1 to 9 are complete: foundation, 3D prototype, accounts and Blob data, habitats, genetics, nursery and growth, coins and inventory, breeding, and shop and achievements.
Breeding uses the genetics service: offspring genes are generated once when a session starts.
Milestone 10 (community) is next.

Try the game pages at <http://localhost:8000/breeding> (Breeding Box and Nursery), <http://localhost:8000/boxes> and <http://localhost:8000/field> (log in first).
The rendering prototype with performance numbers is at <http://localhost:8000/prototype/blobs> (local only).
See [PLAN.md](PLAN.md).
