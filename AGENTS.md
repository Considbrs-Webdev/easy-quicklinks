# AGENTS.md

Instructions for AI tools working in this repository. Read this first.

## Project

Easy Quicklinks is a WordPress plugin (PHP 8.3, WordPress 6.4+) that lets editors give a page a short top-level slug (a "quick link") in Quick Edit. Visiting the slug on a 404 redirects with a 301 to the page. It is developed for the pitea.se site and integrates with the Nested Pages plugin.

## Setup and commands

| Task | Command |
| --- | --- |
| Install | `composer install` and `npm install` (Composer provides the autoloader and PHPUnit; there are no runtime dependencies) |
| Run locally | `npm run env:start` (WordPress with this plugin and Nested Pages at http://localhost:8888, admin/password), or place the plugin in `wp-content/plugins/` of any WordPress site. Stop with `npm run env:stop` |
| Test | `npm test` (PHPUnit inside the wp-env Docker environment; Docker must be running and `npm run env:start` done once) |
| Lint / format | TODO: no linter or formatter is configured |
| Build | No build step. Update translations with `npm run make-pot` (requires WP-CLI) |

## Structure

- `easy-quicklinks.php`: plugin header, constants, autoloader, boot.
- `src/PostTypes.php`: the only place that decides which post types support quick links (option `easy_quicklinks_post_types`, default `['page']`, filter `easy_quicklinks_post_types`). Use `PostTypes::enabled()` or `isEnabled()` instead of hardcoding `'page'`. Slug uniqueness checks use `PostTypes::all()` so a slug stays reserved after its post type is switched off.
- `src/Plugin.php`: singleton that registers all hooks. Admin classes load only in `is_admin()`, `Frontend\Redirect` only on the frontend, `Admin\SlugGuard` everywhere.
- `src/Admin/`: Quick Edit column and field, saving, AJAX slug validation, the Tools > Quick Links list page, the Settings > Quick Links page (`SettingsPage`), the Nested Pages integration, and slug conflict prevention. `SlugGuard` and the top-level conflict check in `SlugValidator` deliberately stay page-only, because only top-level pages share the site root with quick links.
- `src/Frontend/Redirect.php`: the 404 redirect.
- `assets/js/`: admin scripts (no build step, edited directly).
- `languages/`: `.pot`, and the Swedish `.po`/`.mo`. Update the `.po` and rebuild the `.mo` when strings change.
- `tests/`: PHPUnit integration tests using the WordPress test suite (`*Test.php`, bootstrap in `tests/bootstrap.php`).
- `.wp-env.json`: the Docker test environment (PHP 8.3, latest WordPress, Nested Pages, MariaDB pinned to 11.8 because wp-env's health check fails on 12.x).
- `vendor/`, `node_modules/`: generated. Off-limits, do not edit. Package releases with `composer install --no-dev` so PHPUnit is not shipped.

The quick link is stored in the post meta key `_easy_quicklinks_slug`. Valid slugs match `/^[a-z][a-z-]*$/`. `SlugValidator` is the single place for validation and is used by Quick Edit, AJAX and Nested Pages.

## Conventions

- Follow `docs/CODING_STANDARDS.md` for new and changed code.
- Do not refactor unrelated code. Deviations in older code are not a reason to rewrite it.
- Comments explain why, briefly. Never refer to documents from code comments; restate the relevant information in the comment instead.
- Write and update tests together with the code. Run the tests before saying work is done. Tests live in `tests/` and extend `WP_UnitTestCase`. The WordPress test suite supports PHPUnit 9 only, so keep `phpunit/phpunit` on `^9.6`. Run a single test with `npx wp-env run tests-cli --env-cwd=wp-content/plugins/easy-quicklinks vendor/bin/phpunit --filter <name>`.
- User-visible strings use the text domain `easy-quicklinks`.

## Release

Releases follow the shared `release` skill, with these project specifics:

- Tag style is `X.Y.Z` without a `v` prefix. GitHub releases are used.
- Development branch is `main`. The version is declared in `easy-quicklinks.php` (the `Version:` header and `EASY_QUICKLINKS_VERSION`) and in `package.json`. Keep them in sync. `package-lock.json` carries the same version, so bump it with `npm version <X.Y.Z> --no-git-tag-version`.
- Regenerate `languages/easy-quicklinks.pot` with `npm run make-pot` and update the `Project-Id-Version` header in the `.po` file.
- `CHANGELOG.md` follows Keep a Changelog, in English. Add the entry in the release commit and use it verbatim as the GitHub release notes.
- Releases are made from `main`: the release commit and the tag land on `main`. Do not create long-lived `release/*` branches.
- The tag `1.0.0` points to a commit that was made on a separate `release/1.0.0` branch and contains a committed `vendor/` directory. Do not move the tag. Later releases are tagged on `main` and rely on the fallback autoloader in `autoload.php`, so `vendor/` is never committed.

## Where to find more

- `README.md`: behavior, usage and integrations.

## Security and data

- Secrets come from environment variables or the project's secret management. Never read, print or commit their values, and never put them in instructions, code or logs.
- Personal, customer and other sensitive data may only be used when approved by the customer and project owner. Use synthetic or anonymized data where possible.
- Project-specific restrictions: none. The plugin only stores quick link slugs as post meta.

## Working with AI

- The developer is responsible for understanding, reviewing and verifying everything AI produces.
- If a guard or permission blocks an action, do not work around it. Report it and let the developer decide.
- If these instructions cause unnecessary steps or unwanted behavior, tell the developer so this file can be improved.
