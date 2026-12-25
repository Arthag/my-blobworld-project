# Blobworld Architecture

## Overview

Blobworld is a browser-based creature breeding and collection game.

The application uses Laravel, React, TypeScript, Three.js and PostgreSQL.

The frontend and backend live in the same repository.

## Backend

- Laravel
- PHP
- PostgreSQL
- Eloquent ORM

### Responsibilities

Laravel handles

- Player accounts (session authentication; email verification and password reset come later)
- Blob creation and management
- Genetic inheritance
- Random mutations
- Breeding sessions and timers
- Growth stages
- Habitat management
- Inventory management
- Coins and achievements
- Community breeding offers
- Persistent game state

All authoritative game rules are calculated on the server.

## Frontend

- React
- TypeScript
- Three.js
- Tailwind CSS
- Inertia.js
- Vite

### Responsibilities

React handles

- Game interface
- Navigation
- Blob collection
- Breeding interface
- Nursery
- Open Field
- Inventory
- Community breeding offers
- German and English translations

Three.js handles

- 3D Blob rendering
- Body shapes
- Surface materials
- Normal colors
- Gloom colors
- Lighting
- Animations

### Three.js Rendering

Decided: one shared `WebGLRenderer` and one canvas per page. See `docs/decisions.md` section 3.4.

- A page with several Blobs (Blob Boxes, Open Field, Nursery) does not create one WebGL context per Blob.
  Browsers limit the number of active contexts, and a page may show 20 to 30 Blobs.
- The shared canvas draws each Blob into its own viewport and scissor rectangle.
- A central rendering system owns the renderer and a single render loop.
- A reusable `BlobViewer` React component (`.tsx`) represents one Blob. It registers its screen area
  with the rendering system and receives the Blob's attributes as props.
- Every Blob keeps its own geometry, materials, colors, size, eyes and animation state.
- Only visible Blobs are rendered. Scrolling and resizing update the viewports.
- Rendering code is separate from game rules. It reads Blob attributes and never calculates breeding
  or inheritance.
- The approach was implemented in Milestone 2; Milestone 4 measured it with 30 and 60 distinct Blobs
  (`docs/decisions.md` 3.6).
- Views outside the viewport are skipped (`IntersectionObserver`), the loop stops without views, and
  geometries, eye materials and the shadow texture are shared. Each Blob has its own animation timing.
- The canvas draws rectangles only. `BlobViewer` masks rounded corners with an overlay in the page color.

## Application Communication

Laravel and React communicate through Inertia.js.

Laravel handles routing, controllers and data loading.

Inertia passes data from Laravel to React pages.

React components use TypeScript to define the structure of incoming data.

Three.js uses Blob attributes to determine the appearance of each creature.

A separate REST API is not required for the initial web application.

## Database

PostgreSQL stores persistent game data. IDs are auto-increment integers. All timestamps are
`timestamptz`, written by the server in UTC.

Entities

- Users (with a saved `locale`)
- Blobs
- Habitats (Blob Boxes, Nursery, Open Field)
- Breeding sessions
- Inventory items (planned)
- Achievements (planned)
- Breeding offers (Milestone 10)
- Coin transactions

### Blobs

- Relational columns: owner, name, gender, birthday, parents, location, release state.
- Appearance genes are one JSONB column (`genes`), read and written through the `BlobGenes` value object.
- `mother_id` and `father_id` are nullable references to `blobs.id`. Blobs are never hard-deleted: a
  released Blob gets `released_at`, so descendants keep their ancestry.
- The growth stage is not stored. It is derived from `birthday` and the server clock.

### Habitats and capacity

Blob Boxes, the Nursery and the Open Field are rows in `habitats`, each with its own `capacity`.
A Blob's location is `blobs.habitat_id` (a real foreign key) plus `blobs.slot`.

- `UNIQUE (habitat_id, slot)`: the database refuses a second Blob in a slot.
- A composite foreign key `(user_id, habitat_id)` keeps a Blob inside its owner's habitats.
- `slot < capacity` cannot be a database constraint; the habitat service (Milestone 4) enforces it
  while holding a row lock on the habitat.
