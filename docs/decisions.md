# Technical Decisions and Review Notes

This file records the result of the documentation review done at the start of Milestone 1,
the technical decisions made during implementation, and decisions that are still missing.
Gameplay questions stay open in `docs/game-design.md` section 19; they are **not** answered here.

## 1. Consistency review

The documents agree on the stack, the server-authoritative rule and the Docker services
(`app`, `database`, `vite`). The following gaps and tensions were found.

| # | Finding | Resolution |
|---|---|---|
| 1 | The landing page has a login (game design 15) and `users` exist, but no milestone builds accounts. Blob ownership needs it. | Added to the new Milestone 3. |
| 2 | Release removes a Blob from the collection, but descendants must keep their ancestry. Architecture says parents are "references to existing Blob IDs". | Blobs are never hard-deleted. A released Blob keeps its row and gets a `released_at` timestamp. |
| 3 | Architecture lists separate "Blob boxes", "Nursery entries" and "Open Field entries". A Blob can only be in one place at a time. | Proposed: one location per Blob (see 2.2). Not decided yet. |
| 4 | Fruit rewards on release and the 10-coin reward on breeding both need economy pieces, but Economy came after Breeding and Nursery in `PLAN.md`. | `PLAN.md` reordered: coins and inventory now precede Breeding. |
| 5 | Nursery and growth stages came after Breeding, but "adult" decides breeding eligibility. | Nursery and growth now precede Breeding. |
| 6 | Localization was the last milestone. Retrofitting translation keys is costly. | The i18n mechanism is set up in Milestone 3; Milestone 11 only completes the content. |
| 7 | `CLAUDE.md` asks for "normal and Gloom display modes". Game design only defines Gloom per Blob Box lighting. | Open question: is there also a UI-wide Gloom theme? Treated as per-habitat lighting until answered. |
| 8 | `BlobGenes.colors: string[]` with `colorModel: 'unicolor'` allows invalid states (e.g. 3 colors). | The backend validates color count per model. Max colors per model is already an open genetics question. |
| 9 | The example `Blob` type has no owner, location or release state. | Backend-only fields for now; the shared TypeScript type will gain only what the UI needs (Milestone 3). |

## 2. Decisions made in Milestone 1

- **Docker:** own `docker/php/Dockerfile` (PHP 8.4 CLI) plus `compose.yaml`, not Sail. Sail adds a
  runtime image and a wrapper script we do not need; the three services match `docs/architecture.md`.
- **Database:** PostgreSQL 17. A second database, `blobworld_testing`, is created on first start.
  Tests run on PostgreSQL, not SQLite, so JSONB behaves like production.
- **Sessions, cache, queue:** Laravel's `database` drivers. No Redis until something needs it.
- **Inertia:** v3 with the React adapter; root view `app`; middleware `HandleInertiaRequests`.
  SSR is disabled (`INERTIA_SSR_ENABLED=false`), because Three.js needs the browser.
- **Frontend:** React 19, TypeScript 6 in `strict` mode, Vite 8, Tailwind CSS 4 (no config file;
  configured in `resources/css/app.css`). The entry point is `resources/js/app.tsx`; pages live in
  `resources/js/pages/*.tsx` and are resolved with `import.meta.glob`.
- **Path alias:** `@/` maps to `resources/js/`.
- **Type safety:** `npm run typecheck` runs `tsc --noEmit`; `npm run build` runs it before Vite.
- **Vite in Docker:** the dev server listens on `0.0.0.0`, advertises `http://localhost:5173` and
  uses polling, because file events do not cross Windows bind mounts reliably.
- **`node_modules`:** lives in a named Docker volume, so the host has no `node_modules`.
  Editors need a local `npm install` for type information.
- **Folders:** `app/Services/Genetics` and `app/Services/Breeding` exist as empty placeholders.

## 3. Missing technical decisions

Each item has a proposal. None is implemented unless stated.

### 3.1 Needed before Milestone 3 (Blob data)

- **Authentication:** Proposal: Laravel's session auth with hand-written, minimal login and register
  pages (React/TypeScript), no starter kit. Open: email verification, password reset.
- **Genes storage:** Proposal: relational columns for fields that need querying (gender, parents,
  owner, birthday, location) and one JSONB `genes` column for appearance traits.
