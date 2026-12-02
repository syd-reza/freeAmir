# Desktop (NativePHP) release cycle

MotoLavazem ships two ways from one code base: a web application (GitLab `JPE/FreeAmir`, deployed
with Envoy) and a Windows/macOS/Linux desktop application built with
[`nativephp/desktop`](https://nativephp.com). This document describes the desktop release cycle
as it works today, so a release can be repeated without reverse-engineering the workflow file.

Nothing here changes the code: the desktop target is already part of `composer.json`
(`nativephp/desktop`), `config/nativephp.php` and `.github/workflows/build-desktop-windows.yml`.

## 1. What "desktop" means in this repository

| Piece | Location | Purpose |
| --- | --- | --- |
| Electron shell | `nativephp/electron/` (copied by `native:install`) | Window, menu, auto-updater, packaging via electron-builder |
| Laravel side | `app/Providers/NativeAppServiceProvider.php` | Boots the app, opens the window, runs `migrate` + first-run `db:seed` |
| Config | `config/nativephp.php` | `app_id` (`ir.freeamir.app`), version, author, copyright, updater keys |
| Build entry point | `php artisan native:build win` | Produces the installer under `nativephp/electron/dist/` |

The desktop build runs the same Laravel code against a local **SQLite** database, so every
migration must stay SQLite compatible (see the enum-column and decimal-column migrations, which
convert SQLite tables by rebuilding them).

`NativeAppServiceProvider::boot()` runs `php artisan migrate --force` and seeds the database when
`configs.seeded` is not set. Consequences:

- The default `DatabaseSeeder` chain must not use dev-only packages. It currently uses none
  (`fakerphp/faker` is only used by factories and demo seeders, which is why it stays in
  `require` — a `--no-dev` desktop build still ships seeders).
- A migration that fails on SQLite breaks the **first launch**, not just a test run. Test on
  SQLite before tagging a release.

## 2. Versioning

- `APP_VERSION` (`config('nativephp.version')`) is the desktop app version.
- `.github/workflows/build-desktop-windows.yml` derives it automatically:
  - tag `v1.4.2` → version `1.4.2`
  - any other branch → `YYYY.MM.DD` (a date-stamped development build)
- The same value is embedded in the installer name and used by the auto-updater
  (`NATIVEPHP_UPDATER_ENABLED=true`, provider `github`), so **never reuse a version number**.

## 3. Release cycle

1. **Freeze `main`** — the workflow builds on every push to `main` and on every `v*` tag.
2. **Run the suite and Pint** (same checks as the GitLab job):
   ```bash
   sail artisan test --colors=never
   sail pint --test
   ```
3. **Verify the SQLite path**, because the desktop app uses SQLite:
   ```bash
   DB_CONNECTION=sqlite sail artisan migrate:fresh --seed
   ```
   and start the app once with `sail composer native:dev` to confirm the window boots, migrations
   run and the seeder completes.
4. **Bump the version** by tagging: `git tag v1.5.0 && git push origin v1.5.0`.
5. GitHub Actions `Build Windows Desktop App` then:
   - installs PHP 8.3 with `sqlite3`, `pdo_sqlite`, `intl`, `gd`, `zip`
   - `composer install --no-dev --optimize-autoloader`
   - builds the Electron plugin (`npm ci && npm run plugin:build` in `nativephp/electron`)
   - builds frontend assets (`npm run build`)
   - runs `php artisan native:build win` with `APP_VERSION` from the tag
   - uploads `nativephp/electron/dist/**` as the `freeamir-windows` artifact
6. **Publish**: download the artifact, smoke-test the installer on a clean Windows VM (fresh
   `%APPDATA%`), then attach it to the GitHub Release for the tag. The commented-out
   `softprops/action-gh-release` step in the workflow can do this automatically once signing is
   sorted out.
7. **Announce** the release with the version, the installer name and the notes for accountants
   (migration behaviour, changed reports).

### Signing and SmartScreen

The installer is currently **unsigned**. Windows SmartScreen will warn on first run. Before a
public release either buy an Authenticode certificate and add the signing step to the workflow, or
document the "More info → Run anyway" step in the release notes. macOS builds need
`NATIVEPHP_APPLE_ID`/`NATIVEPHP_APPLE_ID_PASS` (already stripped from the packaged env) and a
notarisation step, which this repository does not have yet.

## 4. What a release must never do

- Ship a `.env` with real production credentials (the desktop app cleans `*_SECRET`, `AWS_*`,
  `GITHUB_*`, updater keys — keep that list intact).
- Change `app_id` (`ir.freeamir.app`): the updater and the local data directory are keyed on it.
- Bundle `node_modules/`, `vendor/` sources or test fixtures into the installer.
- Skip the SQLite migration check: a failing migration means the app cannot start for every user.

## 5. Known gaps (recorded, not fixed here)

- No code signing / notarisation.
- No automated smoke test of the built installer (the workflow only uploads it).
- The macOS and Linux builds are not produced by CI at all.
- `nativephp/` is committed to this repository, which couples the desktop release to web releases.

## 6. Proposal: split the desktop app into its own repository

**Not executed.** This is a written proposal only; it needs an explicit decision from the
maintainers before anything moves.

### Option A — keep it in this repository (status quo)

*Pros*

- One version of the accounting logic; the desktop app can never lag behind the web app.
- A single `composer install`, one test suite, one Pint run.
- Reviewers see migrations and desktop code together, which matters because SQLite compatibility
  is a desktop-only requirement.

*Cons*

- Every web merge triggers a Windows build, and every desktop-only change touches the web repo's
  history.
- The repository keeps Electron sources, `node_modules` tooling and ~50 MB of build tooling for a
  target most contributors never run.
- Desktop release tags and web release tags are mixed.

### Option B — separate `freeamir-desktop` repository, app code consumed as a Composer package

*Pros*

- Web and desktop can be released on independent schedules.
- Desktop CI (Windows runners, signing, notarisation) lives next to the desktop code.
- Smaller checkout for web contributors.

*Cons*

- The Laravel application has to become a distributable package, or the desktop repo has to
  `composer require jooyeshgar/free-amir` and mirror the `app/`, `resources/`, `database/` and
  `routes/` trees — a large, error-prone restructuring for a project whose business logic is still
  moving fast.
- Two release pipelines, two dependency upgrade paths, and a real risk of desktop builds running
  older migrations against newer local databases.
- Cross-repository changes (a migration that must work on SQLite) need matching pull requests.
- Tests would have to run twice, or the desktop repo would ship untested code.

### Recommendation

Stay with **Option A** until the application layer is stable and the desktop target is used by
more than a handful of installations. If decoupling is still wanted later, the cheapest first step
is *not* a new repository but moving the Electron tooling into a `native/` workspace with its own
CI job and tag namespace (`desktop-v*`), which removes the tag confusion without splitting the
code base.