- A polymorphic `location_type` / `location_id` was rejected because PostgreSQL cannot enforce
  foreign keys on it.

The Breeding Box is not a habitat. Parents stay in their habitat while a session runs.

### Breeding sessions

`breeding_sessions` holds the two parents (`mother_id`, `father_id`), `started_at`, `ends_at`,
`collected_at`, a nullable `offspring_id` and a `status` (`active`, `collected`, `cancelled`).
"Ready to collect" is derived from `ends_at`, so no scheduler is needed.

See `docs/decisions.md` 3.1 for the reasoning.

## Docker

The development environment uses Docker Compose.

### Services

**app**

- Laravel
- PHP
- Application runtime

**database**

- PostgreSQL
- Persistent database volume

**vite**

- Node.js
- Vite development server
- React and TypeScript compilation
- Hot module replacement

Additional services should only be introduced when required.

Laravel Sail may be used as the foundation for the local Docker environment.

## TypeScript

All new frontend application code should use TypeScript or TSX.

Use

- `.ts` for types, utilities and shared frontend logic
- `.tsx` for React components

Define reusable types for

- Blob
- BlobGenes
- BlobGender
- ColorModel
- MeshModel
- MeshMaterialModel
- BreedingSession
- GrowthStage
- InventoryItem
- Achievement
- BreedingOffer

Prefer explicit types for component props and data exchanged with Laravel.

Avoid unnecessary use of `any`.

## Example Blob Type

```ts
export type BlobGender = 'male' | 'female';

export type ColorModel = 'unicolor' | 'gradient';

export type MeshModel = 'round';

export type MeshMaterialModel =
  | 'smooth'
  | 'barky'
  | 'shiny';

export interface BlobGenes {
  colorModel: ColorModel;
  colors: string[];
  gloomColors: string[];
  meshModel: MeshModel;
  meshMaterialModel: MeshMaterialModel;
  size: number;
}

export interface Blob {
  id: number;
  name: string;
  birthday: string;
  gender: BlobGender;
  genes: BlobGenes;
  motherId: number | null;
  fatherId: number | null;
}
```

The example types may evolve as the game design develops.

## Development Principles

- Keep the architecture simple.
- Implement features in small milestones.
- Keep game rules independent of React components.
- Calculate inheritance and mutations in Laravel.
- Use Laravel migrations for database changes.
- Use TypeScript for frontend data structures and component props.
- Reuse Three.js rendering components where possible.
- Use one shared Three.js renderer per page, not one per Blob.
- Keep dependency versions reproducible through lock files.
- Document development commands in README.md.
- Keep project documentation in English.

## Project Structure

```text
blobworld/
├── app/
│   ├── Models/
│   ├── Enums/
│   ├── ValueObjects/
│   ├── Http/
│   │   └── Controllers/
│   └── Services/
│       ├── Genetics/
│       └── Breeding/
├── database/
│   ├── migrations/
│   └── seeders/
├── resources/
│   └── js/
│       ├── components/
│       │   └── blobs/
│       ├── pages/
│       ├── types/
│       └── utils/
├── routes/
├── docs/
│   ├── architecture.md
│   ├── game-design.md
│   └── decisions.md
├── CLAUDE.md
├── PLAN.md
├── README.md
└── compose.yaml
```

## Future Extensions

- Fruit effects during breeding
- Competitions
- Events
- Additional body shapes
- Additional color models
- Additional surface materials

## Authentication, Localization and Shared Props

- Laravel session authentication. Login, registration and logout are plain Inertia pages in
  `resources/js/pages/Auth/`. Email verification and password reset are not implemented yet.
- Every page receives the shared props `appName`, `auth.user`, `locale`, `locales` and `translations`
  (see `HandleInertiaRequests` and `resources/js/types/shared.ts`).
- UI strings live in `lang/{en,de}/app.php` and reach React as flattened dot keys. The `useTranslation`
  hook looks them up. The locale comes from the signed-in user, then the session, then the default.
