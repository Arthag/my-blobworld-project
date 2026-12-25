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

### 3.2 Genetics (randomness and color arithmetic decided in Milestone 5, see 3.7)

- **Randomness:** decided: an injected `RandomSource` (3.7).
- **Color arithmetic:** decided: HEX storage, HSL mutation (3.7).
- **When offspring genes are rolled:** decided in section 12: once at session start, stored with the session.

### 3.3 Needed before Milestone 8 (Breeding)

- **Timers without a scheduler:** Proposal: store `completes_at`; evaluate lazily on request
  (`now() >= completes_at`). No queue worker is required for the timer.
- **Collecting twice:** collection must be idempotent and run in a database transaction with a row
  lock, so the 10-coin reward is credited exactly once.
- **Coin ledger:** decided in Milestone 7 (3.8). Proposal was: an append-only `coin_transactions` table; the balance is derived from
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
- **Validation:** Implemented in Milestone 2; performance evaluated in Milestone 4, see 3.6. Original plan: evaluate performance
  with 30 distinct Blobs in Milestone 4.

### 3.5 Later

- **Gloom lighting in Three.js:** emissive material vs. a separate light setup.
- **Deployment, CI, error tracking:** not decided; out of scope for the first milestones.
- **Anti-abuse for community offers:** rate limits, reporting. Depends on the open community questions.

### 3.6 Milestone 4 decisions (decided)

**Moving Blobs.** All moves go through `App\Services\Habitats\HabitatService`.

- It runs in a transaction, locks the Blob row and then the target habitat row (always in that order,
  so two moves cannot deadlock), checks the rules and picks the **lowest free slot below `capacity`**.
  The database remains the backstop (`UNIQUE (habitat_id, slot)`, same-owner foreign key).
- A Blob can be moved when it is the player's, not released, **not part of an active breeding session**
  (game design section 4) and, if it is in the Nursery, an **adult** (game design section 7).
- Targets are Blob Boxes and the Open Field. Players **cannot move Blobs into the Nursery**; newborns
  arrive there from breeding (Milestone 8).
- An occupied Blob Box is unavailable: there is no swapping. A full habitat refuses the move.
- Moving a Blob to the habitat it is already in changes nothing.
- The endpoint is `POST /blobs/{blob}/move` with `habitat_id`. Another player's Blob or habitat is a 404.
  A rule violation is a validation error on `habitat_id`, translated into the player's language
  (`lang/*/habitats.php`).
- `BlobResource` carries `isBreeding` and `lockReason`, so the browser only displays what Laravel decided.
  The "is breeding" state is loaded in the same query as the Blobs (`Blob::withBreedingState()`).
- Not covered by an automated test: two truly simultaneous requests for the last free slot. The row lock
  and the unique index are what prevent it.

**Lighting.** The lights of a Blob Box are a display setting kept in the browser, per box and for "all
lights". They are not stored: the game design does not say that they persist, and every page load
starts with the lights on. If they should persist, add a `lights_on` column to `habitats`.

**Open Field.** Shown as a grid with one tile per slot, so free spots are visible and a Blob keeps its
position. The final visual style of the habitats (a roaming 3D field, for instance) is still an open
design question and is not decided here.

**Pages.** `/boxes` (Blob Boxes) and `/field` (Open Field). `/blobs` stays the overview of all Blobs.

**Rendering performance (validation of 3.4).** The shared renderer was measured with 8, 30 and 60 distinct
Blobs on `/prototype/blobs` (readout under "Gallery"). Headless Chromium with *software* WebGL on a
1280x900 window:

| Blobs registered | Drawn per frame | JS time per frame | Draw calls | Triangles |
|---:|---:|---:|---:|---:|
| 8 | 9 | about 1.7 ms | 54 | 36,000 |
| 30 | 11 | about 1.8 ms | 66 | 44,000 |
| 60 (scrolled) | 20 | about 2.8 ms | 100 | 80,000 |

The frame rate in that environment (14 to 25 fps) is the software rasterizer and says nothing about
real hardware. What the numbers show is that the cost depends on how many Blobs are **visible**, not on
how many exist, and that the JavaScript side stays far below a 16 ms frame. Still to do: measure on a
real GPU and a real phone before the game is released.

What makes it cheap:

- Views outside the viewport (plus 80 px) are skipped by an `IntersectionObserver` and cost nothing per frame.
- The render loop stops when no view is registered.
- Geometries, the eye and pupil materials and the shadow texture are shared by all Blobs.
- Eye spheres use few segments (about 6,000 to 4,000 triangles per Blob).
- The canvas is sized to exactly `innerWidth x innerHeight` pixels, so mobile address bars cannot misalign it.
- A lost WebGL context is not fatal: the loop pauses and resumes when the browser restores it.
- Each Blob has its own breathing speed, blink interval and pupil movement, derived from its id.

Known limitation: the canvas can only draw rectangles. `BlobViewer` masks rounded corners with an
overlay in the page color (`amber-50`); a viewer therefore must not use `overflow-hidden` and must sit
on the page background. A panel with a different background color would show the wrong corner color.

### 3.7 Milestone 5 decisions: genetics (decided)

#### Color storage and mutation

