# Blobworld

## 1. Game Concept

Blobworld is a browser-based creature breeding and collection game.

Players collect Blob creatures, provide them with habitats and breed them to discover new combinations of colors, shapes and surface materials.

Each Blob has individual genetic traits that can be inherited by its offspring.

Small mutations introduce variation and allow players to discover rare appearances over multiple generations.

Blobs also have a special glowing appearance called **Gloom**, which becomes visible when the lights are switched off.

The main gameplay focuses on

- Collecting Blobs
- Breeding Blobs
- Discovering new genetic combinations
- Unlocking achievements
- Managing habitats and inventory
- Trading breeding opportunities with other players

## 2. Version 1

### Core Features

Version 1 focuses on the basic breeding and collection experience.

- Individual 3D Blobs
- Genetic inheritance
- Random mutations
- Normal and Gloom appearances
- Blob Boxes
- Breeding Box with a timer
- Nursery and growth stages
- Open Field
- Releasing Blobs
- Fruit rewards
- Coins
- Achievements
- Community breeding offers
- Inventory
- German and English interface

### Initial Player Setup

A new player starts with the following habitats and facilities.

| Facility | Starting quantity | Purpose |
|---|---:|---|
| Blob Box | 3 | Individual Blob habitats |
| Breeding Box | 1 | Breeding two adult Blobs |
| Nursery | 1 | Raising newborn Blobs |
| Open Field | 1 | Housing up to 10 Blobs |
| Inventory | 1 | Storing items and fruits |

The starting quantities are initial balancing values and may change during development.

## 3. Blob Creatures

### Appearance

A Blob is a round, three-dimensional fantasy creature with two eyes.

Blobs have individual appearances determined by their genetic traits.

Version 1 starts with one round body model.

Additional body shapes can be introduced later.

Three.js renders and animates the Blobs.

### Blob Attributes

| Attribute | Description | Example |
|---|---|---|
| `id` | Unique identifier | `123` |
| `name` | Display name | `Bluppy` |
| `birthday` | Time of birth | ISO timestamp |
| `gender` | Male or female | `female` |
| `colorModel` | Normal color arrangement | `unicolor` |
| `colors` | Normal appearance colors | `["#4488ff"]` |
| `gloomColors` | Colors visible in darkness | `["#00ffff"]` |
| `meshModel` | Body shape | `round` |
| `meshMaterialModel` | Surface appearance | `smooth` |
| `size` | Adult body size multiplier | `1.4` |
| `motherId` | ID of the female parent | `45` |
| `fatherId` | ID of the male parent | `78` |

Original Blobs may have no recorded parents.

### Body Shapes

Version 1 starts with

- `round`

The architecture should support additional body shapes in future versions.

### Surface Materials

Blobs can have different surface appearances.

| Material | Appearance |
|---|---|
| `smooth` | Soft and smooth surface |
| `barky` | Rough and textured surface |
| `shiny` | Glossy surface with visible reflections |

### Color Models

The initial color model is `unicolor`.

| Color model | Appearance | Availability |
|---|---|---|
| `unicolor` | One uniform color | Version 1 |
| `gradient` | Transition between multiple colors | Planned |
| Additional models | Other color arrangements | Future expansion |

Normal colors and Gloom colors are stored separately.

The maximum number of colors per model remains to be decided.

### Size

Every Blob has an adult size between `0.5` and `2.0`.

Its current visual size depends on its growth stage.

## 4. Blob Box

A Blob Box is a small, cozy habitat for one Blob.

Each occupied box displays

- Blob name
- Age in days
- Gender
- Animated 3D Blob

### Lighting

Players can switch the box lighting on or off.

When the lights are on, the Blob uses its normal colors.

When the lights are off, the Blob uses its Gloom colors and appears to glow.

### Occupancy

Each Blob Box can contain one Blob.

A box is unavailable for another Blob while occupied.

Blobs participating in an active breeding session are temporarily unavailable for normal movement.

Players can purchase additional boxes using coins.

## 5. Open Field

The Open Field provides shared space for multiple Blobs belonging to the player.

### Rules

- The initial capacity is 10 Blobs.
- Players can move eligible Blobs into the field.
- Players can retrieve Blobs from the field.
- A Blob can be moved into a free Blob Box when space is available.
- No additional Blob can enter a full field.

The interface displays the current occupancy and maximum capacity.

Example

`7 / 10 Blobs`

## 6. Breeding

### Breeding Box

