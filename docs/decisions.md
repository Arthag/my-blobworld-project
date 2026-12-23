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

Items marked "decided" are implemented unless stated; the others are proposals.

### 3.1 Milestone 3 decisions (decided)

- **Authentication:** Laravel session authentication with minimal React/TypeScript pages. Email
  verification and password reset are deferred. The player's starting setup is a configuration of
  the account (see 3.1.1):
  - Blob Boxes (initial: 3)
  - Open Field capacity (initial: 10)
- **Genes storage:** relational columns for fields that need querying (name, gender, parents,
  owner, birthday, location) and one JSONB `genes` column for appearance traits (structure in 3.1.3).
- **Blob location model:** the proposed `location_type` + `location_id` was **rejected** and replaced
  by the design in 3.1.1. Capacities of the locations:
  - Blob Box: 1 Blob. The player starts with 3 Blob Boxes; more can be added later.
  - Breeding Box: 2 parents and 1 offspring during breeding.
  - Nursery: 3 Blobs.
  - Open Field: up to 10 Blobs. The capacity can change later.
  A general unique constraint on `location_type` and `location_id` would prevent multiple Blobs from
  occupying the same Open Field.
- **Time source:** always use the server clock (UTC). Never trust client time.
- **Shared TypeScript types:** hand-written types in `resources/js/types/`, kept in sync through Laravel
  API Resources. Generating them (for example with spatie/laravel-data) can be reconsidered if drift
  becomes a problem.
- **i18n mechanism:** Laravel lang files, shared with React as an Inertia prop. The locale is stored
  on the user, with a session fallback for guests.
- **IDs:** auto-increment integers, as in the example type. Public Blob URLs may leak counts.
- **Additional decisions:**
  - Parents: nullable `mother_id` and `father_id` foreign keys, `NULL` for original Blobs without known parents.
  - Birthday: the breeding completion timestamp (`breeding_sessions.ends_at`) for offspring. Original
    Blobs get an explicit birthday when they are created.
  - Growth: the life stage is calculated from the birthday. No daily background process is needed.
  - Breeding: a separate `breeding_sessions` table with start time, end time and status.
  - Genes: the JSONB structure is documented with TypeScript types (3.1.3).

#### 3.1.1 Location model

| Facility | Holds Blobs? | Capacity | Modelled as |
|---|---|---|---|
| Blob Box | yes | 1 | `habitats` row, `capacity = 1` |
| Nursery | yes | 3 | `habitats` row, `capacity = 3` |
| Open Field | yes | 10 | `habitats` row, `capacity = 10` |
| Breeding Box | during a session | 2 parents + 1 offspring | `breeding_sessions` row: `mother_id`, `father_id`, `offspring_id` |

Why not `location_type` + `location_id`: PostgreSQL cannot put a foreign key on a column that points at
different tables. The database could then not guarantee that a location exists, belongs to the Blob's
owner or is not full; everything would depend on application code.

Chosen design:

- `habitats` has `user_id`, `type` (`blob_box | nursery | open_field`), `capacity` and `position`.
  Each player owns their habitat rows, so "3 Blob Boxes" is three rows and "Open Field capacity 10" is
  the `capacity` of the player's Open Field row. Both are easy to extend later (a new row, or a new
  capacity). Starting values come from `config/blobworld.php`.
  Confirmed by the project owner: this is how the "additional attributes" of the account are stored, as habitats and not as columns
  on `users`, so there is one source of truth.
- `blobs.habitat_id` is a real, nullable foreign key; `NULL` means "in no habitat" (released, or the
  offspring of a running session). `blobs.slot` is the position inside the habitat.
- `UNIQUE (habitat_id, slot)`: the database refuses a second Blob in a slot. For a Blob Box this is a
  full capacity guarantee; for the Nursery and Open Field it also gives the UI a stable position.
- `CHECK ((habitat_id IS NULL) = (slot IS NULL))` ties the two columns together.
- A composite foreign key `(user_id, habitat_id) -> habitats (user_id, id)` keeps a Blob inside its
  owner's habitats.
- A released Blob has `released_at` set and no habitat (`CHECK`). Blobs are never hard-deleted, so
  ancestry never breaks.
- **Not enforceable by the database:** `slot < capacity` (a `CHECK` cannot read another table). The
  Milestone 4 habitat service must lock the habitat row (`SELECT ... FOR UPDATE`), choose a free slot
  below `capacity` and refuse the move otherwise.
- **Breeding Box:** it is not a row in `habitats`. The session row itself has exactly the three
  places (mother, father, offspring), so its capacity of 3 is structural. Parents keep their habitat
  while the session runs, so nothing has to be restored afterwards ("parents return to their previous
  locations"); the UI shows them inside the Breeding Box. Whether a parent may be moved during a session
  is still *open* (game design section 19).
  Confirmed by the project owner: parents are **not** moved into a Breeding Box location.
- **Reminder for Milestone 8:** while a session is active, the Blob Box (or other habitat) of each
  parent must be shown as **locked** and display that its Blob is currently breeding. The lock is
  derived from the active session, not stored on the habitat. The rules for moving, releasing or
  re-using a locked parent stay with the open design questions.

#### 3.1.2 Breeding sessions

`breeding_sessions`: `user_id` (the breeder), `mother_id`, `father_id`, `offspring_id` (nullable),
`started_at`, `ends_at`, `collected_at` (nullable), `status`.

- Persisted statuses: `active`, `collected`, `cancelled`. "Ready to collect" is derived
  (`status = active` and `now >= ends_at`), so no scheduler is needed (see 3.3).
- `CHECK ends_at > started_at`, `CHECK mother_id <> father_id`, and `collected` needs `collected_at`.
- Deliberately **no** unique index that stops a Blob from being in two active sessions. Whether a
  community parent may be used in several sessions is open (game design section 14).
- Milestone 3 only creates the table and model. No breeding logic.

#### 3.1.3 JSONB structure of `blobs.genes`

The structure is the TypeScript type `BlobGenes` in `resources/js/types/blob.ts`; the PHP side is the
`App\ValueObjects\BlobGenes` value object, which validates it before it is stored.

```ts
interface BlobGenes {
    colorModel: 'unicolor' | 'gradient';
    colors: string[];        // normal colors, "#rrggbb"
    gloomColors: string[];   // colors shown with the lights off, "#rrggbb"
    meshModel: 'round';
    meshMaterialModel: 'smooth' | 'barky' | 'shiny';
    size: number;            // adult size multiplier, 0.5 - 2.0
}
```

Example: `{"colorModel":"unicolor","colors":["#4488ff"],"gloomColors":["#00ffff"],"meshModel":"round","meshMaterialModel":"smooth","size":1.4}`.
A database `CHECK` ensures the column is a JSON object. Adding a gene later means adding a key here, in the
PHP value object and in the TypeScript type.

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

## 7. Milestone 3 notes

- New players receive habitats but **no Blobs**; how many they start with is an open design question.
  Demo data exists only for local development (`DemoSeeder`, login `demo@blobworld.test` / `password`).
- The Nursery capacity of 3 is a decision of this file; `docs/game-design.md` still lists it as open
  and is unchanged. Update the game design when you want both documents to agree.
- Growth stage boundaries (1 and 3 days) are the proposed rules from the game design and are
  configurable. Milestone 3 only derives and displays the stage; visual size by stage is Milestone 6.
- `BlobGenes` enforces only "at least one color, each as #rrggbb" and the size range. The maximum
  number of colors per model stays open.
- The prototype page `/prototype/blobs` is intentionally not translated (development tool).
- Rate limits: login 6 per minute, registration 10 per minute, per IP.
