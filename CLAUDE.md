# Blobworld

## Project Overview

Blobworld is a browser-based creature breeding and collection game.

Players collect, raise and breed 3D Blob creatures to discover new genetic combinations.

## Project Documentation

Read the relevant documentation before implementing features.

- `docs/architecture.md` describes the technical architecture.
- `docs/game-design.md` describes the game mechanics.
- `docs/decisions.md` records technical decisions and review notes.
- `PLAN.md` describes the development milestones.

## Technology Stack

### Backend

- Laravel
- PHP
- PostgreSQL
- Eloquent ORM

### Frontend

- React
- TypeScript
- Three.js
- Inertia.js
- Tailwind CSS
- Vite

### Development Environment

- Docker Compose
- Laravel Sail may be used as the foundation for local development.

## Architecture Rules

- Calculate authoritative game rules in Laravel.
- Calculate inheritance and mutations in the backend.
- Store persistent game state in PostgreSQL.
- Use React for the interactive interface.
- Use Three.js for Blob rendering and animation.
- Use Inertia.js for communication between Laravel and React.
- Keep game logic independent of UI components.

## TypeScript Rules

- Use `.ts` and `.tsx` for new frontend code.
- Define types for Blob data, game states and component props.
- Reuse shared type definitions.
- Avoid unnecessary use of `any`.
- Prefer discriminated unions for distinct game states when useful.
- Keep types consistent with the data returned by Laravel.

## Game Design Rules

- Follow `docs/game-design.md`.
- Treat open design decisions as unresolved.
- Document assumptions before implementing unresolved mechanics.
- Keep Version 2 features outside the initial implementation.

## Development Workflow

- Work in small, sequential milestones.
- Review existing code before making changes.
- Update `PLAN.md` when milestones are completed.
- Explain important architectural decisions.
- Add tests for game rules and inheritance calculations.
- Document how to run and verify each milestone.
- Keep documentation and code comments in English.

## Visual Design

- Create a cozy, playful and modern interface.
- Make the 3D Blobs the visual focus.
- Use Tailwind CSS for styling.
- Support normal and Gloom display modes.
- Support German and English translations. Never hard-code user-facing text: add it to both language catalogs (see "Localization" in `docs/architecture.md`).

## Three.js Rendering

- Use a shared WebGLRenderer for all visible Blobs on a page.
- Each BlobViewer represents an individual Blob's appearance.
- Use a centralized rendering loop.
- Support up to 30 simultaneously visible Blobs.
- Keep rendering separate from breeding and inheritance logic.