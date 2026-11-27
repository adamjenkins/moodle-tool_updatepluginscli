<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Plugin strings are defined here.
 *
 * @package     tool_updatepluginscli
 * @category    string
 * @copyright   2025 Adam Jenkins <adam@wisecat.net>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['autodeploydisabled'] = '$CFG->disableupdateautodeploy is set to true in config.php, so Moodle will not install plugins from moodle.org. Add --override-config to override it for this run only.';
$string['autodeployoverridden'] = '$CFG->disableupdateautodeploy is set in config.php and is overridden for this run (config.php is not changed).';
$string['clihelpdownload'] = 'Downloads and installs the available plugin updates found by the last fetch.

Options:
-h, --help
    Print this help.
-c, --custom=COMPONENT[:VERSION]
    Update only this plugin, to the given version or, without one, to the latest version found.
    Example: --custom=mod_forum:2025041400 or --custom=mod_forum
--strict-all[=true|false]
    Stop with an error if any plugin cannot be downloaded. Default: false.
--override-config[=true|false]
    Ignore $CFG->disableupdateautodeploy for this run (config.php is not changed). Default: false.
--exclude=PATTERNS
    Comma-separated components to hold back for this run, in addition to the "Plugins never to update"
    setting. A * matches any part of a name, for example local_myco_*.
--include-vcs[=true|false]
    Also update plugins whose folder is under version control (.git, .svn, CVS). Default: false, as
    installing from moodle.org replaces the checkout.
--force[=true|false]
    With --custom only: update the plugin even if it is excluded or under version control. Default: false.

Boolean options accept true, false, 1, 0, yes, no, on or off, and --no-<option> means false.
Run admin/cli/upgrade.php afterwards to upgrade the database.';
$string['clihelpfetch'] = 'Fetches the available plugin updates from moodle.org and lists them.

Options:
-h, --help
    Print this help.
-o, --output=text|json|none
    Format of the list of available updates. Default: text.
--fetch[=true|false]
    Set to false to skip fetching and list the updates found by the last fetch. Default: true.
--exclude=PATTERNS
    Comma-separated components to report as held back, in addition to the "Plugins never to update"
    setting, as downloadupdates.php would with the same option.
--include-vcs[=true|false]
    Do not report plugins under version control as held back. Default: false.

Boolean options accept true, false, 1, 0, yes, no, on or off, and --no-<option> means false.';
$string['customempty'] = '--custom needs a value: --custom=COMPONENT or --custom=COMPONENT:VERSION.';
$string['customforced'] = 'Updating {$a->component} although it is held back, because --force was given: {$a->reason}.';
$string['customheld'] = '{$a->component} is held back: {$a->reason}. Add --force to update it anyway.';
$string['done'] = 'DONE';
$string['excluded'] = 'Plugins never to update';
$string['excluded_desc'] = 'Tick the plugins that the command-line updater (downloadupdates.php) must never update. Only additional plugins, the ones not part of standard Moodle, are listed. Plugins whose folder is under version control (.git, .svn, CVS) are held back as well, whether ticked or not, unless --include-vcs is given.';
$string['excludedchoice'] = '{$a->name} ({$a->component})';
$string['excludedconfigline'] = 'To manage this list in config.php instead, which locks it on this page, copy this line into config.php. It follows the ticks above. If config.php already has a line starting <code>$CFG->forced_plugin_settings = [</code>, paste this one after that line\'s closing <code>];</code>, because that line replaces everything set before it. Otherwise paste it above the line that loads lib/setup.php.';
$string['excludedcopy'] = 'Copy to clipboard';
$string['excludedforced'] = 'This list is defined in config.php ($CFG->forced_plugin_settings), so it cannot be changed here. The updater holds back:';
$string['excludedforcedempty'] = 'nothing (config.php sets an empty list).';
$string['excludedinvalid'] = 'These entries are not component names or patterns: {$a}. Use lower-case letters, digits, _ and *.';
$string['excludednoplugins'] = 'There are no additional plugins on this site.';
$string['excludedwebwarning'] = 'Moodle\'s own update buttons (Site administration > Plugins > Plugins overview: "Install this update", "Update all") ignore this list and can still update a ticked plugin. To turn them off, so that only this command-line updater installs updates, add this line to config.php, and run downloadupdates.php with --override-config:';
$string['fetchheader'] = 'Component	Name	New version	New release	Maturity	Held back';
$string['fetching'] = 'Fetching updates...';
$string['fetchskipped'] = 'Fetching skipped.';
$string['finished'] = 'Finished.';
$string['forcewithoutcustom'] = '--force can only be used with --custom.';
$string['heldback'] = 'Holding back {$a->component} ({$a->version}): {$a->reason}.';
$string['heldexcluded'] = 'excluded by "{$a}"';
$string['heldvcs'] = 'under version control ({$a})';
$string['installed'] = 'Plugins have been installed. Run admin/cli/upgrade.php or visit Site administration to upgrade the database.';
$string['installfailed'] = 'The plugin manager could not install the plugins.';
$string['installing'] = 'Installing...';
$string['invalidbool'] = 'Invalid value for --{$a}: use true, false, 1, 0, yes, no, on or off.';
$string['invalidoutput'] = 'Invalid output format "{$a}": use text, json or none.';
$string['nothingtoinstall'] = 'There are no plugins to install.';
$string['noupdates'] = 'There are no plugins to update.';
$string['ok'] = 'OK';
$string['pluginname'] = 'Update Plugins CLI';
$string['pluginnotfound'] = 'Plugin {$a} is not installed.';
$string['preparing'] = 'Preparing {$a->component} ({$a->version})...';
$string['privacy:metadata'] = 'This plugin does not store any privacy data.';
$string['ready'] = 'READY';
$string['reasoncannotdowngrade'] = 'the installed version is newer';
$string['reasondisabled'] = 'installing from moodle.org is disabled';
$string['reasonnotwritableplugin'] = 'the plugin folder is not writable';
$string['reasonnotwritableplugintype'] = 'the plugin type folder is not writable';
$string['reasonremoteunavailable'] = 'this version is not available from moodle.org';
$string['reasonunknown'] = 'reason: {$a}';
$string['skipped'] = 'SKIPPED ({$a})';
$string['strictstop'] = 'Stopping because {$a} cannot be updated and --strict-all is set.';
$string['updatenotificationsdisabled'] = 'Update notifications are disabled on this site ($CFG->disableupdatenotifications), so no updates can be fetched or listed.';