- Colors (`colors`, `gloomColors`) stay HEX strings, `#rrggbb`, in the existing JSONB `genes` column.
  The JSONB structure did not change.
- Mutations are calculated in HSL: HEX is converted to HSL, mutated, and converted back to HEX.
  HSL values are not rounded, so HEX -> HSL -> HEX returns the original color exactly (tested for 5,832
  colors plus all grays). Rounding happens only when writing the final HEX.
- **Chance:** every inherited color mutates independently with a probability of **10%**. Normal and Gloom
  colors roll separately, and each color of a multi-color Blob rolls on its own.
- **Shifts** (each drawn independently and uniformly, only when a mutation happens):

| Component | Shift | After the shift |
|---|---|---|
| Hue | -36° to +36° | wrapped into [0, 360) |
| Saturation | -10 to +10 percentage points | clamped to [0, 100] |
| Lightness | -10 to +10 percentage points | clamped to [0, 100] |

- A color that does not mutate is passed on as the very same string (even its letter case).
- Gray colors have hue 0 by convention, so a gray that gains saturation turns reddish. Accepted for V1.
- The chance and all ranges live in one place, `config/blobworld.php` -> `genetics`, and reach the code as
  the immutable `GeneticsSettings` object.

#### Inheritance rules

| Trait | Rule |
|---|---|
| `colorModel`, `colors`, `gloomColors` | One parent is picked at random (50/50). Model and both color lists come from that parent; every color then rolls its own mutation. |
| `meshModel` | Picked at random from either parent. Only `round` exists in V1. |
| `meshMaterialModel` | Picked at random from either parent, independently of the color parent. |
| `gender` | Male or female, 50/50, independent of the parents. |
| `size` | Average of both parents x (1 + variation), variation uniform in [-10%, +10%), clamped to 0.5 - 2.0, rounded to 3 decimals. |
| `mother_id`, `father_id` | The IDs of the two parents, passed in by the caller. |
| `birthday` | Passed in by the caller. Milestone 8 will pass the breeding completion time. |
| `name` | None. See "Default name" below. |

Example from the game design: mother 1.2, father 1.6, variation +5% -> 1.47.

#### Default name (the one schema change)

`blobs.name` became **nullable** (migration `make_blob_name_nullable`). A newborn has no name of its own;
`Blob::displayName()` returns the default for its gender in the viewer's language
(`lang/{en,de}/blobs.php`): "Newborn female" / "Newborn male" and "Neugeborenes Weibchen" / "Neugeborenes
Männchen". `BlobResource` sends that resolved text as `name`, so the TypeScript `Blob.name` is still a plain
`string`. Storing the English text instead would have made a German display of the default impossible
without guessing. It also leaves room for the open "can players rename Blobs?" question.

#### The genetics service (`app/Services/Genetics/`)

Pure: no HTTP, no database writes, no clock, no React or Three.js. Everything random goes through the
injected `RandomSource`; everything tunable through `GeneticsSettings`.

| Class | Role |
|---|---|
| `RandomSource` / `SystemRandomSource` | `float(): float` in [0, 1). Production uses `random_int`. Tests script the numbers. |
| `Dice` | `chance`, `between`, `pick`; each consumes exactly one draw. |
| `GeneticsSettings` | Immutable tunables; `fromConfig()` reads `config/blobworld.php`. |
| `Hsl`, `ColorConverter` | Value object (wraps hue, clamps S and L) and HEX <-> HSL conversion. Reusable for Version 2 fruit effects. |
| `ColorMutator` | `mutate(string $hex): string` for one color. |
| `GeneInheritance` | `inherit(BlobGenes $mother, BlobGenes $father): BlobGenes`. |
| `OffspringGenerator` | The entry point, see below. |
| `OffspringData` | Result object with `toAttributes()` for `Blob::create()`. Name is `null`. |

```php
$data = app(OffspringGenerator::class)->generate(
    BlobGenes $mother,        // genes of the female parent
    BlobGenes $father,        // genes of the male parent
    int $motherId,
    int $fatherId,
    CarbonInterface $birthday // breeding completion time, supplied by Milestone 8
);                            // -> OffspringData (gender, genes, motherId, fatherId, birthday)

Blob::create([...$data->toAttributes(), 'user_id' => $breeder->id, 'habitat_id' => ..., 'slot' => ...]);
```

The generator trusts its caller: it does not check that the "mother" is female or that parents are
adults. That belongs to the breeding rules (Milestone 8).

**Order of random draws** (one `float()` each; documented in the class comments, relied on by the tests):
1. color source (below 0.5 mother, otherwise father)
2. for each normal color: mutation chance (below 0.1 mutates), then, only on success: hue, saturation, lightness
3. the same for each Gloom color
4. mesh model source
5. material source
6. size variation
7. gender (below 0.5 male, otherwise female)

Changing this order changes which child a given random sequence produces. It does not matter for play,
but it is why the tests script the sequence.

#### Other decisions

- **Gradients:** because the colors travel with the color model, a future gradient child gets all colors
  of one parent and every color mutates on its own. How gradients *should* inherit stays an open
  question (game design section 19).
- **Parents are not validated** for gender or age in the genetics layer (see above).
- **When genes are rolled** (at session start or at collection) is still open and belongs to Milestone 8.
  The service works either way: it only needs the two parents and a birthday.
