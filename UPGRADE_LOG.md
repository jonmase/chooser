# CakePHP Upgrade Log

## CakePHP 3.10.5 step

- Updated the CakePHP constraint and lockfile to CakePHP 3.10.5, the final 3.x release. No application code changes were required for this same-major upgrade.
- Updated `cakephp/plugin-installer` to 1.3.1 and allowed it in Composer's plugin policy so the existing CakePHP plugin install script works with Composer 2.
- CakePHP 3.x is end-of-life; continue the planned major-version migration after this compatibility step.
- CakePHP 3.10 supports PHP 5.6 through 7.4. The only installed local runtime is PHP 8.3.26, so this checkout cannot be run on its available PHP runtime during this stage. Composer is configured to resolve dependencies for PHP 7.4.33; use PHP 7.4 to run this intermediate version.
- The locked `adurolms/lti-tool-provider` v2.5.0 package could not be downloaded from its locked GitHub source (HTTP 404) during dependency installation. It was left unchanged as requested. A fresh Composer install remains blocked until the later LTI replacement or another source for this unchanged package is available.
- Composer reported 11 security advisories across 6 packages. They have not been addressed in this CakePHP 3.x-only step.
- `composer validate` reports pre-existing metadata warnings: `GPL` is not an SPDX license identifier and `cakephp/plugin-installer` uses an unbounded `*` constraint. These are unrelated to the framework bump and were left unchanged.
