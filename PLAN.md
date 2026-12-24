# PLAN: Drupal 11 / PHP 8.4 upgrade for `yse_menu_plugins`

> Generated 2026-12-24 from the scans in the workspace's `INPROGRESS/scans/yse_menu_plugins/` (phpstan level 2 + deprecations, phpcs Drupal/DrupalPractice/PHPCompatibility, rector dry-run, PHP 8.4 lint, Composer resolution and a Kernel install/uninstall smoke test on Drupal 11.5.1; 10.6.24 results are kept for reference only). **Target: Drupal `^11.5` only, released as `v3.0.0`.** This file is a plan only. No code was changed. Overall programme: `INPROGRESS/D11 UPGRADE TRACKER.md`.

## 1. Summary

- **What it does:** Plugins for menus
- **Size:** ~231 lines of PHP (excluding tests) → **S**
- **Risk:** Low
- **Execution wave:** Wave 2 (small, core-only)
- **Do this before yse_canopy**, which depends on it.

## 2. Current state

| Item | Value |
|---|---|
| `core_version_requirement` | `^9 || ^10` |
| info.yml `version:` | `(none)` (becomes `v3.0.0`) |
| Latest git tag | `v1.2` |
| composer.json `require` | `{}` |
| info.yml dependencies | (none) |
| Composer resolve on D11.5 | resolves |
| Composer resolve on D10.6 (reference only) | resolves |
| Install smoke `yse_menu_plugins` D11.5 / D10.6 (reference) | **pass** / pass |
| Uncommitted in working tree | `?? README.md` (not touched; not in the d11 commit) |

## 3. Target

- `core_version_requirement: ^11.5`
- PHP 8.3 and 8.4: no deprecations under `php -l` / PHPCompatibility `testVersion 8.3-`
- phpstan level 2 with deprecation rules: **0 errors** (other than justified ignores)
- phpcs `Drupal,DrupalPractice`: **0 errors**; remaining warnings listed and justified
- info.yml `version: v3.0.0`; released as tag `v3.0.0`
- Installs and uninstalls cleanly on D11.5; existing tests pass
- Drupal 10 is **out of scope**: no `DeprecationHelper` BC wrappers; call the D11 APIs directly
- Hooks may stay procedural; converting to `#[Hook]` classes is optional and not required for 3.0.0

## 4. Blockers

- None found. All dependencies resolve on D11.5, and the module installs on it.

## 5. Required changes

### 5.1 `info.yml` and `composer.json`

- [ ] `core_version_requirement: ^11.5`
- [ ] `version: v3.0.0` (set by hand; replaces the tagbump step)
- [ ] Declare `drupal:path_alias` (the menu link plugin injects `path_alias.manager`).
- [ ] composer.json `require`: `"drupal/core": "^11.5"`; `"php": ">=8.3"`
- [ ] composer.json currently has an empty `require`, so add the entries above (the type stays `drupal-custom-module`).

### 5.2 Deprecations (Drupal core / contrib)

phpstan reports no deprecated API usage.

### 5.3 PHP 8.4

No PHP 8.4 deprecations found by `php -l` (8.4.29), phpstan or PHPCompatibility.

### 5.4 Repo-specific fixes (manual)

- [ ] `AliasLookupMenuLink::__construct()` passes 5 args to `MenuLinkDefault::__construct()`, which takes 4 (src/Plugin/Menu/AliasLookupMenuLink.php:24). Drop `$alias_manager` from the parent call and remove the redundant property re-assignments.
- [ ] Uncommitted `README.md` is present; leave it to the user (not part of the d11 commit).

### 5.5 Other phpstan findings

Total **3** at level 2: 0 deprecation, 0 PHP 8.4, 1 unknown class/function or wrong arg count, 0 type-narrowing (undefined method/property on an interface, possibly undefined variable), 2 DI style (`\Drupal` in classes, `new static`), 0 other.

Unknown class/function or wrong argument count (fix all of these):

