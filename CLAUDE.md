# TZ Portfolio – notes for Claude

TZ Portfolio v4 is a Joomla **component** (`com_tz_portfolio`) by TemPlaza for building
portfolios, with modules, a system plugin, add-ons and template styles. It targets
**Joomla 5 and 6** and **PHP 8.1+**. Website/docs: https://tzportfolio.com.

## Layout

The repository root is the install package; the real code lives in `setup/packages/`,
which the custom installer in `setup/` copies into Joomla.

| Path | What it is |
| --- | --- |
| `tz_portfolio.xml` | Component manifest. `<version>` is the release version. |
| `script.php` | Joomla install script (post-flight → runs the custom setup). |
| `setup/` | Custom installer: `controllers/` (`install_sql.php` holds DB upgrade logic incl. `ALTER TABLE`), `view/`, `assets/`. |
| `setup/packages/admin/` | Administrator part: `src/` (namespace `TemPlaza\Component\TZ_Portfolio\Administrator`: Controller, Model, View, Table, Helper, Library…), `tmpl/`, `forms/`, `config.xml`, `access.xml`, `install/install.sql`. |
| `setup/packages/admin/vendor/` | Composer dependencies, committed. **Never edit.** |
| `setup/packages/site/` | Site part: `src/` (Controller, Model, View, Helper, Dispatcher, Service), `tmpl/`, `forms/`. |
| `setup/packages/modules/mod_tz_portfolio*` | Site modules. |
| `setup/packages/plugins/system/` | System plugin. |
| `setup/packages/add-ons/` | Add-ons (content/vote, extrafields/*, mediatype/image, user/profile). |
| `setup/packages/styles/system/` | Default template style. `styles/system.zip` is a packed copy of it. |
| `setup/packages/media/com_tz_portfolio/` | CSS/JS/SCSS/fonts, `joomla.asset.json`. |
| `setup/packages/sql/` | Demo/sample data SQL. |
| `languages/admin/en-GB`, `languages/site/en-GB` | Language files. |

## Coding rules

- Follow the style of the file you touch (file header block, `defined('_JEXEC') or die;`); keep diffs small and focused.
- Use Joomla 5/6 APIs: namespaced `Joomla\CMS\...` classes, DI container (`Factory::getContainer()`), `DatabaseInterface` with `bind()` for query values. No legacy `J*` aliases.
- Escape output in `tmpl/` files (`$this->escape()`/`htmlspecialchars`), filter request input, check tokens (`Session::checkToken()`) and ACL in controllers.
- Database changes: update `setup/packages/admin/install/install.sql` **and** the upgrade logic in `setup/controllers/install_sql.php` so existing sites get the change; mirror removals in `uninstall.sql`.
- New user-facing strings go in the matching language file (admin or site, `.ini` vs `.sys.ini`), prefix `COM_TZ_PORTFOLIO_`.
- If a JS file has a `.min.js` twin, update both. If you change `styles/system/`, mention in the PR that `system.zip` must be repacked.
- Don't bump `<version>` or edit `.github/` unless asked. Never commit secrets.

## Checks before you push

```bash
php -l path/to/changed-file.php
xmllint --noout tz_portfolio.xml   # and any XML you touched
```
There is no CI in this repo: say in the PR what you could not test.

## Branches and PRs
Base PRs on `main` unless the request names another branch (e.g. `v4-dev`). One topic per PR,
title in English, imperative; describe what changed, why, how it was checked, and `Fixes #<issue>`.