The Breeding Box produces offspring from two eligible adult Blobs.

The current breeding concept uses one male and one female Blob.

Players can select eligible parents from their own collection or use a community breeding offer.

### Breeding Process

1. The player selects two parents.
2. The breeding session begins.
3. The selected parents become unavailable for other activities.
4. A curtain closes in front of the Breeding Box.
5. A countdown displays the remaining breeding time.
6. After 10 minutes, the curtain opens.
7. The player sees both parents and their offspring.
8. The player collects the Blobs.
9. The parents return to their previous locations.
10. The offspring moves into the Nursery.
11. The player receives 10 coins.

### Breeding Time

The initial breeding duration is 10 minutes.

The timer continues while the player is offline.

The offspring's birthday is the scheduled completion time of the breeding session.

### Collection Rules

The breeding reward is credited once when the completed session is collected.

If a parent comes from a community breeding offer, the owning player's habitat arrangement should remain unchanged.

The exact handling of a community parent's availability during breeding remains open.

The Nursery must have space for the offspring before collection can finish.

The exact capacity of the Nursery remains open.

## 7. Nursery

Newborn Blobs grow inside the Nursery.

Growth is based on the time elapsed since the Blob's birthday.

### Growth Stages

| Stage | Age | Visual size |
|---|---|---|
| Baby | Birth to 1 day | Adult size × 0.5 |
| Juvenile | 1 to 3 days | Adult size × 0.75 |
| Adult | 3 days or older | Adult size × 1.0 |

The age boundaries represent the proposed initial rules.

### Adult Blobs

Once a Blob becomes an adult, the player can

- Move it into an available Blob Box
- Move it into the Open Field if space is available
- Release it

Adults become eligible for breeding according to the breeding rules.

## 8. Releasing Blobs

Players can release adult Blobs.

Releasing a Blob permanently removes it from the player's active collection.

When a Blob is released, it gives the player one randomly selected fruit as a thank-you gift.

The fruit is added to the player's inventory.

The released Blob should remain identifiable in historical parent relationships so that descendants retain their ancestry.

## 9. Genetics and Inheritance

### General Rules

Each offspring receives a combination of traits from its parents.

Some traits are inherited directly from one parent.

Color traits may undergo small random mutations.

The inheritance calculation takes place in the Laravel backend.

The resulting traits are stored permanently for the offspring.

### Inheritance Rules

| Attribute | Inheritance rule |
|---|---|
| Name | Default name based on the offspring's gender |
| Birthday | Scheduled breeding completion time |
| `colorModel` | Randomly selected from either parent |
| `colors` | Taken from the parent that supplied the color model, with a possible mutation |
| `gloomColors` | Taken from the parent that supplied the color model, with a possible mutation |
| `gender` | Randomly selected as male or female |
| `meshModel` | Randomly selected from either parent |
| `meshMaterialModel` | Randomly selected from either parent |
| `motherId` | ID of the female parent |
| `fatherId` | ID of the male parent |
| `size` | Average parental size with a random variation |

### Default Names

Newborn Blobs receive one of the following default names.

- `Newborn Female`
- `Newborn Male`

Whether players can rename their Blobs remains open.

### Color Mutations

Normal colors have a 10% chance of mutation.

Gloom colors have a 10% chance of mutation.

When a mutation occurs, the selected color changes by up to 10% in a randomly chosen direction.

The exact color calculation method remains open.

Possible approaches include RGB or HSL.

### Size Calculation

Adult size is calculated from the average size of both parents.

```ts
const averageSize = (motherSize + fatherSize) / 2;
```

A random variation of up to 10% is then applied.

The final result must remain between `0.5` and `2.0`.

Example

```text
Mother size    1.2
Father size    1.6
Average size   1.4
Variation      +5%
Final size     1.47
```

### Parent Relationships

Every offspring stores references to its parents.

These relationships allow the game to display a Blob's ancestry across multiple generations.

Parent information can be retrieved from the corresponding Blob records.

## 10. Fruits

### Version 1

Fruits are collectible inventory items.

Players receive a random fruit when releasing a Blob.

Fruits have no effect on breeding in Version 1.

The initial fruit types and their names remain to be decided.

### Version 2

Players may optionally use fruits during breeding to influence mutations.

Each fruit has a specific effect.

| Fruit | Proposed effect |
|---|---|
| Blue Moon | Guarantees a Gloom color mutation toward blue |
| Rainbow | Guarantees a random color mutation for each inherited color |
| Black | Guarantees a mutation toward darker colors |
| Bright | Guarantees a mutation toward lighter colors |