- No new database tables or columns except the nullable name. Parentage already lives in `mother_id` and
  `father_id`.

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
- **Growth stage:** `BlobViewer` multiplies its `scale` prop with `blob.growthMultiplier` (Milestone 6).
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

## 8. Milestone 4 notes

- Nobody can move a Blob that is breeding. This follows game design section 4; the open question about
  moving a parent *during* a session is therefore answered "not possible" for the player's own Blobs.
  Community parents (Milestone 10) are still open.
- The "Allow moving adult Blobs" item of Milestone 6 is partly done: the rule exists in `HabitatService`
  and is tested. Milestone 6 only needs a Nursery page that offers the move.
- Habitat names are not stored. "Blob Box 2" is built from the type and `position` with the translation
  files.
- `/prototype/blobs` now shows render statistics and offers 8, 30 or 60 Blobs.

## 9. Milestone 5 notes

- Open questions of `docs/game-design.md` section 19 that Milestone 5 answered: color representation (HEX
  stored, HSL mutated), independent mutation of normal and Gloom colors (yes), uniform size variation (yes).
  Still open: gradient inheritance, maximum colors per model, mutations of mesh and material.
- The default names now follow the casing "Newborn female" / "Newborn male" (the game design used a capital F/M).
- Tests never use real randomness for assertions. `tests/Support/SequenceRandomSource` scripts every draw;
  one test runs the real generator 100 times and only asserts ranges that must hold for every outcome.
- `docs/game-design.md` was converted to LF line endings; the repository already stored it that way.

## 10. Milestone 6 decisions: Nursery and growth (decided)

- **Visual size is derived, never stored:** `visualSize = genes.size × stage multiplier`
  (baby 0.5, juvenile 0.75, adult 1.0; `config/blobworld.php` `growth.multipliers`). `genes.size` stays the
  inherited adult size. `Blob::visualSize()` and `GrowthStage::sizeMultiplier()` are the only places that
  calculate it.
- **Server time is the source of truth.** `BlobResource` sends `growthStage`, `growthMultiplier`,
  `visualSize`, `ageSeconds`, `adultAt` and `nextStageAt` (all from the server clock at response time, UTC).
  Nothing is written when a Blob grows up: the stage is recalculated on every request.
- **Rendering:** `BlobViewer` multiplies its `scale` by `blob.growthMultiplier`, so every page (Nursery,
  Boxes, Field, My Blobs) shows the growth size and the shared renderer is unchanged. The renderer applies
  the factor to the radius, which keeps the Blob standing on the ground and keeps eyes and animation
  proportional.
- **Live updates:** the Nursery page schedules one `router.reload` for the earliest `nextStageAt` (at least
  30 s ahead, with a 1 s margin). The browser never decides the stage; it only asks Laravel again. The
  remaining-time label uses the browser clock against `adultAt`, so a wrong device clock can make the label
  differ from the server's view, but never the allowed actions.
- **Moving out of the Nursery** needed no new endpoint: `POST /blobs/{blob}/move` and
  `HabitatService` already refuse babies and juveniles (`nursery_not_adult`), full habitats
  (`habitat_full`) and the Nursery as a target. Milestone 6 added the page and tests.
- **Nursery tiles:** one tile per slot (capacity 3), like the Open Field, plus an empty-state message
  when no Blob is in the Nursery.
- **Breeding eligibility** (one male and one female, both adults, no self-breeding, one active session per
  Blob) is documented in `docs/game-design.md` section 7 for Milestone 8. It is not implemented yet.
- **Related Blobs:** decided later in section 12 (siblings and parent-offspring pairs may breed in V1). Still open: other visual
  changes by growth stage, and
  whether adult age should ever count from something other than the birthday.

## 11. Milestone 7 decisions: coins, inventory, fruits and releasing (decided)

### 3.8 Details

- **Coin ledger.** `coin_transactions(id, user_id, amount, balance_after, reason, created_at)`: whole numbers, `amount <> 0`
  (positive credit, negative debit), `balance_after >= 0`, no `updated_at`. A PostgreSQL trigger rejects any UPDATE or DELETE,
  and the model also throws, so history cannot be rewritten. `reason` is text backed by the `CoinReason` enum
  (`breeding_reward`, `achievement_reward`, `box_purchase`); add cases when later milestones need them.
- **Cached balance.** `users.coins` (CHECK `>= 0`) holds the balance so the navigation needs no sum. `CoinService` is the only
  writer: in one transaction it locks the user row, checks the new balance, updates `users.coins` and inserts the ledger row.
  An overdraw throws `InsufficientCoinsException` and writes nothing. The ledger sum equals the balance (tested).
- **Idempotency is the caller's job.** `CoinService` does not know which event it pays for. Milestone 8 must credit the
  breeding reward inside the collection transaction that marks the session collected (3.3).
- **Item definitions vs. ownership.** `items(key, category, sort_order)` are definitions; names and descriptions are translations
  in `lang/{locale}/items.php` keyed by `items.key`, so the server sends translated text. `inventory_items(user_id, item_id,
  quantity)` has a unique pair and CHECK `quantity >= 0`. A new category is a new `ItemCategory` case plus rows.
