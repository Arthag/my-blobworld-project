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

## Milestone 3 — Accounts and Blob Data

- [ ] Authentication (register, login, logout)
- [ ] Localization mechanism (English and German files, locale shared with React)
- [ ] Create Blob database models
- [ ] Add database migrations (genes as JSONB, parents, owner, location, `released_at`)
- [ ] Define TypeScript types matching the Laravel API Resources
- [ ] Create example Blobs
- [ ] Display stored Blobs in React

## Milestone 4 — Habitats

- [ ] Implement Blob Boxes
- [ ] Implement lighting controls
- [ ] Implement Open Field
- [ ] Enforce habitat capacity
- [ ] Allow moving eligible Blobs

## Milestone 5 — Genetics

- [ ] Implement trait inheritance (pure service in `app/Services/Genetics`, injectable randomness)
- [ ] Implement color mutations (blocked: color representation is an open question)
- [ ] Implement size variation
- [ ] Store parent relationships
- [ ] Add tests for inheritance rules

## Milestone 6 — Nursery and Growth

- [ ] Implement growth stages
- [ ] Calculate age from birthday
- [ ] Adjust visual size by growth stage
- [ ] Allow moving adult Blobs

## Milestone 7 — Coins and Inventory

- [ ] Implement coins (append-only transaction ledger)
- [ ] Implement inventory
- [ ] Implement fruit items (fruit types are an open question)
- [ ] Implement releasing Blobs (fruit reward, ancestry preserved)

## Milestone 8 — Breeding

- [ ] Implement parent selection
- [ ] Implement Breeding Box
- [ ] Add 10-minute breeding timer (server timestamp, evaluated lazily)
- [ ] Add curtain animation
- [ ] Implement offspring collection (idempotent, transactional)
- [ ] Award 10 coins

## Milestone 9 — Shop and Achievements

- [ ] Implement additional Blob Box purchases
- [ ] Implement achievements

## Milestone 10 — Community

- [ ] Create breeding offers
- [ ] Limit offers to three per player
- [ ] Display community offers
- [ ] Allow breeding with community partners
- [ ] Define concurrent breeding rules (open question)

## Milestone 11 — Localization Polish

- [ ] Complete English translations
- [ ] Complete German translations
- [ ] Add language selection

## Version 2

- [ ] Fruit effects during breeding
- [ ] Competitions
- [ ] Events
- [ ] Additional genetic traits
