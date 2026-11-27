# Changes

## Unreleased

- New setting "Plugins never to update" (Site administration > Plugins > Admin tools > Update Plugins CLI): tick
  the additional plugins that `downloadupdates.php` must never update. The page shows a ready-made config.php line
  with a copy button, and says so when config.php defines the list. `--exclude` adds entries for one run.
- The settings page warns, with the config.php line to copy, while Moodle's own "Install this update" buttons are
  on: they ignore the list.
- A list given in config.php as a PHP array works as well as a string, and the page explains where to paste the line
  when config.php already has a `$CFG->forced_plugin_settings = [...]` block.
- Plugins whose folder is under version control (.git, .svn, CVS) are no longer overwritten; use
  `--include-vcs` to update them anyway. `--custom` on a held-back plugin needs `--force`.
- `fetchupdates.php` shows which updates are held back and why (text column, JSON fields).
- `--override-config=false` and `--strict-all=false` now mean false; unknown values are an error.
- With `$CFG->disableupdateautodeploy` set and no `--override-config`, the script now stops with a clear error.
- Skipped plugins now say why (for example "the plugin folder is not writable").
- A clear error when update notifications are disabled on the site.
- Messages are translatable; the plugin has an icon; automated tests cover Moodle 4.5 to 5.3.