- **Blob location model:** Proposal: each Blob has a `location_type` (`blob_box`, `open_field`,
  `nursery`, `breeding_box`) and a `location_id`. Needs a unique constraint so a Blob Box holds one Blob.
- **Time source:** Proposal: always use the server clock (UTC). Never trust client time.
- **Shared TypeScript types:** Proposal: hand-written types in `resources/js/types/`, kept in sync
  through Laravel API Resources. Generating them (for example with spatie/laravel-data) can be
  reconsidered if drift becomes a problem.
- **i18n mechanism:** Proposal: Laravel lang files, shared with React as an Inertia prop. Locale is
  stored on the user, with a session fallback for guests.
- **IDs:** Proposal: auto-increment integers, as in the example type. Public Blob URLs may leak counts.

### 3.2 Needed before Milestone 5 (Genetics)

- **Randomness:** Proposal: inject a random source into the genetics service, so tests can seed it.
- **Color arithmetic:** blocked by the open design question (RGB vs HSL). The service should take
  the color function as a dependency until that is decided.
- **When offspring genes are rolled:** at session start (deterministic, stored) or at collection?
  Proposal: at session start.

### 3.3 Needed before Milestone 8 (Breeding)

- **Timers without a scheduler:** Proposal: store `completes_at`; evaluate lazily on request
  (`now() >= completes_at`). No queue worker is required for the timer.
- **Collecting twice:** collection must be idempotent and run in a database transaction with a row
  lock, so the 10-coin reward is credited exactly once.
- **Coin ledger:** Proposal: an append-only `coin_transactions` table; the balance is derived from
  it or cached and checked against it.

### 3.4 Three.js Rendering Strategy (decided)

- **Decision:** One shared Three.js WebGLRenderer per page.
- **Reason:** Blobworld may display 20–30 Blobs simultaneously.
  A shared renderer reduces WebGL context usage.
- **Implementation:** Use one canvas with viewports and scissor
  rectangles for individual Blob Boxes.
- **Customization:** Each Blob has independent geometry, materials,
  colors, size, eyes, and animation state.
- **Components:** Use a reusable TypeScript BlobViewer component
  coordinated by a central rendering system.
- **Performance:** Render only visible Blobs and handle scrolling
  and resizing.
- **Validation:** Implement in Milestone 2 and evaluate performance
  with 30 distinct Blobs in Milestone 4.

### 3.5 Later

- **Gloom lighting in Three.js:** emissive material vs. a separate light setup.
- **Deployment, CI, error tracking:** not decided; out of scope for the first milestones.
- **Anti-abuse for community offers:** rate limits, reporting. Depends on the open community questions.

## 4. Open gameplay questions

Unchanged. See `docs/game-design.md` section 19. Before implementing a mechanic that touches one of
them, write the assumption down in this file first (section 5).

## 5. Assumptions log

Prototype defaults from Milestone 2. They answer no open design question; they only let the
prototype render. Change them freely (all values are in `resources/js/components/blobs/constants.ts`).

- **Gloom look:** the body uses the Gloom color as base and emissive color (strength 0.75), the scene
  lights drop to near zero and the viewer background turns dark navy. No bloom. This is *not* the
  answer to "how strong should the Gloom glow appear".
- **Barky surface:** procedural bump map, no image assets.
- **Gradient color model:** not rendered; falls back to the first color.
- **Animations:** only idle (breathing, small bob, blinking). Which animations Blobs support stays open.
- **Growth stage:** `BlobViewer` accepts a `scale` multiplier but nothing uses it before Milestone 6.
- **Invalid colors:** anything that is not `#rgb` or `#rrggbb` renders as neutral gray instead of failing.

## 6. Rendering notes (Milestone 2)

- The shared canvas is fixed to the viewport and sits **behind** page content. Every ancestor of a
  `BlobViewer` must have a transparent background, otherwise it paints over the Blob. Each viewer
  draws its own background (cream with lights on, navy in Gloom).
- Three.js adds about 350 kB (gzip about 110 kB) to the main bundle, and Vite warns about chunk size.
  Code-splitting the Blob components is a possible later optimisation; nothing is done yet.
- Frontend tests: there is no JavaScript test runner yet. Rendering was verified manually and with a
  headless browser. A runner (Vitest) should be added with the first pure frontend logic worth testing.
- The prototype route `/prototype/blobs` exists only in the `local` and `testing` environments.