- Data that React displays is produced by Laravel API Resources (`BlobResource`, `HabitatResource`),
  and the matching TypeScript types in `resources/js/types/` are written by hand.

## Localization

- Supported languages are `config/blobworld.php` `locales` (`en` default, `de`). The locale comes from the signed-in player (`users.locale`),
  then the session, then the default (`SetLocale` middleware). `POST /locale` changes it and returns to the same page.
- **UI text** lives in `lang/{locale}/app.php`. `TranslationBundle` sends it to React as flattened dot keys; German falls back to English per key.
  **Server messages** (errors, validation, game content) live in the other `lang/{locale}/*.php` files and are translated by Laravel.
- React: `useTranslation()` returns `t(key, replacements)` and `tc(key, count, replacements)`; `useFormat()` formats numbers, dates and times
  for the language. The pure logic is in `resources/js/lib/translate.ts` and tested with `npm run test:i18n`.

### Adding or changing text
1. Add the key to `lang/en/app.php` (UI) or the matching server file, and the same key to `lang/de/...`. Keep the same `:placeholders`.
2. Use it: `t('group.key')`, `tc('group.key', count)` for plurals (entry `'{1} :count x|[0,*] :count xs'`), `__()` or `trans_choice()` in PHP.
3. A dynamic key such as `` t(`growth.`) `` needs an entry for every enum value; add the prefix and values to
   `LocalizationTest::dynamicKeys()`. A new server error reason needs a message under `errors` in its group.
4. Run `php artisan test --filter=LocalizationTest`: it checks both languages for the same files, keys and placeholders, every key React uses,
   every exception reason, and the translated game content. Never translate identifiers or player-created Blob names.

## Habitats and Moving Blobs

- `HabitatService` is the only place that moves Blobs between habitats. It locks the Blob and the
  target habitat row, checks eligibility (owned, not released, not breeding, Nursery Blobs only as
  adults, no moves into the Nursery) and chooses the lowest free slot below the habitat's `capacity`.
- `POST /blobs/{blob}/move` calls the service. `BlobResource` sends `isBreeding` and `lockReason`, so
  React only displays why a Blob cannot move.
- Pages: `/breeding` (Breeding Box and Nursery; `/nursery` redirects there), `/boxes` (Blob Boxes), `/field` (Open Field), `/blobs` (all Blobs).
- Lighting (lights on or off per Blob Box) is a browser-side display setting and is not stored.

## Genetics

Inheritance and mutation are calculated only in Laravel, in `app/Services/Genetics/` (see
`docs/decisions.md` 3.7 for the rules and numbers).

- `OffspringGenerator::generate(motherGenes, fatherGenes, motherId, fatherId, birthday)` returns an
  `OffspringData`. It is pure: no HTTP, no database writes, no clock, nothing from React or Three.js.
- Randomness is injected (`RandomSource`), so tests can script every draw. Tunable numbers (mutation chance,
  hue, saturation and lightness ranges, size variation) are in `config/blobworld.php` and reach the code as
  `GeneticsSettings`.
- Colors are stored as HEX and mutated in HSL (`ColorConverter`, `Hsl`, `ColorMutator`).
- The breeding process (Milestone 8) persists the result with
  `Blob::create([...$data->toAttributes(), 'user_id' => ..., ...])`. A newborn has no name of its own;
  `Blob::displayName()` shows the default name for its gender in the player's language.
- The browser never calculates genetics. It only receives finished Blobs and draws them.

## Nursery and Growth

- Growth is derived, never stored: `Blob::growthStage()`, `ageInSeconds()`, `adultAt()`, `nextStageAt()` and
  `visualSize()` use the birthday and the server clock (UTC). Boundaries and multipliers are in
  `config/blobworld.php` (`growth`).
- `visualSize = genes.size × stage multiplier`. The inherited adult size in the database never changes.
- `BlobResource` sends the derived values; `BlobViewer` scales the Blob by `growthMultiplier` on the shared
  renderer.
