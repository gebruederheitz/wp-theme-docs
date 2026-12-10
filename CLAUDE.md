# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

`gebruederheitz/wp-theme-docs` is a Composer **library** (not a plugin or theme) that WordPress themes and plugins use to add admin pages, most notably a "Theme-Help" documentation page under Appearance. Root namespace: `Gebruederheitz\Wordpress\AdminPage\` → `src/`. The README is the user-facing API documentation and holds the migration guides between major versions. Some README examples still use the pre-v2 namespace `Gebruederheitz\Wordpress\Documentation\…`; the code is authoritative.

## Commands

Tooling runs through [go-task](https://taskfile.dev) (`Taskfile.yaml`). Node and PHP versions are pinned in `.tool-versions` (asdf). `.ddev/config.yaml` repeats both (`php_version`, `nodejs_version`) and moves with it.

```bash
task install    # composer install + npm install
task test       # php -l on src/, templates/, tests/, then the unit and the integration suite
task lint       # prettier check on src/ and tests/ + phpstan
task prettier   # prettier --write on src/ and tests/
task release    # lint, then release-it (see Releases)
task ci:test    # what CI runs per row: syntax check + both suites, no install step
task ci:lint    # what CI runs for lint: prettier check + phpstan, no install step
composer lint   # phpstan only (level 9, WordPress extension, deprecation rules, config in .phpstan.neon)
vendor/bin/phpunit --testsuite integration               # one suite
vendor/bin/phpunit --filter AdminPageTest                 # one test class
vendor/bin/phpunit --filter testRendersTitleTableOfContentsAndEverySection  # one test method
```

CI (`.github/workflows/test.yml`) only calls the shared workflows `php-library-test` and `php-library-lint` from [gebruederheitz/actions](https://github.com/gebruederheitz/actions) (`@v1`; their README documents the inputs and the task contract). They install the dependencies, set up each row and run `task ci:test` / `task ci:lint`, which share their commands with `test` / `lint` but never install or update anything, so a row's WordPress stays switched. The test workflow runs every PHP line in its `php-versions` default (the lines PHP still supports), each against every WordPress version in the caller's `wordpress-versions` (default: the locked one); lint runs on the versions in `.tool-versions`. Branch protection would require `test / Result` and `lint / Lint`, not the rows, whose names change with the PHP list.

The caller's `wordpress-versions` holds `locked` and the oldest WordPress version supported. The minimum is enforced for consumers by the `conflict` entries in `composer.json` (johnpbloch and Roots core packages) and tested by that `wordpress-versions` entry: change that entry, the `conflict` entries, the `require-dev` floors of both packages and the README together. The lock follows the latest WordPress release: `require-dev` has no upper bound, and Dependabot opens one pull request per release for `johnpbloch/wordpress-core` and `johnpbloch/wordpress` together. Both are required directly, because wpstarter's `johnpbloch/wordpress` pins the core to its own version and Dependabot only updates direct dependencies.

The DDEV WordPress install (see below) is for manual end-to-end checks.

Prettier with `@prettier/plugin-php` (config `.prettierrc`; the Node tooling, `package.json`, lives in the repository root) covers `src/` and `tests/`, not `templates/`. PHPStan (`.phpstan.neon`) analyses `src/`, `templates/` (which call WordPress directly, so deprecated API shows up there) and `tests/`; templates declare their `$args` in a `@var` docblock. At level 9, values typed `mixed` (filter results, globals) are narrowed before use, not cast or ignored; public methods that lack a native return type get it as PHPDoc only, because adding a native one would break subclasses that override them.

## PHP versions

Two PHP versions matter, and the lock is resolved for the first:

- **Minimum supported** (what consumers may run): `require.php` in `composer.json`, the single source; prettier reads it via `phpVersion: composer`. Library code in `src/` and `templates/` must not use language features newer than this minimum.
- **Development**: `.tool-versions` and `php_version` in `.ddev/config.yaml`, which move together. It may be newer than the minimum, so code that runs locally is not proof that it runs on the minimum.
- **Lockfile platform**: `config.platform.php` in `composer.json` matches `require.php`, so the locked dependencies install on every line in the CI matrix. The shared test workflow warns when `require.php` doesn't start at its oldest tested line; raising the minimum means changing `require.php` and `config.platform.php` together, then re-locking.

Don't copy version numbers into docs or configs; point to these files.

## Architecture

Everything is wired through WordPress filter hooks; there is no central registry object.

- **WordPress calls** in `src/` go through the `Helper\WordPress` wrapper (see Tests); templates call WordPress directly, but only to output values. Logic such as checking a filter result belongs in a public method in `src/` that the template calls (as with `AdminPage::getPageStyles()`), where the unit suite covers it. Filter results are checked with `Helper\FilterResult` (`@internal`), which throws an `UnexpectedValueException` naming the hook when a callback returns the wrong type.
- **`AdminPage`** registers a submenu page on `admin_menu`. Its sections are the result of `apply_filters('ghwp_filter_sections_{menuSlug}', [])` (`getSectionsHook()`). `addSection()` / `addSections()` just `add_filter` the section's `onPageSections()` callback onto that hook, so sections can also be added from anywhere with a plain `add_filter`.
- **`DocumentationMenu`** is a preconfigured `AdminPage` (slug `ghwp-help`, under `themes.php`) with a different constructor signature. The inherited static `AdminPage::factory()` returns a plain `AdminPage`, not a `DocumentationMenu`.
- **Sections** implement `AdminPageSectionInterface`. `AbstractAdminPageSection` provides the template mechanics: `render()` calls `load_template()` with `$args = [$page, $section]`, using `getOverridePath()` if `locate_template()` finds it in the active theme, else `getDefaultPartial()` (a file in `templates/`). Templates unpack `[$page, $section] = $args`. The page template itself (`templates/documentation-page.php`) works the same way, with `$args = [$page]` and override path `template-parts/meta/docs/documentation-page.php`.
- **Attribute-driven sections**: consumers annotate their classes with PHP attributes and register the *class name* on a filter. The attribute is read via reflection (`Helper/AttributeReader`) only when needed.
  - `#[ShortcodeDocumentation]` + `ShortcodeDocumentation::register()` → filter `ghwp_filter_documented_shortcodes` (`Shortcodes::HOOK_SHORTCODE_DOCS`). Read lazily by the `Shortcodes` section at render time.
  - `#[DocumentationSection]` (repeatable) + `DocumentationSection::register()` → filter `ghwp_filter_documentation_sections` (`AdminPage::HOOK_DOC_SECTIONS`). Read **eagerly** in `AdminPage::processGenericSections()`, which turns each attribute into a `Section\Generic` instance. Classes registered after that call are missed, so registration order matters.
  - `Generic` renders `description` as Markdown only if `markdown: true` and the optional `fastvolt/markdown` package is installed; otherwise the description is output as raw HTML.
