<!--
id: changelog
tags: ''
-->

# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.0.1] - 2026-12-30

### Added

- Added project-root `upgrade_status.neon` handling for Upgrade Status UI and Drush analysis.
- Added an Upgrade Status summary checklist, grouped by each project's parent folder, with fix-now and later counts, a note when results predate `upgrade_status.neon`, and the same ASCII export template where supported.
- Added visible configuration failures and warnings when Upgrade Status's default template changes; the project configuration is not automatically synchronized.
- Added Drupal 9–12 and Composer package metadata.
