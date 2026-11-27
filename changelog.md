# Changelog

All notable changes to `tool_updatepluginscli` are documented in this file.

## [1.1.0] - 2026-11-27

### Added

- Admin setting `tool_updatepluginscli/excluded`: a checkbox per additional plugin; ticked plugins are held back
  by `downloadupdates.php`. It shows a copyable `$CFG->forced_plugin_settings` line for the current ticks, and a
  notice (with the forced entries, wildcards included) when config.php defines it. `--exclude` adds entries per run.
- Warning on the settings page, with a copyable `$CFG->disableupdateautodeploy = true;` line, while core's web update
  buttons can install updates (they ignore the list).
- `updater::get_configured_list()`: a list forced in config.php as an array is read entry by entry (`get_config()`
  turned it into "Array", which silently excluded nothing).
- Plugins under version control are held back unless `--include-vcs` is given; `--force` lets `--custom`
  update a held-back plugin.
- `fetchupdates.php`: "Held back" column, and `heldback`/`heldbackdetail` in JSON output; `--exclude` and
  `--include-vcs` options.
- `classes/local/updater.php`, PHPUnit tests, `pix/icon.svg`, `$plugin->supported = [405, 503]`.

### Changed

- Boolean options accept true/false/1/0/yes/no/on/off; any other value is an error (`--strict-all=false`
  used to turn strict mode on, and `--override-config=false` used to override).
- `$CFG->disableupdateautodeploy` without `--override-config` stops with an error; the old warning had the
  setting backwards.
- Skip messages give core's reason; a site with update notifications disabled gets an explicit error.
- All console messages are lang strings.
- CI: moodle-plugin-ci on Moodle 4.5-5.3 with PHPUnit; releases publish through `moodle-release.yml` on
  `v*` tags (the `release`-branch workflow was removed).