- **`Documentation/Traits/*`** are the deprecated pre-attribute registration path (`addDocumentation()`), kept for backwards compatibility. `util/phpstan_trait_test_dummy.php` exists only so phpstan analyses these traits (it is listed in `.phpstan.neon` paths); remove both together when the traits go.
- Page styles come from two places, which `AdminPage::getPageStyles()` joins and the page template outputs: the page's own CSS from `addStyles()`, first, then the `ghwp_filter_documentation_page_styles` filter (`AdminPage::HOOK_PAGE_STYLES`), applied to an empty string with the page as second argument, for CSS across pages. Default template strings are partly German (e.g. `Beschreibung`, `Beispiele`) and go through `esc_html__()` with the page's i18n namespace (default `ghwp`).
- Templates escape late, by kind of value: plain text through `esc_html()`/`esc_attr()`, intended HTML (descriptions, `Generic` content) through `wp_kses_post()`, page styles only with `</style` neutralised (in `getPageStyles()`), so CSS containing `<` survives; `Generic::renderAnchor()` builds markup in `src/` and escapes there. Existing entities such as `&amp;` aren't encoded twice.

Hook names, override paths and template `$args` shapes are public API that consuming themes depend on: changing them is a breaking change and needs a README migration note.

## Tests

PHPUnit (config `phpunit.xml.dist`, bootstrap `tests/bootstrap.php`) with two suites, which `composer test` runs in separate processes: once WordPress is loaded it stays loaded. Notices, warnings, risky tests and deprecations from our own code fail the run: PHP deprecations raised in `src/`, `templates/` or `tests/`, or directly in third-party code that ours calls. With `ignoreIndirectDeprecations` in `<source>`, deprecations that WordPress core raises within itself (as older cores do on newer PHP lines) are ignored, and so are WordPress's `_deprecated_*()` notices. Calls to deprecated WordPress API are found by PHPStan instead (`phpstan/phpstan-deprecation-rules`, in `task lint`), for functions, classes and methods, but not deprecated hooks or (mostly) deprecated arguments.