- **Inventory operations are atomic single statements** (`INSERT ... ON CONFLICT DO UPDATE` and `UPDATE ... WHERE quantity >= ?`),
  so concurrent requests cannot lose updates or go negative. Only `InventoryService` writes.
- **Initial fruit catalog** (the game design only proposed Blue Moon, Rainbow, Black and Bright as Version 2 effects):
  `fruit_blue_moon`, `fruit_rainbow`, `fruit_black`, `fruit_bright`, shown as "Blue Moon Fruit", "Rainbow Fruit", "Black Fruit",
  "Bright Fruit" (German: Blaumondfrucht, Regenbogenfrucht, Schwarze Frucht, Helle Frucht). Rows are created by the migration and
  mirrored by `FruitType`; a test keeps them in sync. Fruits do nothing in Version 1 and no genetics code reads them.
- **Reward selection:** uniform, one `Dice::pick` over `FruitType::cases()` using the injected `RandomSource` (tests script it).
  Draw order: 0 to 0.25 Blue Moon, then Rainbow, Black, Bright.
- **Releasing** is `BlobReleaseService::release()`: one transaction, row lock on the Blob, eligibility (owner, not released, not
  breeding, adult), then clear `habitat_id`/`slot`, set `released_at` (server time), add the fruit. If the reward fails, the release
  rolls back (tested). Repeated requests are refused as "already released", so nothing is paid twice. The controller looks the Blob
  up among the player's own Blobs including released ones, so another player's Blob is a 404 and a repeat gets a clear message.
- **Browser feedback.** `BlobResource` sends `releaseBlockReason` so React hides the button for ineligible Blobs. The shared Inertia
  props now include `auth.user.coins` and a one-time `flash.released` (blob and fruit names, already translated).
- **Release button** is shown on the Nursery, Blob Boxes and Open Field tiles, with an inline confirmation.
- **Still open:** whether fruit prices exist and where else fruits come from; fruit effects (Version 2); whether released
  Blobs can ever be shown in a family tree view; whether a release can be undone (currently no); the exact meaning of "10%" fruit strength.

## 12. Pre-Milestone 8 decisions (decided)

Recorded before the breeding work starts. They answer open questions from earlier sections.

1. **Fruits.** The four fruits stay (3.8). Each has a 25% chance on release. Buying fruits or getting them in other ways
   is open for later milestones. Fruit effects during breeding stay out of scope until Version 2.
2. **Breeding reward.** 10 coins when the player collects the offspring, credited with `CoinService::credit(..., CoinReason::BreedingReward)`
   **inside the collection transaction**. A repeated collection request creates no second offspring and pays no second reward
   (see the Milestone 8 plan below).
3. **Releases are permanent.** Released Blob rows and parent links stay for ancestry. No page for released Blobs in V1.
4. **Breeding eligibility.** One male and one female, both adults (at least 3 days), no self-breeding, one active session per
   Blob, released Blobs cannot breed. **Siblings and parent-offspring pairs are allowed in V1**; ancestry restrictions may come
   later. This closes the "related Blobs" question.
5. **Offspring genes are generated once, at session start**, persisted with the session, and never regenerated (refresh, timer end
   and collection only read them). The birthday is the scheduled completion time (`ends_at`). The generated appearance is hidden
   from the player until the timer has finished. This closes 3.2 "when offspring genes are rolled".
6. **Gradients.** V1 is unicolor only. Gradient inheritance stays open for Version 2; the existing `colors` array is reused.
7. **Postponed** (separate tasks, no decision needed): real-GPU and phone performance measurements, mobile navigation improvements.
   The shared Three.js renderer stays.

### Still open after this section

- Community breeding (availability of a community parent, offers, prices, rewards, concurrency).
- Cooldowns between breeding sessions.
- Cancelling a running session (the `cancelled` status exists, the rule does not).
- Nursery full at collection (proposal: refuse the collection with a message; the session stays collectable).
- Fruit prices and other sources of fruits; fruit effects and their strength (Version 2).
- Gradient inheritance and the maximum number of colors per model; mutations of mesh and material.
- Renaming Blobs; extra visual changes by growth stage; achievements and their rewards.

### Review of the existing code for Milestone 8

| Component | Ready? | What Milestone 8 needs |
|---|---|---|
| `BreedingSession` model and table | Mostly | Add storage for the generated offspring (see below); add partial unique indexes for "one active session per Blob"; `isReady()` already derives readiness from `ends_at`. |
| Genetics service | Yes | `OffspringGenerator::generate(motherGenes, fatherGenes, motherId, fatherId, ends_at)` is the call; nothing to change. |
| `HabitatService` | Mostly | Parents already stay in their habitats and `lockReason()` already blocks moving Blobs in an active session. Needs a method that places the newborn in the Nursery (today `move()` refuses the Nursery as a target on purpose). |
| `CoinService` | Yes | Credit 10 coins in the collection transaction. |
| Nursery and growth | Yes | A newborn with `birthday = ends_at` is a baby (or older, if collected late). |
| `BlobResource` and TS types | Mostly | `isBreeding` and `lockReason: breeding` exist. Add a `BreedingSessionResource` and TS type that never contain the stored genes. |
| `BlobReleaseService` | Yes | Already refuses Blobs in an active session. |

