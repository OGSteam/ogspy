# OGSpy Mod Development Workflow

## Scope

Use this workflow for every module directory currently present in this OGSpy checkout:

`attaques`, `autoupdate`, `bthof`, `cdr`, `expedition`, `flottes`, `graviton`, `ogscalc`, `oversight`, `production`, `quimsonde`, `recycleurs`, `superapix`, `varally`, and `xtense`.

Module ownership and release handling can differ. Do not assume that every module has a separate upstream repository or is packaged in the same way.

## Keep Repositories Separate

The OGSpy root `.gitignore` ignores `mod/*` (except `mod/.htaccess`). A module checkout under `mod/<name>` is therefore available for local integration without being added to the OGSpy Git repository. Confirm repository boundaries before editing or committing:

```powershell
git status --short --branch
git -C mod/<name> status --short --branch
git check-ignore -v mod/<name>
```

For a module with its own upstream repository, make module changes in that repository:

```powershell
git clone https://github.com/<owner>/<module>.git mod/<name>
git -C mod/<name> switch -c <topic-branch>
```

If `mod/<name>` already contains files, do not clone over it. Clone to a sibling directory, inspect the existing files, and copy or link the module into the ignored integration path without overwriting user work.

Commit and open the module PR from the module repository, using Conventional Commits. Do not stage module files from the OGSpy root or add the module as a submodule unless the project explicitly changes this repository policy.

## Identify Ownership First

Before changing a module, establish its source of truth from its README, Git metadata, release instructions, or maintainers. If ownership is unclear, ask before creating a new repository or pushing changes. Keep module-specific agent instructions in that module's upstream repository; keep shared rules here so the same policy is not duplicated across every module.

## Mod Manifest

A distributed mod must provide exactly one manifest: `composer.json` with `extra.ogspy`, or the legacy `version.txt`. Never ship both files in the same mod. Composer can use `composer.json` for PHP dependencies and development scripts; OGSpy reads `extra.ogspy` directly and does not run Composer to install a mod. The mod version must be explicit in the distributed manifest.

```json
{
  "name": "ogsteam/mod-autoupdate",
  "version": "3.2.10",
  "extra": {
    "ogspy": {
      "title": "autoupdate",
      "menu": "AutoUpdate",
      "action": "autoupdate",
      "root": "autoupdate",
      "link": "autoupdate.php",
      "active": true,
      "admin_only": true,
      "requires_ogspy": "4.1.0"
    }
  }
}
```

The mod version is the required top-level Composer `version` string, beside `name`; do not repeat it in `extra.ogspy`. All eight `extra.ogspy` fields are required. The six text fields must be nonempty strings. `active` and `admin_only` accept booleans or `0`/`1`; `active` supplies the initial state, while the database remains authoritative after installation. `root` must match the mod's directory name. `link` must be the name of an existing file in that directory, without a path. `requires_ogspy` is a minimum version checked with PHP's `version_compare`, not a Composer version constraint. Keep it consistent with any `ogsteam/ogspy` requirement in Composer's `require` section.

OGSpy reads `version.txt` only when there is no `composer.json`. A mod using the new format must remove `version.txt` and provide valid `extra.ogspy` metadata. Malformed JSON or invalid metadata makes OGSpy reject the mod. Existing `version.txt`-only mods continue to work. A Composer-only mod must require OGSpy 4.1.0 or newer; older OGSpy releases cannot install it. Include `obsolete.list` containing `version.txt` so AutoUpdate removes the old file before installing the new archive.

## Local Integration

Use the ignored `mod/<name>` directory to test a module with a local OGSpy checkout. Check the module's `install.php`, `update.php`, and `uninstall.php` behavior when present, and verify any OGSpy hooks or data exchange that the module uses. Keep local database credentials and generated configuration out of commits.

If a change also requires an OGSpy core/API change, keep the core and module changes in their respective repositories and PRs. Link the related PRs and state the order required for deployment.

Mods that read, write, move, or delete planets, moons, or other spatial objects must follow the [astro object contract](astro-object-contract.md). In particular, stored relations use OGSpy internal IDs, coordinates belong to `game_position`, and object removal must use the core cleanup operation.

When testing Xtense debris imports, first apply OGSpy migration `20261130001`. Xtense stores one observation per galaxy, system, and position, including position 16. Only complete snapshots (debris data for all 16 positions) replace the stored observations. An explicit zero clears a resource; a missing deuterium amount remains unknown.

In the Galaxy view and for matching positions in Search, only positions with resources show a debris icon. Hover over it to see the recorded amounts and observation time. Debris does not affect which positions match a search.

## Release Packaging

The release workflow currently checks out `ogsteam/mod-xtense` and `ogsteam/mod-autoupdate` into `mod/xtense` and `mod/autoupdate` from their `master` branches. Develop changes in those upstream repositories and let the packaging workflow fetch them; do not commit local snapshots into OGSpy. For other modules, verify their current packaging and distribution policy before assuming they are included in an OGSpy release.

Before a release that depends on `extra.ogspy`, merge compatible AutoUpdate and Xtense changes into their upstream `master` branches. The OGSpy package keeps mod `composer.json` files and rejects a packaged mod that has both manifest files or neither. Test discovery, installation, update, and legacy `version.txt` support from the resulting package. Release an AutoUpdate bridge that reads both formats while still shipping only `version.txt` before switching AutoUpdate itself to Composer-only; otherwise installations on OGSpy 4.0.x cannot upgrade AutoUpdate and OGSpy in sequence.
