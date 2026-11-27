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
 * Plugin library.
 *
 * @package     tool_updatepluginscli
 * @copyright   2025 Adam Jenkins <adam@wisecat.net>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Get update info with the highest version value, or null if no updates available.
 *
 * Kept for backwards compatibility; new code should use \tool_updatepluginscli\local\updater::get_latest_update().
 *
 * @param \core\plugininfo\base $plugin
 * @return \core\update\info|null
 */
function tool_updatepluginscli_getlatestupdate($plugin) {
    return \tool_updatepluginscli\local\updater::get_latest_update($plugin);
}

/**
 * Get remote update info from an update info, or false if remote plugin is not installable.
 *
 * Kept for backwards compatibility; new code should use \tool_updatepluginscli\local\updater::get_remote_update().
 *
 * @param \core\plugin_manager $pluginmanager
 * @param \core\update\info $updateinfo
 * @return \core\update\remote_info|bool
 */
function tool_updatepluginscli_getremoteupdate($pluginmanager, $updateinfo) {
    return \tool_updatepluginscli\local\updater::get_remote_update($pluginmanager, $updateinfo);
}