### Proposed implementation of Milestone 8 (not started)

- **Migration:** add to `breeding_sessions` the columns `offspring_gender` (checked like `blobs.gender`) and `offspring_genes` (jsonb object)
  for the data generated at start; the birthday is `ends_at`, so no column. Add two partial unique indexes
  (`mother_id` and `father_id` where `status = 'active'`) as the database backstop for "one active session per Blob". The comment in the
  Milestone 3 migration that kept this open referred to community parents, which are out of scope; the comment is updated.
- **`BreedingService::start(User, Blob mother, Blob father)`:** one transaction; lock both Blob rows in id order; check eligibility
  (owner, adult, one male and one female, not the same Blob, not released, no active session); generate offspring with the injected
  `RandomSource` and `OffspringGenerator`; insert the session with `started_at = now()`, `ends_at = now() + duration` and the stored
  offspring data. Duration (10 minutes) and reward (10 coins) go into `config/blobworld.php` (`breeding`).
- **`BreedingService::collect(User, BreedingSession)`:** one transaction; lock the session row; refuse if not the player's, not ready
  (`now() < ends_at`) or not `active`; place a new Blob built from the stored data in the first free Nursery slot (refuse with a message
  when the Nursery is full, nothing is changed); set `offspring_id`, `status = collected`, `collected_at`; credit 10 coins. A second
  request finds `status = collected` and is refused, so no second Blob or reward can exist (`offspring_id` is also unique).
- **Hiding:** `BreedingSessionResource` sends parents, `startedAt`, `endsAt`, status and readiness, and sends the offspring only
  after collection (as a normal Blob). The stored genes are never in any response. The server clock decides readiness.
- **Pages:** a Breeding Box page with parent selection (only eligible Blobs offered, reasons shown for others), the countdown and the
  curtain animation (curtain open/closed derived from `endsAt` and the server time, with a reload at `endsAt` like the Nursery);
  parents in their habitats show "currently breeding".
- **Tests:** eligibility rules, one session per Blob, stored genes unchanged across refresh, timer end and collection, birthday equals
  `ends_at`, hidden appearance, early collection refused, idempotent collection (one Blob, one reward), full Nursery, rollback when the
  reward fails, localized messages. Time and randomness are controlled.

## 13. Final Milestone 8 decisions (decided)

These confirm the proposals of section 12.

- **Full Nursery at collection:** collection is rejected with a clear message. The session stays `active` and ready, the stored
  offspring genes are unchanged, no coins are paid, and the parents stay unavailable for another session. The player can collect
  once a Nursery slot is free.
- **Late collection:** the offspring's birthday is always the session's `ends_at`, and its growth stage is calculated from that
  timestamp. A late-collected offspring can already be a juvenile or an adult; an adult can leave the Nursery immediately.
- **No cancelling in V1.** The `cancelled` status stays in the schema but nothing sets it.
- **No extra cooldowns in V1** beyond "one active session per Blob" and the 10-minute duration.
- **Community breeding** is Milestone 10. **Achievements** are Milestone 9. Fruit prices and other ways to get fruits stay open;
  fruit effects and gradients stay reserved for Version 2. Renaming Blobs may become a separate feature.
- **One transaction.** Collecting creates the offspring Blob in the Nursery, marks the session collected (which frees the parents
  for new sessions and for moving and releasing) and credits 10 coins. If any step fails, nothing is kept.

## 14. Milestone 8 implementation notes

- **Schema (migration `2026_12_26_100000`):** `breeding_sessions.offspring_gender` and `offspring_genes` (both required, checked), plus
  partial unique indexes on `mother_id`, `father_id` and `user_id` for rows with `status = 'active'`. The model hides both columns from
  serialization.
- **Assumption (not in the game design text): one session per player at a time.** The game design gives a player one Breeding Box,
  and the Box holds one pair until the offspring is collected (also after the timer ended). A second start gets the message "The
  Breeding Box is busy". The `breeding_sessions_one_active_per_player` index backs this. If more Breeding Boxes are ever sold
  (Milestone 9 decides what is for sale), this rule and index change.
- **Gender roles:** the mother must be the female and the father the male; the request carries `mother_id` and `father_id`.
- **Services:** `Services\Breeding\BreedingService` (`start`, `collect`, `blockReason`, `activeSession`) reuses `OffspringGenerator`
  (with the injected `RandomSource`), `HabitatService::reserveNurserySlot()` (new; locks the player's Nursery rows and returns the first
  free slot) and `CoinService::credit()`. Settings are in `config/blobworld.php` (`breeding.duration_minutes`, `breeding.reward_coins`).
- **Collection transaction:** lock the session row, check owner, status and readiness, reserve a Nursery slot, create the Blob
  (`name` null, `birthday = ends_at`, stored genes and gender, parents), mark the session collected (which releases the parents) and
  credit the coins. A full Nursery throws before anything is written. Any later failure rolls everything back (tested).
- **Visibility:** `BreedingSessionResource` sends `offspring` only when `ready`. While the timer runs, no response contains the genes
  (tested). Once ready, the player sees the offspring behind the opening curtain before collecting.
- **Browser:** the countdown starts from the server's `secondsRemaining` and asks Laravel again when it reaches zero. Collecting
  redirects to the Nursery with a one-time message (`flash.collected`).