```
src/Plugin/Menu/AliasLookupMenuLink.php:24:Method Drupal\Core\Menu\MenuLinkDefault::__construct() invoked with 5 parameters, 4 required. [identifier=arguments.count]
```

- [ ] Fix type-narrowing findings with `instanceof` guards or `@var` tags; don't widen signatures.
- [ ] DI-style findings (`\Drupal` calls in classes, `new static()`): inject services where cheap, otherwise accept and list in `phpstan.neon` ignoreErrors with a reason.

### 5.6 Coding standards (phpcs)

**64 errors, 10 warnings**; phpcbf can fix **55** automatically. Top sniffs:

| Count | Sniff |
|---:|---|
| 11 | `Drupal.Commenting.InlineComment.NoSpaceBefore` |
| 11 | `Drupal.Commenting.FunctionComment.Missing` |
| 8 | `Drupal.Commenting.InlineComment.InvalidEndChar` |
| 7 | `Drupal.Commenting.InlineComment.NotCapital` |
| 6 | `Drupal.Commenting.VariableComment.Missing` |
| 4 | `Drupal.Files.LineLength.TooLong` |
| 3 | `Squiz.WhiteSpace.FunctionSpacing.After` |
| 3 | `Drupal.Files.TxtFileLineLength.TooLong` |
| 3 | `Drupal.Commenting.InlineComment.WrongStyle` |
| 2 | `VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable` |

- [ ] Run `phpcbf` first, then fix the rest by hand.
- [ ] `Drupal.InfoFiles.AutoAddedKeys.Version` (if reported) is an **accepted exception**: the `version:` key is kept on purpose (`v3.0.0` now; `tagbump.sh` uses it for later patch releases).
- [ ] `Drupal.Files.TxtFileLineLength` hits in `.md` files are low priority; wrap README/docs at 80 chars when convenient.

### 5.7 Rector (dry run)

No changes proposed.

## 6. Verification

Run from the harness root (`~/d11-harness`); the shared configs live in the workspace's `INPROGRESS/qa/`.

```bash
/workspace/INPROGRESS/qa/scan.sh yse_menu_plugins     # re-runs lint, phpstan, phpcs, rector into INPROGRESS/scans/yse_menu_plugins/
/opt/qa/stan/vendor/bin/phpstan analyse -c /workspace/INPROGRESS/qa/phpstan.neon --autoload-file vendor/autoload.php web/modules/custom/yse_menu_plugins
/opt/qa/coder/vendor/bin/phpcs --standard=/workspace/INPROGRESS/qa/phpcs.xml /workspace/yse_menu_plugins
SMOKE_MODULES=yse_menu_plugins vendor/bin/phpunit -c phpunit.xml web/modules/smoke_harness/tests
```

- [ ] phpstan: 0 errors; phpcs: 0 errors; `php -l` clean on 8.4
- [ ] Composer resolves `slattery/yse_menu_plugins:dev-d11` in the D11 harness
- [ ] Smoke install/uninstall passes on D11.5
- [ ] Manual check: Place a menu using an alias-lookup menu link plugin and confirm the link resolves to the aliased path.

Harness caveat: the container's SQLite is 3.40.1, below D11's 3.45 minimum, so the D11 harness has a **harness-only** patch to `SQLITE_MINIMUM_VERSION`. Do the final manual check on a real D11 site (MySQL/MariaDB).

## 7. Release

1. Do the code changes above on this `d11` branch (this PLAN.md is its first commit), including `version: v3.0.0` in info.yml.
2. From the host: `git push -u origin d11`, open a PR against `main`, review, and merge.
3. **Do not run `tagbump.sh` for this release** (it only bumps the patch number). Tag by hand on `main` after the merge: `git tag -a v3.0.0 -m "version v3.0.0: Drupal ^11.5" && git push origin v3.0.0`.
4. `tagbump.sh` resumes for later fixes (`v3.0.0` → `v3.0.1`, …). Sites still on Drupal 10 must stay on the v1.2 line.
5. Then update `yse_canopy` to require `v3.0.0`.
