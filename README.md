# TZ Portfolio

[![CI](https://github.com/templaza/tz_portfolio/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/templaza/tz_portfolio/actions/workflows/ci.yml)
[![GitHub release](https://img.shields.io/github/v/release/templaza/tz_portfolio)](https://github.com/templaza/tz_portfolio/releases)
[![Joomla 5 | 6](https://img.shields.io/badge/Joomla-5%20%7C%206-1A3867?logo=joomla)](https://www.joomla.org)
[![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)](https://www.php.net)
[![License: GPL v3](https://img.shields.io/github/license/templaza/tz_portfolio)](LICENSE)

**TZ Portfolio** is a portfolio component for Joomla by [TemPlaza](https://www.templaza.com).
Use it to build, style and manage portfolios, galleries, blogs and showcases: articles with images,
galleries, audio, video and custom fields, shown in filterable grid layouts that you design
with a drag-and-drop Layout Builder.

[Website](https://tzportfolio.com) ·
[Documentation](https://docs.tzportfolio.com) ·
[Demo](http://demo.tzportfolio.com) ·
[Releases](https://github.com/templaza/tz_portfolio/releases) ·
[Discussions](https://github.com/templaza/tz_portfolio/discussions) ·
[Report a bug](https://github.com/templaza/tz_portfolio/issues/new/choose)

## Features

- **Portfolio and single article views**, plus categories, date (archive) and search views, each with its own menu item type.
- **Front-end submission**: authors can create and manage their own articles from the site.
- **Multiple categories** per article, with tags and filtering on the front end.
- **Styles and Layouts**: install design packages (Styles) and configure them per menu, category or article with the Layout Builder.
- **Custom fields** organised in field groups: text, textarea, checkboxes, radio, dropdown list and multiple select.
- **Media types in the core**: Image, Image Gallery, Audio, Video and Quote.
- **Add-on system** for extra media types, fields, content and user features. More add-ons are available on [tzportfolio.com](https://tzportfolio.com).
- **Modules** for portfolio items, categories, tags, archive and filter.
- **Setup wizard** that installs everything and can import sample data.

## Requirements

| | Supported |
| --- | --- |
| Joomla | 5.x and 6.x |
| PHP | 8.1 or newer (8.3+ recommended) |
| Database | MySQL 8.0+ or MariaDB, as required by your Joomla version |

See [Technical requirements](https://docs.tzportfolio.com/getting-started/technical-requirements) for the PHP extensions and settings that TZ Portfolio needs.

## Installation

1. Download the latest `com_tz_portfolio_v<version>.zip` from [Releases](https://github.com/templaza/tz_portfolio/releases).
2. In the Joomla administrator, go to **System → Install → Extensions**.
3. Upload the package file.
4. Follow the setup wizard to finish the installation. You can import sample data in this step.

To update, install the new package over the existing one. Coming from an older major version?
Read [Upgrading from older versions](https://docs.tzportfolio.com/getting-started/upgrading-from-older-versions) first.

## What's in the package

| Part | Contents |
| --- | --- |
| Component | `com_tz_portfolio` (administrator and site) |
| Modules | `mod_tz_portfolio`, `mod_tz_portfolio_categories`, `mod_tz_portfolio_tags`, `mod_tz_portfolio_articles_archive`, `mod_tz_portfolio_filter` |
| Plugin | System - TZ Portfolio |
| Add-ons | Media types: Image, Image Gallery, Audio, Video, Quote · Extra fields: Text, Textarea, Checkboxes, Radio, Dropdown List, Multiple Select · Content: Vote · User: Profile |
| Style | `system` (default style) |

## Development

The repository root is the install package. The source lives in `setup/packages/`, and the
setup wizard in `setup/` copies it into Joomla.

```
tz_portfolio.xml          Component manifest (release version)
script.php                Install script, starts the setup wizard
setup/                    Setup wizard and database upgrade logic
setup/packages/admin/     Administrator part (src/, tmpl/, forms/, config.xml)
setup/packages/site/      Site part
setup/packages/modules/   Site modules
setup/packages/plugins/   System plugin
setup/packages/add-ons/   Core add-ons
setup/packages/styles/    Default style
setup/packages/media/     CSS, JS and fonts
languages/                en-GB language files
build/                    Packaging and CI scripts
```

### Build the package

```bash
bash build/package.sh
# writes dist/com_tz_portfolio_v<version>.zip
```

### Continuous integration

Every push and pull request runs the [CI workflow](.github/workflows/ci.yml). It:

1. lints the PHP, XML and JSON files;
2. builds the installable package;
3. installs it on the latest Joomla 5 (PHP 8.1 and 8.3) and Joomla 6 (PHP 8.3 and 8.4), runs the setup wizard with sample data, then installs it again over itself;
4. opens the main administrator and site pages and checks for errors.

When the run passes, the package can be downloaded from the **Artifacts** section of the run on the
[Actions](https://github.com/templaza/tz_portfolio/actions/workflows/ci.yml) page.
Pushing a version tag such as `v5.0.0` also attaches the package to a draft GitHub Release.

## Contributing

Bug reports, ideas and pull requests are welcome.

- Report bugs and request features in [Issues](https://github.com/templaza/tz_portfolio/issues/new/choose).
- Found a security issue? Please do not open a public issue. Follow the [Security Policy](SECURITY.md) instead.
- Ask questions and share your work in [Discussions](https://github.com/templaza/tz_portfolio/discussions).
- For pull requests, base your branch on `main`, keep one topic per pull request, and make sure CI passes.
- Help translate TZ Portfolio on [Transifex](https://www.transifex.com/templaza-com/tz-portfolio).

## Changelog

Release notes for each version are on the [Releases](https://github.com/templaza/tz_portfolio/releases) page.

## Support

- Documentation: [docs.tzportfolio.com](https://docs.tzportfolio.com)
- Community: [GitHub Discussions](https://github.com/templaza/tz_portfolio/discussions) · [Facebook group](https://www.facebook.com/groups/tzportfolio)
- News: [Facebook](https://www.facebook.com/tzportfolio) · [YouTube](https://www.youtube.com/channel/UCrLN8LMXTyTahwDKzQ-YOqg/videos)

## License

TZ Portfolio is free software released under the [GNU General Public License v3](LICENSE) or later.
Copyright © TemPlaza / TZ Portfolio.
