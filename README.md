# Upgrade Status Loft Drupal Module

Provides project-specific configuration and checklist output for the [Upgrade Status](https://www.drupal.org/project/upgrade_status) module. This module is intended for development environments and depends on Upgrade Status.

## What It Does

- Creates `upgrade_status.neon` in the Composer project root from Upgrade Status's default template on first analyzer use.
- Applies changes from the root file to Upgrade Status before analysis, including scans started by Drush.
- Shows the active PHPStan configuration and a copyable `- [ ]` project checklist on the Upgrade Status summary form, grouped under a `###` heading for each parent folder (e.g. `### modules/contrib`, `### modules/custom`).
- Shows each project's total problems from its last scan (e.g. `- [ ] Token (token): fix 12 problems`), or that it has not been scanned. Projects with no problems are checked off (`- [x]`) and listed last in their group.
- Uses the same template, `templates/upgrade-status-loft-checklist.html.twig`, for the ASCII export on Upgrade Status versions that have one (not 5.x). Edit that file to change both.

The module does not edit Upgrade Status's source files permanently; the active template is updated from `upgrade_status.neon` when an analyzer is initialized. Keep the root file under version control so its settings survive Composer operations.

## Install With Composer

Add the local package as a path repository to the site's root `composer.json`:

```json
{
  "repositories": {
    "upgrade_status_loft": {
      "type": "path",
      "url": "/Users/aklump/Code/Packages/drupal/upgrade_status_loft/app",
      "options": {
        "symlink": true
      }
    }
  }
}
```

Then install the module and Upgrade Status as development dependencies:

```shell
composer require --dev drupal/upgrade_status aklump_drupal/upgrade_status_loft:@dev
drush en upgrade_status_loft
```

The module declares Drupal 9, 10, 11 and 12 compatibility. Make sure the installed Upgrade Status release supports the site's Drupal core version.

## Configuration

The first Upgrade Status analysis creates `upgrade_status.neon` in the Composer project root. Add project-specific PHPStan settings there. The module copies that file into Upgrade Status's active template before UI and Drush analyses; it does not overwrite the project-root file.

On a non-Composer site, the file is placed directly in the Drupal root.

## Tests

This module is a small integration layer over Upgrade Status APIs. Validate it on the target site's Drupal and Upgrade Status versions, then run `php -l` on its PHP files. It does not currently include an automated cross-version test suite.