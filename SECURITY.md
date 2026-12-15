# Security Policy

The TZ Portfolio team takes the security of the component, its modules, plugin and add-ons seriously.
Thank you for helping keep TZ Portfolio and the sites that use it safe.

## Supported versions

Security fixes are released for the latest major version only. Please update to the latest release
before you report a problem.

| Version | Joomla | Supported |
| --- | --- | --- |
| 5.x | 5.x, 6.x | :white_check_mark: |
| 4.x and older | | :x: |

The latest release is always on the [Releases](https://github.com/templaza/tz_portfolio/releases) page.

## Reporting a vulnerability

**Please do not report security vulnerabilities in public GitHub issues, discussions or pull requests.**

Send your report by email to **support@templaza.com** with the subject line
`[SECURITY] TZ Portfolio: <short summary>`.

Please include as much of the following as you can:

- the TZ Portfolio, Joomla and PHP versions you tested on;
- the type of issue (for example SQL injection, cross-site scripting, access control bypass, file upload);
- the affected area: component view or task, module, plugin, add-on or style, with file paths if you know them;
- step-by-step instructions to reproduce the issue, and the user group needed (guest, registered, author, administrator);
- a proof of concept or exploit code, if you have one;
- the impact: what an attacker can do with it.

## What happens next

1. We confirm that we received your report within **3 business days**.
2. We investigate and tell you whether we can reproduce the issue, usually within **10 business days**.
3. We prepare a fix and release a new version. Depending on how complex the issue is, this can take up to **90 days**.
4. We publish a security advisory and credit you for the discovery, unless you ask us not to.

Please keep the details private until a fixed version is released and we have published the advisory.

## Scope

This policy covers the code in this repository:

- the `com_tz_portfolio` component (administrator and site);
- the TZ Portfolio modules and the System - TZ Portfolio plugin;
- the add-ons and the default style shipped in the package.

The following are out of scope:

- vulnerabilities in Joomla itself; report those to the [Joomla Security Strike Team](https://developer.joomla.org/security.html);
- third-party add-ons, templates or extensions not maintained in this repository;
- issues that need administrator access or server access you would not normally have, unless they let you go beyond what that role already allows;
- missing security headers, rate limiting or other server configuration issues.

## Keeping your site secure

- Always run the latest TZ Portfolio release on a supported Joomla and PHP version.
- Give the TZ Portfolio permissions (**Options → Permissions**) only to the user groups that need them.
- Allow file uploads only for trusted user groups.