- Library code in `src/` reaches WordPress only through `Helper\WordPress` (`@internal`, not public API), a shared instance (`gebruederheitz/simple-singleton`) with one method per WordPress function, each delegating 1:1 with no logic and exposing only the parameters the library passes. When `src/` needs another WordPress function or parameter, add it to the wrapper and to the double.
- **`unit`** (`tests/Unit/`) runs without WordPress. `tests/Unit/Support/TestCase.php` puts a fresh `WordPressDouble` in place of the wrapper before each test (`WordPress::replaceInstance()`, `resetInstance()` afterwards) as `$this->wp`. The double records calls (`callsTo('loadTemplate')`), chains filters in registration order (passing every argument, no priorities or `accepted_args`), returns theme templates from `$themeTemplates`, translations from `$translations` and the theme path from `$themeDir`. Actions are recorded but never run: assert the registration with `actionsFor('admin_menu')` and call the handler (`onAdminMenu()`) directly.
- **`integration`** (`tests/Integration/`) runs against real WordPress through `gebruederheitz/wp-test-support`: the locked `johnpbloch/wordpress-core`, loaded in-process on a temporary SQLite database by the first test, through the locked SQLite integration plugin (`wp-plugin/sqlite-database-integration` from the WP Packages repository; `installer-paths` in `composer.json` puts it in `.wp/wp-content/plugins/sqlite-database-integration/`, where wp-test-support finds it through Composer), with the **real** wrapper (never replace it here). Tests extend `tests/Integration/Support/TestCase.php`; wp-test-support restores hooks, the admin menu, the current user and the database after each test. Test only what the double can't show (admin menu, rendered templates, `locate_template()`, hook timing); don't repeat unit assertions. `tests/bootstrap.php` configures WordPress (aliasing wp-test-support's `WordPress` class, which clashes with the wrapper's name) and loads nothing.
- `tests/Fixtures/` is shared by both suites: attribute-annotated classes and a minimal custom section (`StaticSection`, with a real default partial in `partials/`); `themes/ghwp-fixture-child` (active for the whole run, holds the SVG partials and builds the help page in `functions.php`) and its parent `themes/ghwp-fixture-parent`, with template overrides in the child only, the parent only and both; `plugins/ghwp-fixture` registers documented classes when it loads and on `init`. Anything the theme or plugin registers during the boot is present in every integration test, and the theme can't be switched within a run.
- The `wp-packages` repository and the `composer/installers` plugin in `composer.json` install the SQLite integration that wp-test-support needs.

## Local WordPress (DDEV)

`ddev start` serves the manual test site from the docroot `.wp/` (config in `.ddev/config.yaml`), with WordPress core in a subfolder:

- `.wp/wordpress/` is WordPress core from the `johnpbloch/wordpress-core` dev dependency. It is gitignored and **owned by Composer**: every core update or reinstall deletes and recreates it, so never put anything there.
- `.wp/wp-config.php` is found by WordPress one level above core. It loads the repository's `vendor/autoload.php`, falls back to DDEV's database credentials (an optional `.wp/.env` overrides them, see `.wp/.env.example`), and points `WP_CONTENT_DIR` at `.wp/wp-content/`. Core's bundled default themes stay available through wpstarter's `loadThemeFolder`. DDEV's own settings management is disabled so it doesn't generate a competing `wp-config.php`.
- `.wp/index.php` is the front controller. The admin is under `/wordpress/wp-admin/`, and the help page is at `/wordpress/wp-admin/themes.php?page=ghwp-help`.
- `wp-cli.yml` points WP-CLI at `.wp/wordpress`, so `ddev wp …` works without `--path`.

The tracked test fixture lives in `.wp/wp-content/`. Everything else there (uploads, other plugins) is gitignored. Composer installs the integration suite's SQLite integration into `plugins/sqlite-database-integration/`, so the site lists it as a plugin. Leave it inactive: activating it copies its `db.php` drop-in into `wp-content/` and switches the site from DDEV's database to SQLite.

- `plugins/demo/demo.php`: example classes using both the attributes and the deprecated traits, for shortcodes and generic sections.
- `themes/testomato/functions.php`: a Twenty Twenty-Five child theme that creates an `AdminPage` (Tools → "Admin Page Test") and a `DocumentationMenu` with `Shortcodes` and generic sections. It runs after the demo plugin has registered its classes because WordPress loads plugins before the theme. That order is what `processGenericSections()` needs.

## Releases and commits

- Commit messages follow Conventional Commits (`feat:`, `fix:`, `chore:`, `docs:`, `style:`).
- `task release` runs release-it (config `.release-it.yaml`): it must run on `main`, asks interactively for the version, bumps `package.json`, commits `chore: Release v<version>`, tags, **pushes**, and opens a prefilled GitHub release in the browser. Only run it when the user asks for a release. Nothing is published to npm. Composer versions come from the git tags; `composer.json` holds no version.
