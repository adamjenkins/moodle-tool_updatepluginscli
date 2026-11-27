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
 * Plugin settings.
 *
 * @package     tool_updatepluginscli
 * @copyright   2026 Adam Jenkins <adam@wisecat.net>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('tool_updatepluginscli', new lang_string('pluginname', 'tool_updatepluginscli'));
    $settings->add(new \tool_updatepluginscli\admin\setting_excluded(
        'tool_updatepluginscli/excluded',
        new lang_string('excluded', 'tool_updatepluginscli'),
        new lang_string('excluded_desc', 'tool_updatepluginscli')
    ));
    $ADMIN->add('tools', $settings);
}
