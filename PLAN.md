# Blobworld Development Plan

Order changed after the documentation review (see `docs/decisions.md`, section 1):
accounts and i18n infrastructure come early; Genetics, Nursery and Economy come before Breeding,
because Breeding depends on all three.

## Milestone 1 — Project Foundation (complete)

- [x] Set up Laravel (13)
- [x] Set up React and TypeScript (strict mode, `npm run typecheck`)
- [x] Configure Inertia.js (v3, `HandleInertiaRequests`, Welcome page)
- [x] Configure Tailwind CSS (v4 via Vite plugin)
- [x] Set up PostgreSQL (17, plus a separate testing database)
- [x] Set up Docker Compose (`app`, `database`, `vite`)
- [x] Document local startup (README.md)
- [x] Review documentation and record decisions (`docs/decisions.md`)
- [x] Add a first feature test (home page renders the Inertia component)

## Milestone 2 — 3D Blob Prototype (complete)

Implemented with hard-coded data and no database. View it at <http://localhost:8000/prototype/blobs>
(local and testing environments only). Shared renderer: `resources/js/components/blobs/`.

- [x] Shared renderer: one canvas, viewport and scissor per Blob, `BlobViewer` component (`docs/decisions.md` 3.4)
- [x] Render a round Blob using Three.js
- [x] Add two eyes
- [x] Add a simple idle animation
- [x] Support configurable colors
- [x] Support Gloom colors
- [x] Add smooth, barky and shiny materials
- [x] Add size variation
- [x] Prototype page with inspector (color, Gloom color, material, size, lights) and a 30-Blob stress view
- [x] Verified in headless Chromium: 1 canvas for 31 viewers, no console errors, scrolling and both lighting modes

## Milestone 3 — Accounts and Blob Data (complete)

- [x] Authentication (register, login, logout), session based; email verification and password reset are out of scope
- [x] Localization mechanism (Laravel lang files shared through Inertia, English and German, language switch)
- [x] Create Blob database models (Blob, Habitat, BreedingSession, User)
- [x] Add database migrations (JSONB genes, nullable parents, owner, habitat + slot, `released_at`, breeding sessions)
- [x] Define TypeScript types matching the Laravel API Resources
- [x] Create example Blobs (`DemoSeeder`, local only)
- [x] Display stored Blobs in React (`/blobs`)
- [x] Derive growth stage from the birthday (displayed; visual size is Milestone 6)
- [x] Habitat structure with per-habitat capacity; the database guarantees one Blob per slot and same-owner placement

## Milestone 4 — Habitats (complete)

- [x] Implement Blob Boxes (`/boxes`: three boxes, empty state, name, gender, age, animated 3D Blob)
- [x] Implement lighting controls (per box and "all lights"; normal and Gloom; display setting, not stored)
- [x] Implement Open Field (`/field`: one tile per slot, occupancy "3 / 10 Blobs")
- [x] Enforce habitat capacity (`HabitatService`: row lock, lowest free slot below `capacity`; database keeps the unique-slot backstop)
- [x] Allow moving eligible Blobs (`POST /blobs/{blob}/move`; not breeding, Nursery Blobs only as adults, no moves into the Nursery)
- [x] Rendering: skip off-screen views, shared materials, per-Blob animation, context-loss handling, exact canvas size, rounded-corner mask
- [x] Verify 20-30 distinct Blobs on the shared renderer (see `docs/decisions.md` 3.6; real-GPU and phone measurements still to do)
- [x] Responsive layout checked at 390 px and 1280 px, scrolling under a sticky header (from `sm` up)

## Milestone 5 — Genetics (complete)

- [x] Implement trait inheritance (pure service in `app/Services/Genetics`, injected `RandomSource`; color model, mesh model, material, gender)
- [x] Implement color mutations (HEX storage, HSL mutation: 10% per color, hue ±36°, saturation and lightness ±10 points; configurable in `config/blobworld.php`)
- [x] Implement size variation (average of parents ±10%, clamped to 0.5–2.0)
- [x] Store parent relationships (`OffspringData` carries `mother_id` and `father_id`; existing columns, verified by a persistence test)
- [x] Add tests for inheritance rules (scripted randomness, 79 genetics tests of 143 in total; see `docs/decisions.md` 3.7)
- [x] Default name localized: `blobs.name` is nullable, "Newborn female/male" shown in English and German

## Milestone 6 — Nursery and Growth (complete)

- [x] Implement growth stages (baby < 1 day x0.5, juvenile < 3 days x0.75, adult x1.0; derived, nothing stored)
- [x] Calculate age from birthday (server clock, UTC; `ageSeconds`, `adultAt`, `nextStageAt`; Nursery page reloads when the next stage is due)
- [x] Adjust visual size by growth stage (`visualSize = genes.size x multiplier`; shared renderer, all pages)
- [x] Allow moving adult Blobs (Nursery shown on the Breeding page with empty state, time to adulthood, "Ready to move"; existing move endpoint and `HabitatService`; EN/DE)
- [x] Document breeding eligibility rules for Milestone 8 (`docs/game-design.md` section 7; breeding itself not implemented; the relatives question was decided in `docs/decisions.md` section 12)