- The Nursery is a section of the Breeding page (`/breeding`, `NurserySection` component; the old `/nursery` route redirects). It lists the Nursery Blobs and reuses
  `MoveBlobControl`, `ReleaseBlobControl` and the existing move endpoint. `useGrowthRefresh` reloads the Blobs when the next stage is due.

## Coins, Inventory and Releasing

- `app/Services/Economy/CoinService` is the only writer of coins: ledger row plus cached balance in one transaction.
  `InventoryService` is the only writer of inventory quantities. Both are reusable by Milestones 8 and 9.
- Tables: `coin_transactions` (append-only, trigger-protected), `users.coins`, `items` (definitions), `inventory_items` (quantities).
- `app/Services/Habitats/BlobReleaseService` releases a Blob and adds the fruit reward in one transaction.
- Routes: `GET /inventory`, `POST /blobs/{blob}/release`. Shared Inertia props gained `auth.user.coins` and `flash.released`.
- `BlobResource` sends `releaseBlockReason`; `InventoryItemResource` sends translated item text.

## Breeding

- `Services\Breeding\BreedingService` starts and collects sessions. Starting checks the rules, generates the offspring once
  with the genetics service and stores it in `breeding_sessions` (`offspring_gender`, `offspring_genes`). The birthday is `ends_at`.
- Collecting runs in one transaction: Nursery Blob created, session marked collected, 10 coins credited through `CoinService`.
  A full Nursery or a second request is refused without any change.
- `/breeding` (page `Breeding/Index`) offers parent selection or shows the running session with the curtain and countdown.
  `BreedingSessionResource` hides the offspring until the timer has finished.
- Partial unique indexes enforce one active session per Blob and per player in the database.

## Community Breeding

- `breeding_offers` (owner, Blob, fee 1-100, `withdrawn_at`): one live offer per Blob (partial unique index); the limit of three per player is
  enforced by `Services\Community\BreedingOfferService` under a lock on the player row. `breeding_sessions` gained `offer_id` and `fee_paid`.
- `BreedingService::startWithOffer()` and `start()` share one transaction. Lock order: both players (by id), both Blobs (by id), the offer.
  The fee moves with `CoinService` (`community_fee_paid`, `community_fee_received`) inside it.
- A Blob's breeding lock is derived, not stored: a parent of an `active` session whose breeder owns the Blob (until collection) or whose
  `ends_at` is in the future (community parent). `Blob::scopeWithBreedingState()` and `isBreeding()` implement it; the per-Blob unique
  indexes of Milestone 8 were replaced by plain indexes, the per-player unique index remains.
- Breeding statistics (`personal_breed_count`, `community_breed_count`) are counted from `breeding_sessions` (`Blob::scopeWithBreedStats()`),
  so they can be verified at any time and include earlier history. `BlobResource` sends them with `isOffered`.
- Routes: `GET /community`, `POST /community/offers`, `DELETE /community/offers/{offer}`, `POST /community/offers/{offer}/breed`. API Resource
  `CommunityOfferResource` (only the owner's display name); TypeScript `types/community.ts`; page `Community/Index`.
- Decisions: `docs/decisions.md` section 17.

## Shop and Achievements

- `Services\Shop\ShopService` sells `ShopProduct`s (V1: `BlobBoxProduct`). A purchase locks the player's row, debits coins with
  `CoinService`, delivers the product (`HabitatService::addBlobBox()`) in one transaction. Prices and limits: `config/blobworld.php` `shop`.
- `Services\Achievements\AchievementService` and the `Achievement` enum define and evaluate achievements from existing breeding records;
  unlocks are rows of `user_achievements` (unique per player and achievement). `BreedingService::collectWithResult()` evaluates them inside
  the collection transaction.
- Routes: `GET /shop`, `POST /shop/{product}/purchase`, `GET /achievements`. API Resources: `ShopOfferResource`, `AchievementResource`;
  TypeScript types `types/shop.ts` and `types/achievements.ts`. Shared flash props: `purchased` and `collected.achievements`.
