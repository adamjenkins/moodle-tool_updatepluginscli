# Update Plugins CLI #

CLI scripts to fetch and download plugins from Moodle plugin database.

## Installing via uploaded ZIP file ##

1. Log in to your Moodle site as an admin and go to _Site administration >
   Plugins > Install plugins_.
2. Upload the ZIP file with the plugin code. You should only be prompted to add
   extra details if your plugin type is not automatically detected.
3. Check the plugin validation report and finish the installation.

## Installing manually ##

The plugin can be also installed by putting the contents of this directory to

    {your/moodle/dirroot}/admin/tool/updatepluginscli

Afterwards, log in to your Moodle site as an admin and go to _Site administration >
Notifications_ to complete the installation.

Alternatively, you can run

    $ php admin/cli/upgrade.php

to complete the installation from the command line.

## Usage ##

There are two scripts: (1) fetch updates, (2) download and install updates. After downloading and installing
updates, upgrade the database by running `admin/cli/upgrade.php` or by visiting Site administration in a browser.

Paths below are relative to the Moodle code root. On Moodle 5.1 and later the plugin lives under `public/`
(`public/admin/tool/updatepluginscli/...`).

Boolean options accept `true`, `false`, `1`, `0`, `yes`, `no`, `on` or `off`; `--option` alone means true and
`--no-option` means false. Any other value is an error.

### 1. Fetch Updates ###

```
php admin/tool/updatepluginscli/cli/fetchupdates.php
```

Parameters:

- `--help` / `-h` prints the help.
- `--output` / `-o` (default: `text`) is the format of the list of available updates: `text`, `json` or `none`.
- `--fetch` (default: `true`): set to `false` to skip fetching and list the updates found by the last fetch.
- `--exclude` and `--include-vcs`: as for `downloadupdates.php`, so the list shows what it would hold back.

The text output has a "Held back" column, and the JSON output adds `heldback` (`excluded`, `vcs` or `null`) and
`heldbackdetail` (the matching pattern or the version-control type) to each update.

Examples:

Getting update information in JSON format without refetching:
```
php admin/tool/updatepluginscli/cli/fetchupdates.php -o=json --fetch=false
```

Fetching update information without listing it:
```
php admin/tool/updatepluginscli/cli/fetchupdates.php -o=none
```

### 2. Download Updates ###

```
php admin/tool/updatepluginscli/cli/downloadupdates.php
```

Parameters:

- `--custom` / `-c` updates only the named plugin, as `name` or `name:version`; without `:version` it takes the
  latest version found. For example: `--custom=mod_forum:2025041400` or `--custom=mod_forum`.
- `--strict-all` (default: `false`) stops with an error if any plugin cannot be downloaded.
- `--override-config` (default: `false`) ignores `$CFG->disableupdateautodeploy` for this run. config.php is not
  changed. Without it, a site with `$CFG->disableupdateautodeploy = true` stops with an error before downloading.
