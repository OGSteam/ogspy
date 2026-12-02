# Astro Object Contract for Mods

## Purpose and rollout

This document defines the database contract between OGSpy core and mods that import, read, update, or remove spatial objects. It applies to the generic astro object model introduced for issue #640.

Schema, core, and mod changes that alter this contract must be released together. A mod must not assume that a schema migration is available merely because its own code has been published. State the required OGSpy database version in the mod PR and release notes.

## Identity and position

`game_astro_object.id` is the OGSpy internal identity. Use it for every relation stored inside OGSpy, including espionage reports, combat reports, fleets, defenses, lifeform data, and specialized object tables. It is an implementation detail and must not be sent back to OGame or exposed as an OGame object identifier.

`game_astro_object.external_id` is the identifier supplied by OGame:

- it may be `NULL` for local or externally unidentified objects;
- a positive value identifies the same OGame object across observations and coordinate changes;
- it must never be used as a foreign key to an OGSpy game table;
- callbacks that historically expose OGame IDs continue to expose `external_id`, not the internal `id`.

`game_position` owns coordinates. Resolve it with an idempotent insert before writing an object:

```sql
INSERT INTO game_position (galaxy, system, row)
VALUES (?, ?, ?)
ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id);
```

An object references the resolved `game_position.id`. Do not copy galaxy, system, or row onto another object table. The unique `(position_id, type)` key permits different object types at the same coordinates while preventing two current occupants of the same type.

## Object types

Types are lowercase stable identifiers. Core currently assigns special behavior to:

- `planet`
- `moon`

Mods may introduce another type only when its ownership, observation, deletion, and display behavior are documented. Do not overload `planet` or `moon` for debris. Debris observations remain in `game_debris_field` because they can exist at an empty position, include position 16, and follow snapshot semantics.

Temporary type values used inside an import transaction to free unique keys must not be committed or observed outside that transaction.

## Resolving and writing an object

All identity changes must run in a transaction. Lock both possible identities before choosing the target row:

1. Resolve and lock the row matching `external_id`, when the observation has one.
2. Resolve and lock the current `(position_id, type)` occupant.
3. If both references identify the same row, update it in place.
4. If `external_id` exists at another position, move that internal row. Preserve its internal `id` and all relations.
5. If the destination contains a different object, remove that occupant through the core cleanup API before assigning the destination.
6. If no external identity exists, allocate a new internal row.

A complete snapshot may remove absent `planet` and `moon` objects. A partial payload must never be interpreted as proof that an unmentioned object disappeared.

Older espionage observations may be archived against a known internal object, but must not overwrite newer identity, ownership, or position data. When an older report references an unknown external ID and conflicts with a newer occupant, reject the identity update.

Do not derive moon IDs from planet IDs and do not assume any ordering or numeric distance between related internal IDs.

## Specialized data

The generic table contains only shared identity and observation metadata. Planet- and moon-specific constructible data belongs to `game_astro_object_building`, keyed by `astro_object_id`.

Mods writing an overview, building, resource-setting, or booster observation must:

- resolve the internal object first;
- upsert the specialized row with that internal ID;
- update only fields actually present in a partial payload;
- use explicit zero to clear a known value;
- keep identity and specialized writes in the same transaction.

Defense, fleet, lifeform, espionage, and combat tables continue to reference the same internal object ID. A generic object type that has no constructible data does not require a `game_astro_object_building` row.

## Deletion

Do not issue a direct `DELETE` against `game_astro_object`. Use the core astro object cleanup operation so dependent data is removed consistently.

Deleting an object removes its empire and lifeform data, espionage reports and favorites. A combat report is removed as a whole when the deleted object is its target or a round participant; retaining a partial combat report is not supported. A position is removed only after its last object disappears.

Mods performing snapshot reconciliation must collect stale internal IDs and pass them to the cleanup operation inside the import transaction.

## Read contract

- Join coordinates through `game_position`.
- Join specialized constructible data through `game_astro_object_building.astro_object_id`.
- Filter by explicit object type when a query expects planet or moon semantics.
- Aggregate a moon with its planet by shared `position_id`, not by external or internal ID arithmetic.
- Treat `external_id IS NULL` as valid.
- Do not assume every position has a planet or every generic object has a specialized row.

## Compatibility checklist

Before merging a mod change:

- search for direct reads or writes of galaxy, system, row, building, or production columns on `game_astro_object`;
- search for direct deletion of `game_astro_object`;
- verify that stored relations use the internal ID;
- test a reimport, move, planet swap, replacement occupant, planet with moon, moon-only update, partial payload, and older espionage report;
- test deletion with dependent espionage, combat, fleet, defense, and lifeform rows;
- link the core and mod PRs and document the deployment order.

