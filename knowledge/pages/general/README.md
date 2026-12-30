<!--
id: readme
tags: ''
-->

# Upgrade Status Loft Drupal Module

Provides project-specific configuration and checklist output for the [Upgrade Status](https://www.drupal.org/project/upgrade_status) module. This module is intended for development environments and depends on Upgrade Status.

## What It Does

- Creates `upgrade_status.neon` in the Composer project root on first use, normally when an Upgrade Status analyzer service is initialized or the summary form is built.
- Applies the root file when the analyzer service is initialized or the summary form is built. Drupal or Drush may initialize that service before a scan, including during an unrelated Drush command.
- Shows the active PHPStan configuration and a copyable `- [ ]` project checklist on the Upgrade Status summary form, grouped under a `###` heading for each parent folder (e.g. `### modules/contrib`, `### modules/custom`).
- Shows fix-now problems from each project's last scan (e.g. `- [ ] Token (token): fix 12 problems`), with later problems shown separately. Projects with nothing to fix now are checked off (`- [x]`) and listed last in their group. If any projects were last scanned before `upgrade_status.neon` changed, a note above the list says how many to rescan.
- Uses the same template, `templates/upgrade-status-loft-checklist.html.twig`, for the ASCII export on Upgrade Status versions that have one (not 5.x). Edit that file to change both.
- Warns when Upgrade Status's default template changes after the project configuration is created. The module does not sync the project file to the new template; review and merge any changes yourself.

Keep the root file under version control so its settings survive Composer operations. The active Upgrade Status template is rewritten from it when an analyzer is initialized; the module keeps a `.orig` copy of the latest unmodified template beside Upgrade Status's template so it can detect later changes.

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

The first application of the configuration creates `upgrade_status.neon` in the Composer project root. This normally happens when an Upgrade Status analyzer service is initialized or the summary form is built. Add project-specific PHPStan settings there. Drupal or Drush can initialize the analyzer before a scan, including during an unrelated Drush command. The module applies the project file when the analyzer is initialized and does not overwrite the project-root file.

Newly created files include a comment recording the default template's SHA-256 hash. If a later Upgrade Status update changes that template, the summary form and Upgrade Status Drush commands warn you to review the difference. Existing `upgrade_status.neon` files without that comment continue to work but cannot be checked for template changes; add the comment with a baseline hash if you want the warning.

On a non-Composer site, the file is placed directly in the Drupal root.

## Tests

This module is a small integration layer over Upgrade Status APIs. Validate it on the target site's Drupal and Upgrade Status versions, then run `php -l` on its PHP files. It does not currently include an automated cross-version test suite.