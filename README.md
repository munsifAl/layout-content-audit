# Layout Content Audit

[![PHP checks](https://github.com/munsifAl/layout-content-audit/actions/workflows/checks.yml/badge.svg)](https://github.com/munsifAl/layout-content-audit/actions/workflows/checks.yml) [![WordPress integration](https://github.com/munsifAl/layout-content-audit/actions/workflows/wordpress-integration.yml/badge.svg)](https://github.com/munsifAl/layout-content-audit/actions/workflows/wordpress-integration.yml)

A free, GPL-licensed WordPress plugin for reviewing saved Elementor page content before launch. It runs entirely in the WordPress admin, with no external requests, API key, analytics or automatic edits.

## What it checks

- Empty heading widgets, skipped heading levels and multiple H1 widgets.
- Missing image selections, missing local attachments and image alternative-text review cues.
- Unlabelled buttons and empty or placeholder button links.
- Nested Elementor sections, columns and containers; dynamic fields are skipped when their settings explicitly identify them as dynamic.
- Downloadable CSV for handoff to a colleague or client.

The findings are **heuristics**, not an accessibility compliance verdict. Decorative images can legitimately have empty alt text. The tool does not render the frontend, evaluate CSS, inspect theme headers or third-party widget output, verify link destinations, or detect all dynamic behavior. It audits only pages with saved Elementor metadata, one page at a time, with explicit size and depth limits.

## Install

1. [Download the installable plugin ZIP](dist/layout-content-audit-0.1.0.zip). Make a staging backup. Install and activate the plugin ZIP from **Plugins → Add New → Upload Plugin**.
2. In WordPress, open **Tools → Layout Content Audit**.
3. Search for a page, choose **Audit page**, inspect the findings and use the editor to make changes yourself.
4. Export a CSV if needed. Re-scan after updating your page.

Designed for WordPress 6.2+, PHP 7.4+ and Elementor documents with the conventional `_elementor_data` structure. Elementor is not required to activate the plugin, but it is required to create the documents it audits. Version 0.1.0 is an initial release candidate; test against your actual Elementor and WordPress versions before production use.

## Security and privacy

Read-only scanner. Requires the edit_others_posts capability and edit access to the chosen page. CSV downloads use a nonce and neutralize leading spreadsheet formula characters. No telemetry, external URL fetching, background jobs, database migrations, or persistent plugin settings. Deactivation leaves no plugin-generated database settings.

## Development

Run syntax and scanner checks:

```sh
find . -name '*.php' -print0 | xargs -0 -n1 php -l
php tests/scanner-test.php
```

A GitHub Actions workflow runs the pure-PHP checks on PHP 7.4, 8.2 and 8.4. A separate live WordPress integration test is recommended; see TESTING.md.

## Help test real sites (staging only)

Are you an Elementor developer or accessibility practitioner? Try the release candidate on a staging site, report reproducible false positives or missing checks, and share your WordPress/Elementor/PHP versions via [GitHub Issues](https://github.com/munsifAl/layout-content-audit/issues). Real feedback is welcome whether you find a bug or not. Never share private client content or credentials.

## Contributions

The initial implementation was generated with AI assistance, at the request of the project owner. Human review and staging validation are still needed before declaring the plugin production-ready.

Real bug reports, reproducible examples, fixes and tests are welcome. Do not submit client content, credentials, or private site exports. Disclose AI-assisted contributions and review their correctness before proposing them. See CONTRIBUTING.md.

## License

GPL-2.0-or-later. Independent project, not affiliated with or endorsed by Elementor or WordPress.