- **Parents are "returned" implicitly:** they never leave their habitats; the session just stops locking them.

## 15. Post-Milestone 8 adjustments (decided)

- **Breeding location rule.** Only Blobs placed in a Blob Box can be parents. Open Field Blobs, Nursery Blobs (even adults) and Blobs
  without a habitat cannot. `BreedingService::blockReason()` checks the habitat type (new reason `not_in_box`, message "Only Blobs in a
  Blob Box can breed."), and `start()` therefore enforces it on the server for every request. This refines the eligibility rules of
  section 12; all other rules still apply. The released-Blob rule is unchanged.
- **Parent selection** shows only eligible Blobs (adult, in a Blob Box, not breeding), chosen on the server. Without an eligible
  mother and father it shows a message that adult Blobs must be placed in Blob Boxes first. Players move adults there with the
  existing move control.
- **One page for Breeding and Nursery.** `/breeding` renders the Breeding Box above the Nursery (`Breeding/Index` with the
  `NurserySection` component; props `session`, `blobs`, `nurseryBlobs`, `habitats`). `/nursery` is a permanent redirect. The standalone
  Nursery page and its controller method were removed. The shared renderer and all move and release controls are reused.
- **Collecting** now redirects to `/breeding`, where the new Nursery Blob and the coin message appear.
- **Navigation:** one "Breeding" link (German "Zucht") replaces "Nursery" and "Breeding Box". The current page's link is highlighted and
  has `aria-current="page"`; it also stays active on sub-paths.
- **Consequence to keep in mind:** a newborn's parents are in Blob Boxes, which hold one Blob each. A player with three Blob Boxes can
  therefore keep at most three potential parents ready at once; more Blob Boxes arrive with Milestone 9.

## 16. Milestone 9 decisions: shop and achievements (decided)

### Shop

- **Product and limits.** One product in V1, `blob_box`. Players start with 3 boxes (`starter.blob_boxes`) and can buy up to
  `shop.blob_box.max_purchases` = 3 more (maximum 6). `shop.blob_box.prices` = `[50, 100, 200]`: the price of the next box is
  `prices[boxes already bought]`. If the limit is raised above the length of the list, the last price repeats. All of this is in
  `config/blobworld.php`.
- **No counter.** "Boxes bought" is derived: the number of the player's Blob Box habitats minus the starter boxes. Nothing can drift.
- **Structure.** `ShopProduct` interface (`key`, `offer`, `coinReason`, `fulfil`), `BlobBoxProduct`, `ShopOffer` and `ShopService`, which
  registers products in `products()`. A new product (for example fruits, once their price is decided) is a new class, a registration and
  translations in `lang/{locale}/shop.php`; the page and the endpoint (`GET /shop`, `POST /shop/{product}/purchase`) do not change.
  **Fruits are not for sale.**
- **Transaction and concurrency.** `ShopService::purchase()` runs in one transaction that first locks the player's `users` row. That is
  the same lock `CoinService` takes, so purchases and coin changes of one player are serialized. Inside the lock it re-reads the offer,
  debits the price with `CoinService` (reason `box_purchase`, which is already in the ledger enum) and creates the box with
  `HabitatService::addBlobBox()` (next free `position`, configured capacity). If any step fails everything rolls back (tested). The unique
  `(user, type, position)` index is the database backstop against two boxes with one position.
- **Repeated requests.** The browser sends `purchased`, the number of boxes it saw as bought. If it is not the current number, the purchase
  is refused with "The shop changed since you opened this page": a double click or a retry therefore cannot buy the next, more expensive
  box by accident. Beyond the limit the purchase is refused too.
- **Test limit.** PHPUnit runs single-process, so real simultaneous requests are not exercised. The tests cover the same situation
  as two requests handled one after the other with the same view, and rely on the row lock for true concurrency.
- **Insufficient coins** is a clear message ("You do not have enough coins"), and the page also shows how many coins are missing.

### Achievements

- **Catalog.** `App\Services\Achievements\Achievement` is an enum: the case value is the stable identifier (`huge_blob`, `small_blob`,
  `first_breed`, `masterbreeder`), with the placeholder icon (emoji) and the progress target. Names and descriptions are in
  `lang/{locale}/achievements.php`. The Masterbreeder target (100) is `achievements.masterbreeder_offspring` in the config.
  Adding an achievement means a new case, its translations and a line in `AchievementService::conditionMet()`.
- **Storage.** `user_achievements(user_id, achievement, unlocked_at)` with a unique `(user_id, achievement)`. Locked achievements have no
  row. Unlocking uses `INSERT ... ON CONFLICT DO NOTHING`, so it happens at most once even if two evaluations overlap.
- **Derived, not counted.** Progress is computed from existing records instead of a stored counter: the number of the player's
  `breeding_sessions` with status `collected` (and an `offspring_id`). That is why repeated collection requests cannot increase progress
  (the second request is refused), why offspring collected in earlier milestones count (no migration or backfill is needed; they are
  picked up the next time the achievements are evaluated, on the next collection or when the Achievements page is opened), why releasing
  an offspring changes nothing, and why starter Blobs, running, uncollected and cancelled sessions never count.
- **Size rule.** Huge Blob: some collected offspring has `genes.size >= 2.0` (the configured maximum). Small Blob: `genes.size <= 0.5`
  (the minimum). The inherited adult size is stored rounded to 3 decimals after clamping to [0.5, 2.0], so reaching a limit means
  exactly the limit; 1.999 and 0.501 do not count. The growth stage is irrelevant. The comparison runs in PostgreSQL on
  `(genes->>'size')::numeric`.
- **When it runs.** `AchievementService::evaluate()` is called inside the collection transaction (`BreedingService::collectWithResult()`),
  so a collected session and its achievements never disagree, and when the Achievements page opens. It returns the newly unlocked
  achievements, which the collection response flashes to the browser as a notification. `collect()` still returns just the Blob.
- **No rewards in V1.** Achievements give no coins or items. The `achievement_reward` coin reason exists for later.
- **Still open:** which future achievements exist and whether they pay coins; whether future achievements can be completed repeatedly.

### Navigation

Shop and Achievements are new links. The nav bar wraps on narrow screens (checked at 390 px) and the player name is only shown from
the `lg` breakpoint to leave room. A dedicated mobile navigation is still a separate UI polish task.

## 17. Milestone 10 decisions: community breeding (decided)

Confirmed by the product owner after the readiness review. This closes "Define concurrent breeding rules".

### Rules

- **D1: one session per Blob at a time, for everyone.** A Blob (own or community) can be a parent of only one running session. An
  offered Blob can still be bred by its owner whenever it is available; the owner's session then makes the offer show "busy".
- **D2: a community parent is free at `ends_at`.** The Blob of another player is locked from the start of the session until the
  session's `ends_at`, even if the breeder never collects. The breeder's *own* parent stays locked until collection (unchanged).
  The offspring and its parent ids are stored with the session and are not affected. Collecting an older session cannot release a
  newer lock, because locks are not stored: they are derived from the session rows and the clock.
- **D3: publishing.** Only adult Blobs in a Blob Box that could breed right now can be offered (`BreedingService::blockReason`).
  At most **3 live offers** per player, one live offer per Blob. The owner sets a **fee of 1 to 100 coins** (`blobworld.community`).
  An offered Blob cannot be moved or released until the offer is withdrawn (move/release reason `offered`). Withdrawing is always
  possible, also while a session is running.
- **D4: the breeder pays.** The fee is debited from the breeder and credited to the owner **when the session starts**, in the
  same transaction that creates the session, through `CoinService` (ledger reasons `community_fee_paid` and `community_fee_received`).
  The breeder still gets the normal 10 coins at collection. The owner gets no extra reward. Not enough coins: the start is refused
  and nothing changes. A full Nursery at collection does not refund the fee. Payment happens exactly once because it is part of the
  session insert; a repeated request is refused (`already_breeding` or `box_busy`) before any coin moves.
- **D5: offers are reusable** until withdrawn, with no expiry in V1. Withdrawing removes the offer from the list; sessions that
  already used it stay valid (the session keeps `offer_id` and `fee_paid`).
- **D6: visibility.** The list shows the owner's public display name (`users.name`, never the email), with filters for gender, owner
  name (case-insensitive contains) and a minimum community breed count, 20 offers per page, newest first. Each card shows whether the
  Blob is available or breeding and, for a community session, when it is free again. Owners see their own offers on the same page.
- **D7: statistics.** `personal_breed_count` (sessions the owner started with the Blob) and `community_breed_count` (sessions another
  player started with it) are shown on the Blob cards and the offer cards, with the total.

### Implementation

- **Statistics are derived, not stored.** They are counted from `breeding_sessions` (every status except `cancelled`; a session counts
  once from the moment it starts, so failed starts, refreshes and collections change nothing). That keeps one source of truth,
  includes all history from before Milestone 10 without a backfill, survives releases (Blob rows stay) and withdrawals, and can never
  drift. Cost: two correlated sub-selects per listed Blob, backed by indexes on `mother_id` and `father_id`. If this ever becomes slow,
  cached counters can be added and checked against the same query. A Blob is "personal" or "community" for a session by comparing the
  session's `user_id` with the Blob's owner.
- **Schema (migration `2026_12_28_100000`).** New table `breeding_offers` (`user_id`, `blob_id`, `fee` 1-100, `withdrawn_at`; partial unique
  index: one live offer per Blob). New `breeding_sessions.offer_id` and `fee_paid` (constraint: both set or neither). The unique partial
  indexes `breeding_sessions_one_active_mother/father` of Milestone 8 are replaced by plain indexes, because a community parent is free
  again at `ends_at` while the session is still `active`, and a unique index cannot use the clock. The one-active-session-per-player index
  stays, so the Breeding Box rule is unchanged.
- **Lock rule.** A Blob is breeding if it is a parent of an `active` session and (the session's breeder owns the Blob, or `ends_at` is in
  the future). Implemented once in `Blob` (`scopeWithBreedingState`, `isBreeding`) and used everywhere (moving, releasing, selection).
  Exclusivity is enforced in `BreedingService::begin()` under row locks on both Blobs, taken in id order, so two requests for the same Blob
  serialize and the second sees the first session.
- **Lock order** (to avoid deadlocks): community start locks both players (by id), then both Blobs (by id), then the offer. Publishing
  locks the player, then the Blob. Withdrawing locks only the offer. Coins are changed with the player rows already held.
- **Services.** `BreedingService::startWithOffer()` shares `begin()` with `start()`; the mother is the female of the pair. `BreedingOfferService`
  publishes, withdraws and lists. `CommunityController` serves `/community`, `POST /community/offers`, `DELETE /community/offers/{offer}`
  and `POST /community/offers/{offer}/breed` (the breeder sends only their own Blob; the fee comes from the offer, which cannot be edited).
- **Offspring** belongs to the breeder, goes to the breeder's Nursery, with the two parents' ids (one of them another player's Blob).

### Tests
`tests/Feature/CommunityBreedingTest.php` covers the 3-offer limit, eligibility, fee range, exclusive sessions, availability after `ends_at`,
collecting an older session after a newer one started, withdrawing during a session, offspring ownership, both ledgers, repeated collection,
the full Nursery, unchanged solo breeding, the statistics (including old history and released Blobs), filters and pagination. As in
Milestone 9, PHPUnit is single-process: simultaneous requests are tested as sequential ones and rely on the row locks.

### Still open
- Anti-abuse (reporting, rate limits) and offer expiry stay for later. Offers cannot be edited (withdraw and publish again).
- The owner is not notified when their Blob is used; they see the fee in their coins and the community count on the Blob.
- Two accounts of one person can pass coins between themselves through fees. That is cheap to detect later from the ledger.
- Whether a player with only one Blob Box can use it for both an own parent and an offer: an offered Blob occupies its box.

## 18. Milestone 11 decisions: localization polish (decided)

The localization infrastructure from Milestone 3 was kept (Laravel lang files, `SetLocale`, shared Inertia props, `useTranslation`,
the language switch). No second translation framework was introduced.

### Audit result
- The React code and the Laravel responses had no hard-coded user-facing sentences left. Internal exceptions (`InvalidArgumentException`,
  `LogicException`) are developer messages and stay English. The developer-only prototype page (`/prototype/blobs`, local and testing
  environments only) is not translated.
- There is no coin transaction history page, so ledger reasons (`breeding_reward`, `community_fee_paid`, ...) are internal identifiers
  that are never shown. If a history page is added, its labels go into `lang/{locale}/app.php`, keyed by the reason value.
- What was missing and was added: plural forms (days, coins, Blobs, offers, Blob Boxes), locale-aware numbers, the German validation
  messages for all rules the application can trigger plus readable field names in both languages (`validation.attributes`), German
  `pagination` and `passwords` files, full language names for the selector, and the `<html lang>` update after a language switch (an
  Inertia visit does not reload the document).

### Conventions
- **Plurals** use Laravel's `trans_choice` syntax inside the catalog entry: `'{1} :count coin|[0,*] :count coins'`. Server code calls
  `trans_choice()`, React calls `tc(key, count, replacements)`; both read the same entry. `:count` is filled automatically.
- **Numbers and dates** are formatted with `Intl` for the selected language (`useFormat()`: `number`, `date`, `time`; `t()` formats every
  number placeholder). Timestamps stay UTC ISO strings; dates of stored events are shown in UTC, clock times in the player's own zone.
- **Sentences are never assembled from fragments.** A placeholder may hold a formatted value (for example a coin amount from
  `coins.count`), but the grammar around it lives in one catalog entry.
- **Identifiers are not translated.** Enum values, item keys, achievement keys and ledger reasons are stable; display names live in the
  catalogs under those keys (`items.fruit_*`, `achievements.*`, `shop.products.*`). Player-created Blob names are never translated.
- **Missing keys** show as the key itself and, in development, log `[i18n] Missing translation key` once. `LocalizationTest` fails when
  a key that React uses (`t('...')`, `tc('...')`, navigation labels, or dynamic prefixes) is missing in either language.

### German terminology (kept consistent in every page)
| English | German |
|---|---|
| Blob Box | Blob-Box (plural Blob-Boxen) |
| Breeding / Breeding Box | Zucht / Zuchtbox |
| Offspring | Nachwuchs |
| Nursery | Kinderstube |
| Open Field | Freifläche |
| Inventory | Inventar |
| Shop | Shop |
| Achievements | Erfolge |
| Community, Community offers | Community, Community-Angebote (Milestone 10 used "Gemeinschaft"; changed to the common loanword) |
| Release (a Blob) | freilassen |
| Gloom | Gloom is not shown as a word in the UI; lights are "Licht an / Licht aus" |
| coin(s) | Münze(n) |
| fee | Gebühr |

### Language selection
- A bordered two-button group "EN | DE" in the header, with full names ("English", "Deutsch") as accessible names and tooltips. It is
  part of the shared layout, so it also appears for guests and on every page, and it wraps with the navigation on narrow screens.
- `POST /locale` saves the language in the session and, for a signed-in player, in `users.locale`, then returns to the same page.
  Priority: signed-in player, then session, then English. Unsupported values fall back to English. Registration keeps a guest's choice.

### Not changed
No additional languages (adding one means adding the code to `config/blobworld.php` `locales`, a `lang/{code}` folder and a name under
`languages` in `app.php`), no new gameplay.
