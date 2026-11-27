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
 * Download updates
 *
 * @package     tool_updatepluginscli
 * @subpackage  cli
 * @copyright   2025 Adam Jenkins <adam@wisecat.net>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use tool_updatepluginscli\local\updater;

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/clilib.php');

// Get the cli options.
[$options, $unrecognized] = cli_get_params(
    [
        'help' => false,
        'custom' => null,
        'strict-all' => false,
        'override-config' => false,
        'exclude' => '',
        'include-vcs' => false,
        'force' => false,
    ],
    [
        'h' => 'help',
        'c' => 'custom',
    ],
);

if ($unrecognized) {
    $unrecognized = implode("\n\t", $unrecognized);
    cli_error(get_string('cliunknowoption', 'admin', $unrecognized));
}

if ($options['help']) {
    cli_writeln(get_string('clihelpdownload', 'tool_updatepluginscli'));
    exit(0);
}

foreach (['strict-all', 'override-config', 'include-vcs', 'force'] as $flag) {
    $options[$flag] = updater::parse_bool($options[$flag]);
    if ($options[$flag] === null) {
        cli_error(get_string('invalidbool', 'tool_updatepluginscli', $flag));
    }
}

if ($options['custom'] === true) {
    cli_error(get_string('customempty', 'tool_updatepluginscli'));
}
if ($options['force'] && !$options['custom']) {
    cli_error(get_string('forcewithoutcustom', 'tool_updatepluginscli'));
}

$patterns = updater::get_excluded_patterns($options['exclude'] === true ? '' : $options['exclude']);
if ($invalid = updater::get_invalid_patterns($patterns)) {
    cli_error(get_string('excludedinvalid', 'tool_updatepluginscli', implode(', ', $invalid)));
}

if (!\core\update\checker::instance()->enabled()) {
    cli_error(get_string('updatenotificationsdisabled', 'tool_updatepluginscli'));
}

if (!empty($CFG->disableupdateautodeploy)) {
    if (!$options['override-config']) {
        cli_error(get_string('autodeploydisabled', 'tool_updatepluginscli'));
    }
    // Overrides the value for this CLI run only; config.php is not changed.
    unset($CFG->disableupdateautodeploy);
    cli_writeln(get_string('autodeployoverridden', 'tool_updatepluginscli'));
}

$pluginmanager = \core\plugin_manager::instance();

/** @var \core\update\info[] $updates */
$updates = [];

if ($options['custom']) {
    $parts = explode(':', $options['custom']);
    $component = \core_component::normalize_componentname(trim($parts[0]));
    $version = isset($parts[1]) ? trim($parts[1]) : null;
    $plugininfo = $pluginmanager->get_plugin_info($component);
    if (!$plugininfo) {
        cli_error(get_string('pluginnotfound', 'tool_updatepluginscli', $component));
    }
    $hold = updater::get_hold($pluginmanager, $component, $patterns, $options['include-vcs']);
    if ($hold) {
        if (!$options['force']) {
            cli_error(get_string('customheld', 'tool_updatepluginscli', (object) [
                'component' => $component,
                'reason' => updater::describe_hold($hold),
            ]));
        }
        cli_writeln(get_string('customforced', 'tool_updatepluginscli', (object) [
            'component' => $component,
            'reason' => updater::describe_hold($hold),
        ]));
    }
    if ($version) {
        foreach ($plugininfo->available_updates() ?? [] as $update) {
            if ((string) $update->version === $version) {
                $updates[] = $update;
                break;
            }
        }
    } else if ($update = updater::get_latest_update($plugininfo)) {
        $updates[] = $update;
    }
} else {
    foreach ($pluginmanager->get_plugins(true) as $plugins) {
        foreach ($plugins as $plugin) {
            $update = updater::get_latest_update($plugin);
            if (!$update) {
                continue;
            }
            $hold = updater::get_hold($pluginmanager, $plugin->component, $patterns, $options['include-vcs']);
            if ($hold) {
                cli_writeln(get_string('heldback', 'tool_updatepluginscli', (object) [
                    'component' => $plugin->component,
                    'version' => $update->version,
                    'reason' => updater::describe_hold($hold),
                ]));
                continue;
            }
            $updates[] = $update;
        }
    }
}

/** @var \core\update\remote_info[] $installables */
$installables = [];
foreach ($updates as $update) {
    cli_write(get_string('preparing', 'tool_updatepluginscli', (object) [
        'component' => $update->component,
        'version' => $update->version,
    ]));
    $reason = null;
    $installable = updater::get_remote_update($pluginmanager, $update, $reason);
    if ($installable) {
        $installables[] = $installable;
        cli_writeln(get_string('ready', 'tool_updatepluginscli'));
    } else {
        cli_writeln(get_string('skipped', 'tool_updatepluginscli', updater::describe_reason($reason)));
        if ($options['strict-all']) {
            cli_error(get_string('strictstop', 'tool_updatepluginscli', $update->component));
        }
    }
}

if (!count($installables)) {
    cli_writeln(get_string('nothingtoinstall', 'tool_updatepluginscli'));
    exit(0);
}

cli_write(get_string('installing', 'tool_updatepluginscli'));
if (!$pluginmanager->install_plugins($installables, true, true)) {
    cli_error(get_string('installfailed', 'tool_updatepluginscli'));
}
cli_writeln(get_string('ok', 'tool_updatepluginscli'));
cli_writeln(get_string('installed', 'tool_updatepluginscli'));