- `--exclude` holds back more components for this run, comma-separated, on top of the
  [stored list](#excluding-plugins-from-updates).
- `--include-vcs` (default: `false`) also updates plugins whose folder is under version control.
- `--force` (default: `false`, only with `--custom`) updates the named plugin even if it is excluded or under
  version control.

When a plugin cannot be installed, the script says why (for example "the plugin folder is not writable" or "the
installed version is newer").

Examples:

Download and install all fetched updates:
```
php admin/tool/updatepluginscli/cli/downloadupdates.php
```

Stop if any plugin cannot be installed:
```
php admin/tool/updatepluginscli/cli/downloadupdates.php --strict-all
```

On a site with `$CFG->disableupdateautodeploy = true` in config.php, override it for this run:
```
php admin/tool/updatepluginscli/cli/downloadupdates.php --override-config
```

Download and install the latest fetched version of one plugin (fetch first):
```
php admin/tool/updatepluginscli/cli/downloadupdates.php -c=local_codechecker
```

Download and install a given version of one plugin (fetch first):
```
php admin/tool/updatepluginscli/cli/downloadupdates.php -c=local_codechecker:2025091600
```

Hold back two more plugins for this run only:
```
php admin/tool/updatepluginscli/cli/downloadupdates.php --exclude=mod_quizgame,local_myco_*
```

### 3. Apply Updates ###

Use the script in Moodle core:
```
php admin/cli/upgrade.php
```

Add `--non-interactive` to confirm the upgrade without prompting:
```
php admin/cli/upgrade.php --non-interactive
```

Or go to Site administration in a browser to apply the updates.

## Excluding plugins from updates ##

`downloadupdates.php` never updates a plugin that is held back. A plugin is held back when:

1. **It is ticked in the exclusion list.** Go to _Site administration > Plugins > Admin tools > Update Plugins
   CLI > Plugins never to update_. The page lists every additional plugin on the site (the ones not part of
   standard Moodle) with a checkbox. Tick the ones that must stay at their installed version.

   To manage the list in config.php instead, copy the line shown under the checkboxes (the "Copy to clipboard"
   button). It follows the ticks, so it is always valid. **If config.php already has a
   `$CFG->forced_plugin_settings = [ ... ];` block, paste the line after that block**, because such a block replaces
   everything set before it (a line pasted above it is silently lost). Otherwise paste it above the line that loads
   `lib/setup.php`. For example:

   ```php
   $CFG->forced_plugin_settings = [
       'antivirus_clamav' => ['pathtoclam' => '/usr/bin/clamdscan'],   // An existing block, if any.
   ];
   $CFG->forced_plugin_settings['tool_updatepluginscli']['excluded'] = 'mod_quizgame,mod_scheduler';
   ```

   Adding `'tool_updatepluginscli' => ['excluded' => 'mod_quizgame,mod_scheduler'],` inside an existing block works
   too, and so does an array of components instead of the comma-separated string.

   The page then says the list is defined in config.php, shows what it holds back and disables the boxes. A
   config.php value may also use new lines, `#` comments and `*` wildcards (`local_myco_*`).
   `--exclude` adds entries for one run.
2. **Its folder is under version control** (`.git`, `.svn` or `CVS`, as Moodle's plugins overview reports it).
   Installing from moodle.org would replace the checkout, so these are skipped unless `--include-vcs` is given.

**Moodle's own update buttons ignore the list.** Site administration > Plugins > Plugins overview offers "Install
this update" and "Update all" for any plugin with a newer version on moodle.org, ticked or not; core has no way for a
plugin to veto them. To make sure a ticked plugin is never updated, turn those buttons off in config.php, so that
only this CLI installs updates:

```php
$CFG->disableupdateautodeploy = true;
```

and run `downloadupdates.php` with `--override-config`. The settings page shows this line, with a copy button, while
the buttons are on.

Plugins committed into a site-wide git repository (rather than having their own `.git` folder) are not detected as
under version control; tick them.

In a full run, held-back plugins are listed as "Holding back ..." and skipped, and they do not count as failures
for `--strict-all`. Naming a held-back plugin with `--custom` is an error unless `--force` is given.

## Credits ##

Originally written by Ponlawat Weerapanpisit ([ponlawat-w](https://github.com/ponlawat-w)), commissioned by Adam
Jenkins, who now maintains it. The original repository is
[ponlawat-w/moodle-tool_updatepluginscli](https://github.com/ponlawat-w/moodle-tool_updatepluginscli).

## License ##

2025 Adam Jenkins <adam@wisecat.net>

This program is free software: you can redistribute it and/or modify it under
the terms of the GNU General Public License as published by the Free Software
Foundation, either version 3 of the License, or (at your option) any later
version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY
WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A
PARTICULAR PURPOSE.  See the GNU General Public License for more details.

You should have received a copy of the GNU General Public License along with
this program.  If not, see <https://www.gnu.org/licenses/>.