## Milestone 7 — Coins and Inventory (complete)

- [x] Implement coins (append-only ledger `coin_transactions` guarded by a trigger, cached `users.coins`, `CoinService`, balance in the navigation; no rewards or purchases yet)
- [x] Implement inventory (`items` definitions, `inventory_items` quantities, `InventoryService`, `/inventory` page with empty state)
- [x] Implement fruit items (initial catalog of four fruits, EN/DE, no effects; see `docs/decisions.md` 3.8)
- [x] Implement releasing Blobs (`BlobReleaseService`, adults only, confirmation, one random fruit in the same transaction, ancestry preserved)

## Milestone 8 — Breeding (complete)

Decisions are recorded in `docs/decisions.md` sections 12 and 13: genes are generated once at session start and hidden until the timer ends, the birthday is `ends_at` (also for late collection), siblings and parent-offspring pairs may breed in V1, a full Nursery rejects collection and keeps the session ready, no cancelling or cooldowns in V1, collection credits 10 coins in the same transaction.

- [x] Implement parent selection (`/breeding`: female and male columns, ineligible Blobs disabled with a reason; the server enforces every rule)
- [x] Implement Breeding Box (`BreedingService`, one pair at a time per player; parents stay in their habitats)
- [x] Show the parents as locked with a "currently breeding" indicator while a session is active (existing `lockReason`/`isBreeding`, tested)
- [x] Add 10-minute breeding timer (`ends_at`, evaluated lazily); offspring genes generated once at start and stored, hidden until ready
- [x] Add curtain animation (CSS, closes while the timer runs, opens when ready; respects reduced motion)
- [x] Implement offspring collection (one transaction; full Nursery rejects and keeps the session ready; repeats refused; birthday = `ends_at`)
- [x] Award 10 coins (`CoinService`, inside the collection transaction)

## Post-Milestone 8 adjustments (complete)

- [x] Only Blobs in a Blob Box can breed (backend rule `not_in_box`; the parent selection offers only eligible Blobs and explains what to do when no pair exists)
- [x] Breeding Box and Nursery on one page (`/breeding`, Breeding Box above the Nursery; `/nursery` redirects)
- [x] One "Breeding" navigation link with an active state, English and German

## Milestone 9 — Shop and Achievements (complete)

- [x] Implement additional Blob Box purchases (`/shop`, `ShopService`: 50 / 100 / 200 coins, up to 3 extra boxes, one transaction with `CoinService` and `HabitatService`, repeat-safe; extensible `ShopProduct`; fruits not for sale)
- [x] Implement achievements (`/achievements`, `AchievementService`: Huge Blob, Small Blob, First Breed, Masterbreeder; derived from collected sessions, unlocked once, notification on collection; no rewards in V1)

## Milestone 10 — Community (complete)

Decisions are recorded in `docs/decisions.md` section 17: one session per Blob, a community parent is free again at `ends_at`, the breeder pays the owner's fee (1-100 coins) at the start, offers are reusable until withdrawn.

- [x] Define concurrent breeding rules (decided: exclusive sessions; community lock ends at `ends_at`)
- [x] Create breeding offers (`/community`, `BreedingOfferService`; adult Blobs in a Blob Box, owner sets the fee, offered Blobs cannot be moved or released)
- [x] Limit offers to three per player (enforced under a lock on the player row)
- [x] Display community offers (owner name, gender / owner / community-breeds filters, 20 per page, availability and time when free)
- [x] Allow breeding with community partners (`BreedingService::startWithOffer`, fee paid to the owner through `CoinService`, offspring belongs to the breeder)
- [x] Breeding statistics per Blob (personal, community, total; derived from breeding sessions; shown on Blob and offer cards)

## Milestone 11 — Localization Polish (complete)

Decisions, conventions and the German glossary are in `docs/decisions.md` section 18; how to add a translation is in `docs/architecture.md` ("Localization").

- [x] Complete English translations (audit of all pages, components and server responses; plural forms, locale-aware numbers and dates, readable validation field names)
- [x] Complete German translations (every key of every catalog exists in both languages with the same placeholders; validation messages for all rules the app can trigger; consistent terminology, "Community" instead of "Gemeinschaft")
- [x] Add language selection (done in Milestone 3; polished: visible EN / DE group with full names, works for guests and on mobile, `<html lang>` follows the switch)
- [x] Tests: `LocalizationTest` (catalog parity, placeholders, plurals, every key React uses, error reasons, game content, switching, persistence, fallback) and `npm run test:i18n`
- [x] Verified in Chrome in English and German at 1280 px and 390 px: no horizontal overflow, no missing keys, no console errors

## Version 2

- [ ] Fruit effects during breeding
- [ ] Competitions
- [ ] Events
- [ ] Additional genetic traits