The proposed mutation strength is 10%.

The exact meaning of a 10% color change needs to be defined before implementation.

Fruit consumption and whether multiple fruits can be used in one breeding session remain open.

## 11. Inventory

Each player has an inventory.

Version 1 uses the inventory to store fruits.

Players can view their collected fruit types and quantities.

The inventory should support additional item types in future versions.

## 12. Coins

Coins are the main in-game currency.

Players earn coins through breeding and achievements.

### Rewards

| Action | Reward |
|---|---:|
| Collect a completed breeding session | 10 coins |
| Unlock an achievement | To be decided |

Players can spend coins on additional Blob Boxes, fruits and potentially other items.

Prices and purchase rules remain open.

## 13. Achievements

Achievements reward players for discovering new Blob characteristics.

Examples include

- Breed a Blob with a specific color
- Discover a particular Gloom color
- Breed a Blob with a specific surface material
- Reach a new generation
- Discover a rare color combination

Version 1 should begin with a small collection of achievements.

Achievement rewards are credited when the achievement is unlocked.

Whether achievements can be completed more than once remains open.

## 14. Community Breeding Offers

Players can offer their adult Blobs for community breeding.

Each player may publish up to three breeding offers at a time.

Other players can select an eligible offer when choosing a breeding partner.

The offered Blob remains owned by its original player.

### Open Decisions

- Does publishing an offer temporarily reserve the Blob?
- Can an offer be used multiple times?
- Does the owner receive a reward?
- Can an owner remove an offer while breeding is in progress?
- Can the same Blob participate in multiple sessions?

## 15. Pages and Navigation

### Landing Page

The public entry page introduces Blobworld.

It includes the login interface.

### Blob Boxes

Displays the player's individual Blob Boxes.

Players can inspect their Blobs and switch between normal and Gloom lighting.

### Breeding and Nursery

Displays the Breeding Box, active breeding sessions and growing offspring.

Players can select parents, view the timer, collect completed sessions and manage adult Blobs.

### Open Field

Displays all Blobs currently in the field.

Players can move eligible Blobs between the field and available boxes.

### Inventory

Displays collected fruits and other supported items.

### Community

Displays available breeding offers from other players.

Players can manage their own offers and select eligible community partners.

## 16. Languages

Version 1 supports

- English
- German

Interface labels, navigation, descriptions and notifications should use translation entries.

English is the default development language.

## 17. Technology

| Technology | Purpose |
|---|---|
| Laravel | Backend and game logic |
| PHP | Backend programming language |
| PostgreSQL | Persistent game data |
| React | Interactive user interface |
| TypeScript | Typed frontend application code |
| Three.js | 3D Blob rendering and animation |
| Inertia.js | Communication between Laravel and React |
| Tailwind CSS | Interface styling |
| Vite | Frontend development and asset compilation |
| Docker Compose | Local development environment |

The application is a browser-based web app.

Laravel manages game rules and persistent state.

React renders the interface using TypeScript.

Three.js renders Blobs from their appearance attributes.

## 18. Version 2

### Fruit Effects

Allow players to influence breeding mutations using fruits.

### Competitions

Introduce competitions where players can participate with their Blobs.

Competition categories and scoring rules remain open.

### Events

Introduce special events with limited availability.

Event mechanics and rewards remain open.

## 19. Open Design Decisions

### Gameplay

- How many Blobs does a new player receive?
- How many newborn Blobs can the Nursery hold?
- Can players rename Blobs?
- Can related Blobs breed with each other?
- Are there cooldowns between breeding sessions?
- What happens if a parent is moved while a breeding session is active?

### Genetics

- Which color representation should be used for mutations?
- Can normal and Gloom colors mutate independently?
- How are multiple colors inherited when gradients become available?
- What is the maximum number of colors per model?
- Should size variation use a uniform random distribution?
- Can future mutations change body shapes or surface materials?

### Economy

- How much does an additional Blob Box cost?
- How much do fruits cost?
- Which achievements award coins?
- Can achievements award coins more than once?

### Community

- Are breeding offers free or paid?
- Does the Blob owner receive a reward?
- How are concurrent breeding requests handled?

### Visual Design

- What is the final visual style of the Blob habitats?
- How strong should the Gloom glow appear?
- Which animations should Blobs support?
- How should growth stages affect their appearance besides size?