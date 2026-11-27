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
 * Fetch updates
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
        'output' => 'text',
        'fetch' => true,
        'exclude' => '',
        'include-vcs' => false,
    ],
    [
        'h' => 'help',
        'o' => 'output',
    ],
);

if ($unrecognized) {
    $unrecognized = implode("\n\t", $unrecognized);
    cli_error(get_string('cliunknowoption', 'admin', $unrecognized));
}

if ($options['help']) {
    cli_writeln(get_string('clihelpfetch', 'tool_updatepluginscli'));
    exit(0);
}

$output = $options['output'];
if (!in_array($output, ['text', 'json', 'none'], true)) {
    cli_error(get_string('invalidoutput', 'tool_updatepluginscli', $output));
}

foreach (['fetch', 'include-vcs'] as $flag) {
    $options[$flag] = updater::parse_bool($options[$flag]);
    if ($options[$flag] === null) {
        cli_error(get_string('invalidbool', 'tool_updatepluginscli', $flag));
    }
}

$patterns = updater::get_excluded_patterns($options['exclude'] === true ? '' : $options['exclude']);
if ($invalid = updater::get_invalid_patterns($patterns)) {
    cli_error(get_string('excludedinvalid', 'tool_updatepluginscli', implode(', ', $invalid)));
}

if (!\core\update\checker::instance()->enabled()) {
    cli_error(get_string('updatenotificationsdisabled', 'tool_updatepluginscli'));
}

if ($options['fetch']) {
    $output != 'json' && cli_write(get_string('fetching', 'tool_updatepluginscli'));
    \core\update\checker::instance()->fetch();
    $output != 'json' && cli_writeln(get_string('done', 'tool_updatepluginscli'));
} else {
    $output != 'json' && cli_writeln(get_string('fetchskipped', 'tool_updatepluginscli'));
}

if ($output == 'none') {
    cli_writeln(get_string('finished', 'tool_updatepluginscli'));
    exit(0);
}

$pluginmanager = \core\plugin_manager::instance();
$updatableplugins = [];
foreach ($pluginmanager->get_plugins(true) as $plugins) {
    foreach ($plugins as $plugin) {
        $availableupdates = $plugin->available_updates();
        if (!$availableupdates) {
            continue;
        }
        $hold = updater::get_hold($pluginmanager, $plugin->component, $patterns, $options['include-vcs']);
        foreach ($availableupdates as $update) {
            $updatableplugins[] = [$update, $hold];
        }
    }
}

if ($output == 'json') {
    $json = [];
    foreach ($updatableplugins as [$updateinfo, $hold]) {
        $json[] = array_merge((array) $updateinfo, [
            'heldback' => $hold ? $hold['code'] : null,
            'heldbackdetail' => $hold ? $hold['detail'] : null,
        ]);
    }
    cli_writeln(json_encode($json));
    exit(0);
}

if (!count($updatableplugins)) {
    cli_writeln(get_string('noupdates', 'tool_updatepluginscli'));
    exit(0);
}
cli_writeln(get_string('fetchheader', 'tool_updatepluginscli'));
foreach ($updatableplugins as [$updateinfo, $hold]) {
    $name = $updateinfo->component;
    $pluginname = get_string('pluginname', $name);
    $version = isset($updateinfo->version) ? $updateinfo->version : '-';
    $release = isset($updateinfo->release) ? $updateinfo->release : '-';
    $maturity = isset($updateinfo->maturity) ? get_string('maturity' . $updateinfo->maturity, 'core_admin') : '-';
    $heldback = $hold ? updater::describe_hold($hold) : '-';
    cli_writeln("{$name}\t{$pluginname}\t{$version}\t{$release}\t{$maturity}\t{$heldback}");
}
