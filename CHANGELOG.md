# Changelog

All notable changes to this project are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.0] - 2026-11-04

### Added
- Settings > Quick Links, where administrators choose which post types support quick links. Pages remain enabled by default.
- A redirect type setting with 302 (temporary) and 301 (permanent).
- The `easy_quicklinks_post_types` and `easy_quicklinks_redirect_status` filters to override the settings from code.
- A "Type" column in the Tools > Quick Links overview.
- A fallback autoloader, so the plugin also works when installed from a release archive or git tag without running `composer install`.

### Changed
- Quick links now redirect with 302 (temporary) instead of 301 by default, together with no-cache headers. Browsers cache a 301 indefinitely, so a quick link could not be pointed at another page later. Choose 301 under Settings > Quick Links to keep the previous behavior.
- Quick links on other post types redirect, validate and save the same way as on pages, including in Nested Pages.
- A quick link stays reserved even when its post type is switched off, so the slug cannot be reused by mistake. Switched-off quick links stop redirecting and are hidden from the overview, but are kept on the posts.
- The Tools > Quick Links overview sorts, paginates and searches with regular page loads, like the other admin lists.
- Release archives no longer contain development files such as tests and AI tooling.

### Fixed
- The overview could show an error when sorting or paginating, because the background request was rejected by the server.
- Two strings in the overview showed garbled characters.
- Removed an unused "Loading…" string.

## [1.0.0] - 2026-06-07

### Added
- A Quick Link column and field in the Pages list and Quick Edit, to give a page a short top-level slug (lowercase letters and dashes).
- A permanent 301 redirect from the quick link to its page when the path would otherwise be a 404.
- Slug conflict prevention, so a page cannot take a permalink slug that is already used as a quick link.
- Tools > Quick Links, an overview where quick links can be searched, sorted and removed.
- Nested Pages integration with the same validation as the built-in Quick Edit.
- Swedish translation.

[1.1.0]: https://github.com/Considbrs-Webdev/easy-quicklinks/compare/1.0.0...1.1.0
[1.0.0]: https://github.com/Considbrs-Webdev/easy-quicklinks/releases/tag/1.0.0
