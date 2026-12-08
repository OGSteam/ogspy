# Astro object rollout

This checklist coordinates the schema, cleanup API, documentation, and mod changes for issue #640. The changes must be released together: publishing the core migration without compatible importers and readers would break mod queries.

## Core pull requests

- [OGSteam/ogspy#654](https://github.com/OGSteam/ogspy/pull/654): move constructible data to `game_astro_object_building`.
- [OGSteam/ogspy#655](https://github.com/OGSteam/ogspy/pull/655): centralize dependent-data cleanup.
- [OGSteam/ogspy#656](https://github.com/OGSteam/ogspy/pull/656): document the mod contract.

PRs #654 and #655 both change the astro-object model. Rebase the second PR after the first is merged and rerun the migration and deletion integration suites.

## Mod pull requests

- [OGSteam/mod-xtense#83](https://github.com/OGSteam/mod-xtense/pull/83)
- [OGSteam/mod-attaques#35](https://github.com/OGSteam/mod-attaques/pull/35)
- [OGSteam/mod-expedition#27](https://github.com/OGSteam/mod-expedition/pull/27)
- [OGSteam/mod-recycleurs#21](https://github.com/OGSteam/mod-recycleurs/pull/21)
- [OGSteam/mod-quimsonde#21](https://github.com/OGSteam/mod-quimsonde/pull/21)
- [OGSteam/mod-ogscalc#23](https://github.com/OGSteam/mod-ogscalc/pull/23)
- [OGSteam/mod-bthof#6](https://github.com/OGSteam/mod-bthof/pull/6)
- [OGSteam/mod-production#22](https://github.com/OGSteam/mod-production/pull/22)
- [OGSteam/mod-flottes#15](https://github.com/OGSteam/mod-flottes/pull/15)

## Merge and release order

1. Review and merge the core schema and cleanup changes, resolving their shared model changes.
2. Run core unit tests and MariaDB integration tests on the combined core branch.
3. Merge the mod contract documentation.
4. Update each mod PR against the combined core contract and merge it into the mod's release branch.
5. Build a development release containing the new core and compatible mod versions.
6. Test fresh installation, upgrade and rollback, Xtense imports, object moves and swaps, stale snapshot deletion, and the affected mod screens.
7. Close issue #640 only after the coordinated development release passes those checks.

Do not deploy PR #654 by itself, and do not close issue #640 merely because all implementation PRs are open.
