# CakePHP Upgrade Log

## CakePHP 3.10.5 step

- Updated the CakePHP constraint and lockfile to CakePHP 3.10.5, the final 3.x release. No application code changes were required for this same-major upgrade.
- Updated `cakephp/plugin-installer` to 1.3.1 and allowed it in Composer's plugin policy so the existing CakePHP plugin install script works with Composer 2.
- CakePHP 3.x is end-of-life; continue the planned major-version migration after this compatibility step.
- CakePHP 3.10 supports PHP 5.6 through 7.4. The only installed local runtime is PHP 8.3.26, so this checkout cannot be run on its available PHP runtime during this stage. Composer is configured to resolve dependencies for PHP 7.4.33; use PHP 7.4 to run this intermediate version.
- The locked `adurolms/lti-tool-provider` v2.5.0 package could not be downloaded from its locked GitHub source (HTTP 404) during dependency installation. It was left unchanged as requested. A fresh Composer install remains blocked until the later LTI replacement or another source for this unchanged package is available.
- Composer reported 11 security advisories across 6 packages. They have not been addressed in this CakePHP 3.x-only step.
- `composer validate` reports pre-existing metadata warnings: `GPL` is not an SPDX license identifier and `cakephp/plugin-installer` uses an unbounded `*` constraint. These are unrelated to the framework bump and were left unchanged.

## CakePHP 4.x migration

- Upgraded the dependency constraint and lockfile to CakePHP 4.6.5, the latest 4.x release, plus compatible Migrations, Bake, DebugKit, and PHPUnit releases. The LTI provider remains at v2.5.0 as requested.
- Applied the CakePHP 4 application structure: added `src/Application.php`, moved views from `src/Template` to `templates` and renamed `.ctp` files to `.php`, updated routes and HTTP/CLI entry points, configured resources paths, and moved middleware/plugin setup into the application class.
- Updated framework APIs identified by the 3-to-4 upgrade tooling, including CakePHP namespaces, event callback types, database type factories, and request body reads (`getData()`). The request body is copied into local arrays where the application needs to change submitted fields.
- The local `vendor` directory has no Composer autoloader or CakePHP packages, so the application could not be booted here. A fresh dependency install remains blocked by the previously recorded HTTP 404 for the unchanged `adurolms/lti-tool-provider` v2.5.0 GitHub archive.
- Composer reports 17 security advisories across 3 locked packages. They were recorded for follow-up and not addressed as part of the framework compatibility changes.
- CakePHP 4 still supports the application's existing `AuthComponent` and `Cake\Mailer\Email`, but both are deprecated for removal in CakePHP 5. Track replacement of authentication and mail APIs as follow-up work alongside the planned LTI provider replacement.
- Validation performed: `composer validate --no-check-publish` passed with the existing `GPL` SPDX warning; `git diff --check` passed; `php -l` passed for project PHP files. The PHPUnit suite was not run.
