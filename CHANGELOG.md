# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this project adheres to [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [0.4.0] - 2027-01-01

### Added

- `ui.style` surface style: `classic` (flat, the previous look and the
  default) or `glass` (liquid glass). Glass keeps the same palette and simply
  swaps the surface variables for translucent layers, then adds a backdrop
  blur, an inner highlight, a soft edge glow and an accent-tinted aurora
  backdrop. It works with the accent colour, all three dark-mode values and
  both layouts, and falls back to translucent surfaces where
  `backdrop-filter` is unsupported.
- `ui.motion` motion switch, off by default. When enabled, `<html>` gets
  `data-motion="1"` and `assets/wiki-motion.css` + `assets/wiki-motion.js` are
  loaded for page entrance, hover lift, press feedback, scroll reveal and
  header elevation. With the switch off no markup and no assets are added, so
  the interface keeps its plain look. Both files are scoped to
  `html[data-motion="1"]`, honour `prefers-reduced-motion`, and the reveal
  classes are added by the script only, so content never depends on it.
  Timing tokens and the glass highlight recipe are adapted from
  [xiaxia-motion-library](https://github.com/xiaxia-motion/xiaxia-motion-library)
  (MIT).
- `ui.theme_color` and `ui.dark_mode` are now real appearance controls. Both
  settings previously existed in the settings table and the admin form but
  nothing read them. `ThemeService` validates the accent colour, derives
  hover, tint and readable-foreground shades from it and renders one `<style>`
  block that repoints the colour utilities used by the templates. Dark mode
  supports `auto` (via `prefers-color-scheme`, no JavaScript required),
  `light` and `dark`, and covers surfaces, borders, text, code blocks, tables
  and the feedback boxes. The theme applies to the public site in both
  layouts, the auth screens, the 403/404 pages and the admin panel.
- The accent colour is edited with a colour picker in the settings form and
  normalised to `#rrggbb` on save.
- Two interface layouts, selected with the new `ui.layout` setting:
  `wiki` (compact sidebar, the previous look and the default) and `docs`
  (documentation layout with a persistent navigation rail, a narrower reading
  column and an in-page table of contents built from `h2`/`h3` headings).
- `TocService` for extracting headings and stamping stable anchors on
  rendered Markdown.
- Shared site header partial so both layouts render identical header chrome.

### Changed

- The appearance settings gained two options, and all eight language packs
  carry their labels, hints and choice values (`settings.*.ui.style`,
  `settings.*.ui.motion`, `settings.value.classic`, `settings.value.glass`).
- Every user-facing string in the admin panel now comes from the language
  packs: controller flash messages, validation errors, login errors, role and
  status labels, the mail test message and the timezone "Other" group were
  hard-coded English before and stayed English in all eight UI languages.
  All eight packs now carry the 55 additional keys.
- The public interface is now rendered by `templates/layouts/wiki.php` or
  `templates/layouts/docs.php`; `templates/layout.php` prepares the shared
  context and picks the shell.
- The Japanese, Korean, French, German, Spanish and Russian UI packs are now
  complete: every interface string is translated instead of silently falling
  back to English.

### Fixed

- Fresh installations failed with "Call to a member function driver() on
  null": the installer created the starter home page before initializing
  `SearchService`, so the page write crashed on the search index call.
- The installer, the admin login screen, the 404 page, and the 403 pages of
  the page/issue/proposal controllers loaded Tailwind from
  `cdn.tailwindcss.com` instead of the bundled `assets/tailwind.min.js`,
  which broke styling on offline and air-gapped installs.
- Viewing a page whose content falls back to another language raised
  "Undefined variable $lang" in `templates/page/view.php` and produced
  `page/<slug>//edit` links for the "Translate this page" and "Create this
  language version" actions. Both links now point at the expected language.

## [0.2.0] - 2026-10-11

Everything below ships in the first public release. It is listed as a single
block rather than as incremental history because there is no earlier
published version to compare against.

### Added

**Content**

- Translation groups: one page, N language versions, each with an independent
  version history and a shared discussion thread.
- Page version history with line-level diff in side-by-side and unified modes.
- Rollback to any previous version.
- Tree structure with parent/child relationships and manual ordering.
- Wiki links (`[[slug]]`) with an automatic backlinks panel.
- Tags and a tag index page.
- Per-page lock for protecting core documents.
- Automatic redirects on slug change.

**Collaboration**

- Issues with comments, close, and reopen.
- Proposals with diff view, comments, conflict detection, merge, close, and
  reopen.
- Email notifications on new comments in issues and proposals.
- Audit log for every write operation, exportable as plain-text log lines.
- Audit log has a HAR-style text view and a friendly reading view.
- Audit log supports filtering by event prefix, user id, target type, keyword,
  and date range, with pagination.

**Users**

- Open, invite-only, and administrator-created registration.
- Email verification and password reset.
- GitHub OAuth single sign-on.
- Three roles: user, editor, admin.
- User list with filters, pagination, and batch operations.
- Manual user creation from the admin panel.
- Self-protection: administrators cannot demote or delete the last active
  administrator, nor change their own role or status.

**Search and discovery**

- Full-text search on SQLite FTS5 or MySQL FULLTEXT with a LIKE fallback.
- Sitemap.xml and RSS feed.

**Attachments**

- Local filesystem storage.
- S3-compatible object storage with a bundled SigV4 signer.
- Drag-and-drop, click, and paste upload in the editor.
- Attachment manager in the admin panel.

**Administration**

- Admin panel with eleven sections.
- Tabbed settings page with conditional field visibility.
- Real-time warnings for dangerous configuration combinations.
- Storage driver status and connection tests.
- Cache backend status, test, and flush.
- Redirects manager.
- 404 log with a one-click redirect creation action.

**Interface**

- Eight built-in UI languages with browser-based auto-detection.
- Toast UI Editor with Markdown and WYSIWYG modes.
- Responsive layout.
- Custom CSS, JavaScript, and footer HTML injection.
- Clean URLs without `.php` suffixes.
- Path traversal hardened `.htaccess`.

**Storage**

- SQLite driver.
- MySQL driver.
- Generic HTTP driver with a documented JSON protocol.
- Redis cache backend (optional).
- Reference HTTP database servers in Python and Node under
  `examples/http-database/`.

**Project**

- Reference SQL schemas under `database/`.
- Full documentation under `docs/`.
- GitHub issue templates, pull request template, and CI workflows.
- MIT license.

### Security

- All database access goes through prepared statements.
- Markdown rendering in safe mode.
- CSRF tokens on every state-changing form.
- Session cookie set to HttpOnly and SameSite=Lax.
- Password hashing through `password_hash()`.
- SMTP password encrypted at rest with the application key.
- PHP execution disabled under `uploads/`.
- Direct access to `config/`, `src/`, `data/`, `lang/`, `templates/`, and
  `vendor/PHPMailer/` blocked at the web server level.
- Every PHP file except the three entry points is denied.
- Automatic HTTPS redirect available as an opt-in setting.

[Unreleased]: https://github.com/flightstarpilot/php-wiki/compare/v0.4.0...HEAD
[0.4.0]: https://github.com/flightstarpilot/php-wiki/compare/v0.3.0...v0.4.0
[0.2.0]: https://github.com/flightstarpilot/php-wiki/compare/v0.1.0...v0.2.0
