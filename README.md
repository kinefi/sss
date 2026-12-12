# SSS & Merak Edilenler (WordPress Plugin)

**English** | [Türkçe](README.tr.md)

A database-backed WordPress 7.0+ plugin by **kinefi** (`https://github.com/kinefi/sss`) for managing categorized Frequently Asked Questions ("Merak Edilenler") with per-section colors and divider images, live client-side search, accessible accordions, deep-linking (`#question-slug`), and automatic `FAQPage` JSON-LD structured data.

## Requirements

- **WordPress:** 7.0+
- **PHP:** 8.4+

## Features

- **Per-Section Colors & Images with Live Preview:** Assign custom accent colors, header background colors, descriptions, and divider images to each section (e.g. a distinct palette for Concert FAQs vs. General FAQs) with an instant live preview in the admin panel.
- **Full Q&A Management Module:** Add, edit, reorder, and delete questions and answers using WordPress's rich text editor (`wp_editor`), or bulk import/export via JSON.
- **Live In-Page Search & Expand/Collapse All:** Instant Turkish-aware (`İ/i`, `Ş/ş`) search across questions and answers with live match counter and bulk open/close toggle.
- **Gutenberg Block (`kinefi-sss/liste`):** Insert the FAQ list anywhere in the block editor with sidebar controls for section filtering, search bar visibility, and bulk expand/collapse toggle.
- **Automatic `FAQPage` JSON-LD:** Outputs `schema.org/FAQPage` structured data for the questions shown on a single post or page. Google no longer shows FAQ rich results (since May 2026); the data only helps machines understand the page.
- **Update notices:** WordPress offers new GitHub releases on the Plugins screen (see [Updates](#updates)).
- **Contact box:** optional "Have another question?" box below the list that links to your contact page (set the URL in the settings).

## Updates

Once a day the plugin asks GitHub for the latest release of `kinefi/sss`. If it is newer than the installed version, WordPress shows the usual update notice on the **Plugins** screen and you update with one click; nothing is installed automatically. Only the release's `kinefi-sss-X.Y.Z.zip` asset from this repository is accepted. The request sends the plugin version and the site address in the User-Agent header and nothing else. **Settings → Check for updates now** checks immediately. To publish an update: raise the version, add a CHANGELOG entry, then `git tag vX.Y.Z && git push origin vX.Y.Z` (the release workflow builds the zip).

## Development & Tests

```sh
sh tests/run.sh
```

After changing a translatable string, add its English text to `tools/en_US.py`, then run:

```sh
php tools/extract-strings.php && python3 tools/build-catalog.py
```
