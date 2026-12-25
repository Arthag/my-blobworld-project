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

Colors are stored as HEX strings (`#rrggbb`).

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
9. The parents are free for other sessions again (they never leave their habitats; a community parent is free at the end of the timer, the player's own parent after collection).
10. The offspring moves into the Nursery.
11. The player receives 10 coins.

### Breeding Time

The initial breeding duration is 10 minutes.

The timer continues while the player is offline.

The offspring's birthday is the scheduled completion time of the breeding session.

### Collection Rules

The breeding reward is credited once when the completed session is collected.

### Offspring Generation and Collection (decided)

- The offspring's genes (gender, colors, size, mesh and material) are generated **once, when the session starts**, with the
  existing genetics service, and stored with the session. They are not regenerated when the page is refreshed, when the
  timer finishes or when the player collects.
- The offspring's birthday is the session's scheduled completion time (`ends_at`), even if the player collects later.
- The generated appearance stays hidden from the player (it is not sent to the browser) until the timer has finished.
- Collecting creates the offspring Blob in the Nursery, returns the parents to normal use and credits **10 coins**. The
  Blob, the status change and the coins happen in one database transaction. Collecting the same session again creates no
  second Blob and pays no second reward.
- Only unicolor Blobs exist in V1. How gradient colors inherit stays open for Version 2.

### Full Nursery and Late Collection (decided)

- If the Nursery is full, collecting is rejected with a clear message. The session stays ready, the stored genes are kept, no coins
  are paid and the parents stay unavailable until the collection succeeds. The player can collect as soon as a slot is free.
- The offspring's birthday is always the session's end time, so a late-collected offspring can already be a juvenile or an adult.
  An adult can leave the Nursery immediately.
- Breeding sessions cannot be cancelled in V1, and there are no additional cooldowns.
- Community breeding is Milestone 10.

If a parent comes from a community breeding offer, the owning player's habitat arrangement stays unchanged. The community parent is
locked until the session's end time (`ends_at`) and is free again after that, even if the breeder has not collected the offspring
(section 14).

The Nursery must have space for the offspring before collection can finish.

The Nursery holds 3 Blobs (decided, `config/blobworld.php`).

## 7. Nursery

Newborn Blobs grow inside the Nursery.

Growth is based on the time elapsed since the Blob's birthday.

### Growth Stages

| Stage | Age | Visual size |
|---|---|---|
| Baby | Birth to 1 day | Adult size × 0.5 |
| Juvenile | 1 to 3 days | Adult size × 0.75 |
| Adult | 3 days or older | Adult size × 1.0 |

The age boundaries represent the proposed initial rules. They and the multipliers are configured in
`config/blobworld.php` (`growth`).

The visual size is calculated, never stored:

`visualSize = inheritedAdultSize × growthStageMultiplier`

The inherited adult size in the database is never changed. Age and stage come from the birthday and the
server clock (UTC), so a Blob grows up without any scheduled database update. A birthday in the future
(an unfinished breeding session) counts as a baby of age 0.

Example: an adult size of 1.6 shows as 0.8 for a baby, 1.2 for a juvenile and 1.6 for an adult.

### Nursery Page

The Nursery section on the Breeding page (`/breeding`, below the Breeding Box; `/nursery` redirects there) shows each Blob in the Nursery with its name, gender, growth stage, age, the
size it is drawn at and, for babies and juveniles, the time left until adulthood. Adults are marked
"Ready to move" and offer the move control. An empty Nursery shows a short empty state.

While the page is open it reloads the Blobs when the next growth stage is due, so the stage and size
change without a manual refresh.

### Adult Blobs

Once a Blob becomes an adult, the player can

- Move it into an available Blob Box
- Move it into the Open Field if space is available
- Release it

Adults become eligible for breeding according to the breeding rules.

### Breeding Eligibility (decided, implemented in Milestone 8)

The backend enforces all of these when a breeding session starts; the browser only mirrors them to disable choices.

- A valid pair is one male and one female Blob. Both must be adults (at least 3 days old).
- A Blob cannot breed with itself.
- A Blob can take part in only one active breeding session at a time.
- Released Blobs cannot breed.
- **Only Blobs placed in a Blob Box can breed** (decided after Milestone 8). Blobs in the Open Field or the Nursery cannot be
  selected, and neither can Blobs without a habitat. Players move adult Blobs from the Open Field or the Nursery to a free Blob Box
  first. The parent selection shows only eligible Blobs; if no eligible pair exists it explains that adult Blobs must be placed in
  Blob Boxes first.
- Both parents must belong to the player (community parents stay open, see section 14).
- **Relatives may breed in V1.** Siblings and parent-offspring pairs are allowed. Restrictions based on ancestry can be
  considered in a future version.

## 8. Releasing Blobs

Players can release adult Blobs.

Releasing a Blob permanently removes it from the player's active collection.

When a Blob is released, it gives the player one randomly selected fruit as a thank-you gift.

The fruit is added to the player's inventory.

The released Blob should remain identifiable in historical parent relationships so that descendants retain their ancestry.

### Release Rules (implemented in Milestone 7)

- Only the owner can release a Blob, and only an **adult** (3 days or older). Babies and juveniles cannot be released.
- A Blob in an active breeding session cannot be released. A Blob that is already released cannot be released again.
- The player confirms first. The dialog says the Blob leaves their habitats permanently and that they receive a random fruit.
- Releases are permanent: there is no undo. A page for released Blobs is not required in V1.
- Releasing frees the habitat slot. The Blob's row stays (`released_at` is set, `habitat_id` and `slot` are cleared), so its
  parent links and its children's ancestry are kept. Released Blobs no longer appear in any habitat or list.
- The fruit reward is chosen uniformly at random from the four fruits and added to the inventory in the **same database
  transaction** as the release. A repeated request is refused because the Blob is already released, so the reward is paid once.
- After a release the page shows which fruit was received, with a link to the inventory.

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
| Name | None of its own; the default name for its gender is shown (see Default Names) |
| Birthday | Scheduled breeding completion time |
| `colorModel` | Randomly selected from either parent |
| `colors` | Taken from the parent that supplied the color model, with a possible mutation |
| `gloomColors` | Taken from the parent that supplied the color model, with a possible mutation |
| `gender` | Male or female with equal probability |
| `meshModel` | Randomly selected from either parent |
| `meshMaterialModel` | Randomly selected from either parent |
| `motherId` | ID of the female parent |
| `fatherId` | ID of the male parent |
| `size` | Average parental size with a random variation of up to 10% (see Size Calculation) |

### Default Names

A newborn Blob has no name of its own. Until players can name Blobs, the game shows a default name
for its gender, in the language of the player who looks at it.

| Gender | English | German |
|---|---|---|
| Female | `Newborn female` | `Neugeborenes Weibchen` |
| Male | `Newborn male` | `Neugeborenes Männchen` |

The name is not stored in the database. A Blob without a name of its own stores no name, and the default is
looked up in the translation files whenever the Blob is displayed.

Whether players can rename their Blobs remains open.

### Color Mutations

Colors are stored as HEX strings (`#rrggbb`). Mutations are calculated in HSL.

**Chance.** Every inherited color has an independent 10% chance of mutating. Normal colors and Gloom
colors roll separately, and the colors of a Blob with several colors roll one by one.

**Mutation.** When a color mutates, it is converted from HEX to HSL and three independent shifts are
applied. Each shift is uniformly distributed:

| Component | Shift | Afterwards |
|---|---|---|
| Hue | between -36° and +36° | wrapped into [0, 360), so -10° becomes 350° |
| Saturation | between -10 and +10 percentage points | clamped to [0, 100] |
| Lightness | between -10 and +10 percentage points | clamped to [0, 100] |

The result is converted back to HEX. A color that does not mutate is passed on unchanged.

Notes

- Gray colors have no hue. They are treated as hue 0 (red), so a gray that gains saturation turns reddish.
- The chance and all ranges are configured in one place, `config/blobworld.php` under `genetics`.
- Fruit effects (Version 2) will build on the same HSL calculation.

### Size Calculation

Adult size is calculated from the average size of both parents.

```ts
const averageSize = (motherSize + fatherSize) / 2;
```

A random relative variation is then applied. It is uniformly distributed between -10% and +10%:

```ts
const offspringSize = averageSize * (1 + randomVariation); // randomVariation in [-0.10, +0.10)
```

The final result is clamped to the range `0.5` to `2.0` and rounded to three decimals.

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

The initial fruit catalog (decided in Milestone 7, see `docs/decisions.md` 3.8):

| Key | English | German | Placeholder color |
|---|---|---|---|
| `fruit_blue_moon` | Blue Moon Fruit | Blaumondfrucht | blue |
| `fruit_rainbow` | Rainbow Fruit | Regenbogenfrucht | pink |
| `fruit_black` | Black Fruit | Schwarze Frucht | black |
| `fruit_bright` | Bright Fruit | Helle Frucht | yellow |

Every fruit has the same chance (25%) of being the release reward (decided). Fruit purchases and any other way to get fruits remain open for later milestones. Fruit effects during breeding stay out of scope until Version 2.
The catalog is small on purpose; more fruits can be added later without changing the inventory.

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

The inventory page (`/inventory`) lists every item the player owns with its name, description, image (a colored
placeholder until images exist) and quantity. Identical items are one entry with a quantity, and an empty inventory
shows an empty state. Item definitions (`items`) are separate from what players own (`inventory_items`), and an
item category (currently only `fruit`) can be added without changing the structure.

## 12. Coins

Coins are the main in-game currency.

Players earn coins through breeding and achievements.

### Rewards

| Action | Reward |
|---|---:|
| Collect a completed breeding session | 10 coins |
| Unlock an achievement | To be decided |

Players can spend coins on additional Blob Boxes (V1), and later on fruits and potentially other items.


### Shop (implemented in Milestone 9)

The Shop page (`/shop`) shows the coin balance and the available products. In V1 the only product is an **additional Blob Box**.

- Every player starts with 3 Blob Boxes (free) and can buy up to **3 more**, so the maximum is 6 Blob Boxes.
- The price depends on how many extra boxes were already bought: **4th box 50 coins, 5th box 100 coins, 6th box 200 coins**.
- Prices and the purchase limit are configuration (`config/blobworld.php`, `shop.blob_box`).
- A purchase takes the coins and creates the new Blob Box in the same database transaction. The box is available at once, with the
  same capacity as the starter boxes (one Blob).
- The page shows the price, how many boxes were bought out of the limit, how many boxes the player owns, and why a purchase is not
  possible (not enough coins, or the limit is reached). The breeding reward stays 10 coins per collected offspring.
- Other products (for example fruits) can be added later without changing the shop structure. **Fruits are not sold yet**; their
  price and availability stay open.
Prices of other products remain open.

### Coin Ledger (implemented in Milestone 7)

Every player has a whole-number coin balance, shown in the navigation. It never goes below zero. Every change is recorded
in an append-only ledger with the amount (positive for a credit, negative for a debit), the balance afterwards, a reason
(`breeding_reward`, `achievement_reward`, `box_purchase`, `community_fee_paid`, `community_fee_received`) and a UTC timestamp. Only `CoinService` changes coins.
Milestone 7 provides the service only: the 10-coin breeding reward (Milestone 8) and purchases (Milestone 9) are not implemented.

## 13. Achievements

Achievements reward players for discovering new Blob characteristics.

Examples include

- Breed a Blob with a specific color
- Discover a particular Gloom color
- Breed a Blob with a specific surface material
- Reach a new generation
- Discover a rare color combination

Version 1 should begin with a small collection of achievements.

Achievement rewards (not used in V1) would be credited when the achievement is unlocked.

Version 1 achievements are unlocked once (see below). Whether future achievements can be completed more than once remains open.

### Implemented Achievements (Milestone 9)

Version 1 has exactly four achievements. They unlock automatically and each player can unlock each one **once**; the unlock date is stored.
They award no coins and no items in V1 (this answers "Which achievements award coins?" for V1: none).

| Achievement | Condition |
|---|---|
| Huge Blob | Breed a Blob whose inherited adult size is 2.0 |
| Small Blob | Breed a Blob whose inherited adult size is 0.5 |
| First Breed | Successfully breed and collect the first offspring |
| Masterbreeder | Successfully breed and collect 100 offspring (progress is shown, for example 42 / 100) |

- **"Offspring" are collected breeding sessions.** An uncollected, running or cancelled session counts for nothing, and starter
  Blobs are not bred Blobs. Releasing an offspring changes nothing: it still counts, and unlocked achievements stay unlocked.
- **Size comparison:** the *inherited adult size* (`genes.size`, never the current growth stage) is compared with the limits of the
  size range. Sizes are rounded to 3 decimals *after* being clamped to 0.5 to 2.0, so a Blob that reaches a limit has exactly that
  size. Huge Blob is `size >= 2.0` and Small Blob is `size <= 0.5` (the limits come from `blobworld.size`; a value beyond a limit
  cannot occur). A size of 1.999 or 0.501 does not count.
- Offspring collected before the achievements existed count as well: progress is derived from the existing breeding records, and
  achievements are evaluated after every collection and when the Achievements page is opened.
- The player sees a notification on the page they land on after collecting, and the Achievements page (`/achievements`) lists every
  achievement with its icon (a placeholder emoji), locked or unlocked state, unlock date and progress.

## 14. Community Breeding Offers

Players can offer their adult Blobs for community breeding.

Each player may publish up to three breeding offers at a time.

Other players can select an eligible offer when choosing a breeding partner.

The offered Blob remains owned by its original player.

### Rules (decided in Milestone 10, see `docs/decisions.md` section 17)

- **Who can be offered.** Adult Blobs in a Blob Box that could breed right now. The owner sets a **fee of 1 to 100 coins**. A Blob has
  at most one live offer.
- **Reserved.** An offered Blob cannot be moved or released until the offer is withdrawn. The owner can still breed it themselves
  whenever it is available.
- **One session per Blob.** A Blob takes part in one breeding session at a time, whoever started it. A community parent is locked from
  the start of the session until its end time, then it is free again, even if the breeder has not collected the offspring. The
  breeder's own parent stays locked until collection.
- **Using an offer.** The breeder combines one of their own eligible Blobs (opposite gender) with the offered Blob. Players cannot use
  their own offers. The offspring belongs to the breeder.
- **Payment.** The breeder pays the fee to the owner when the session starts (both ledgers record it) and needs enough coins. The breeder
  still earns the normal 10 coins at collection; the owner gets no additional reward. Fees are not refunded.
- **Lifecycle.** An offer stays active and reusable until its owner withdraws it; there is no expiry in V1. Withdrawing is allowed at
  any time, including during a session, which stays valid.
- **Visibility.** The list shows the owner's public display name (never an email), filters for gender, owner name and the minimum number
  of community breeds, and 20 offers per page. Each card shows whether the Blob is available or breeding, and when it is free again.
- **Statistics.** Every Blob shows *personal breeds* (sessions its owner started with it), *community breeds* (sessions other players
  started with it) and the total. They are counted from the breeding sessions when a session starts and are kept after a release.

### Still open

- Anti-abuse measures (reporting, rate limits) and offer expiry.
- Editing the fee of a live offer (for now: withdraw and publish again).

## 15. Pages and Navigation

### Landing Page

The public entry page introduces Blobworld.

It includes the login interface.

### Blob Boxes

Displays the player's individual Blob Boxes.

Players can inspect their Blobs and switch between normal and Gloom lighting.

### Breeding (Breeding Box and Nursery)

Displays the Breeding Box, active breeding sessions and growing offspring.

Players can select parents, view the timer, collect completed sessions and manage adult Blobs.

Breeding and the Nursery share one page (`/breeding`) with one navigation link, "Breeding". The Breeding Box (parent selection,
running session with timer and curtain, collecting) is always above the Nursery (all Nursery Blobs with growth stage, age and time until
adulthood; adults can move to a free Blob Box or the Open Field, or be released).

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
- Can players rename Blobs?
- (Decided) A full Nursery rejects collection with a message and keeps the session ready; see `docs/decisions.md` section 13.
- (Decided) Sessions cannot be cancelled in V1; there are no extra cooldowns in V1.

### Genetics

- How are multiple colors inherited when gradients become available? (For now all colors travel with the
  color model and mutate one by one; see `docs/decisions.md` 3.7.)
- What is the maximum number of colors per model?
- Can future mutations change body shapes or surface materials?

Decided in Milestone 5: colors are stored as HEX and mutated in HSL; normal and Gloom colors mutate
independently; size variation is uniformly distributed.

### Economy

- (Decided) Blob Box prices are 50, 100 and 200 coins, see the Shop section.
- How much do fruits cost?

### Community

- (Decided) Offers cost the breeder the fee set by the owner (1 to 100 coins); the owner receives the fee and nothing more.
- (Decided) A Blob is in one breeding session at a time; a community parent is free again when the timer ends.

### Visual Design

- What is the final visual style of the Blob habitats?
- How strong should the Gloom glow appear?
- Which animations should Blobs support?
- How should growth stages affect their appearance besides size? (Milestone 6 changes only the size.)