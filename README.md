![GitHub Release Date](https://img.shields.io/github/release-date/templaza/tz_portfolio)
![GitHub commit activity](https://img.shields.io/github/commit-activity/m/templaza/tz_portfolio)
[![GitHub release](https://img.shields.io/github/release/templaza/tz_portfolio.svg)](https://github.com/templaza/tz_portfolio/releases)
![GitHub](https://img.shields.io/github/license/templaza/tz_portfolio-v4)

# TZ Portfolio v4 | Joomla 5.x - Jooma 6.x

TZ Portfolio is a really good portfolio developing extensions for Joomla that allows users to display, style and manage their portfolio easily.

Plus it has all layouts and multi-categories you would need for a portfolio with two basic views: Portfolio and Single Article view.

Documentation: http://tzportfolio.com/document.html

Demo: http://demo.tzportfolio.com/

Forum: https://github.com/templaza/tz_portfolio/discussions

FanPage: https://www.facebook.com/templaza

## Getting Started
 
 ### Installation
 
 1. Download the component .zip file
 2. From the Backend of your Joomla site (Administrator) select Extensions → Install/Uninstall.
 3. Click the Browse button and select the extension package on your local machine.
 4. Click the Upload File & Install button.
 5. Click "Continue With Installtion" and execute step-by-step to finish installation process.
 
 ### Usage
 
 _For more examples, please refer to the [Documentation](http://tzportfolio.com/document.html)_

## Automatic tests and builds

Every push runs the [CI workflow](.github/workflows/ci.yml): it checks the PHP, XML and JSON files,
builds the installable package, installs it on the newest Joomla 5 and Joomla 6 (running the setup
wizard with sample data, then once more over itself) and opens the main administrator and site pages.
When everything passes, the package `com_tz_portfolio_v<version>.zip` can be downloaded from the
*Artifacts* section of the run on the [Actions](https://github.com/templaza/tz_portfolio/actions/workflows/ci.yml) page.
Pushing a version tag such as `v5.0.0` also attaches the package to a draft GitHub Release.

To build the package yourself: `bash build/package.sh` (writes `dist/com_tz_portfolio_v<version>.zip`).

## Changelogs:

Go read the entire changelog at [this link](https://github.com/templaza/tz_portfolio-v4/blob/main/CHANGELOG.md).

Looking for older versions of TZ Portfolio v4? Check the [releases](https://github.com/templaza/tz_portfolio-v4/releases).