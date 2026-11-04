# Coding standards

Applies to new and changed code. Deviations in older code are not by themselves a reason to
rewrite it. Each rule is marked as enforced by tooling or as an observed pattern the team has
chosen to keep.

These rules are proposals derived from the code. The developer decides what stays.

## Language and tooling

- PHP 8.3 and WordPress 6.4 or later. `declare(strict_types=1);` in every file. _Observed pattern._
- No linter or formatter is configured. TODO: consider PHP_CodeSniffer with the WordPress ruleset. The code already carries `phpcs:ignore` comments, which suggests that ruleset is intended.
- 4-space indentation, short array syntax, `! $x` with a space after the negation. _Observed pattern._

## Naming and structure

- PSR-4: namespace `EasyQuicklinks\`, one class per file under `src/`. _Enforced by `composer.json` autoload._
- Classes are grouped by context: `Admin\`, `Frontend\`. Each hooking class has a `register()` method that adds its hooks, and `Plugin::registerHooks()` instantiates it. _Observed pattern._
- Methods use camelCase, constants UPPER_SNAKE_CASE, hook callbacks are public methods referenced as `[$this, 'name']`. _Observed pattern._
- Shared constants (meta key) live on the class that owns them and are referenced from others. The slug pattern is currently repeated in `Redirect` and `SlugValidator`. _Worth improving, not required._
- Prefix all global names, option keys, meta keys and nonces with `easy_quicklinks`. _Observed pattern._

## Error handling

- Validation returns a translated message or `null` (see `SlugValidator`). AJAX endpoints respond with `wp_send_json_success()`/`wp_send_json_error()` and an HTTP status where relevant. _Observed pattern._
- Fail quietly in save handlers: return early when a nonce, capability or validation check fails. _Observed pattern._

## Testing

- PHPUnit 9 with the WordPress test suite, run through wp-env with `npm test`. Tests are in `tests/`, named `<Class>Test.php`, extend `WP_UnitTestCase` and use `self::factory()` for data. _Enforced by tooling._
- New and changed behavior gets tests in the same change. One behavior per test, named `test_<what happens>`. _Observed pattern._
- Mock only at system boundaries. Redirects are captured through the `wp_redirect` filter instead of mocking WordPress. _Observed pattern._

## Security

- Verify a nonce and a capability on every write and AJAX endpoint. _Observed pattern._
- Sanitize input with `sanitize_text_field( wp_unslash( ... ) )` or `absint()`, and escape all output (`esc_html`, `esc_attr`, `esc_url`). _Observed pattern._
- Use `wp_safe_redirect` for redirects to admin URLs. The frontend 301 uses `wp_redirect` to a permalink the plugin looked up itself. _Observed pattern._
- Never read or print secrets.

## Dependencies

- No runtime dependencies. Composer provides the autoloader and the dev dependencies (PHPUnit, Yoast PHPUnit Polyfills). `vendor/` is generated and ignored by git. _Observed pattern._
- Keep PHPUnit on 9.x: the WordPress test suite does not support newer versions. _Enforced by tooling._
- Keep it that way unless a dependency clearly pays for itself.

## Git and reviews

- Commit messages are short, in English, imperative or past tense ("Added...", "Change..."). The history is not consistent. TODO: agree on one form.
- Releases use `Release X.Y.Z` as the commit message and `X.Y.Z` as the tag.
- Work happens on `main`. TODO: define branch naming and whether pull requests are required.
