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

- Player accounts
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
- The approach is implemented in Milestone 2 and its performance is checked with 30 distinct Blobs
  in Milestone 4.

## Application Communication

Laravel and React communicate through Inertia.js.

Laravel handles routing, controllers and data loading.

Inertia passes data from Laravel to React pages.

React components use TypeScript to define the structure of incoming data.

Three.js uses Blob attributes to determine the appearance of each creature.

A separate REST API is not required for the initial web application.

## Database

PostgreSQL stores persistent game data.

Initial entities include

- Users
- Blobs
- Blob boxes
- Breeding sessions
- Nursery entries
- Open Field entries
- Inventory items
- Achievements
- Breeding offers
- Coin transactions

Parent relationships are stored using references to existing Blob IDs.

Genetic properties can be stored in PostgreSQL JSONB columns where flexibility is useful.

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