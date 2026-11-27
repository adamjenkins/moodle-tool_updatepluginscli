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

namespace tool_updatepluginscli\local;

use core\plugin_manager;
use core\plugininfo\base;
use core\update\info;
use core\update\remote_info;

/**
 * Logic shared by the CLI scripts: flag parsing, the exclusion list and update selection.
 *
 * @package     tool_updatepluginscli
 * @copyright   2026 Adam Jenkins <adam@wisecat.net>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class updater {
    /** @var string Held back because the component matches an exclusion pattern. */
    const HELD_EXCLUDED = 'excluded';

    /** @var string Held back because the plugin folder is under version control. */
    const HELD_VCS = 'vcs';

    /** @var string[] Reasons plugin_manager::is_remote_plugin_installable() reports that have a lang string. */
    const KNOWN_REASONS = ['disabled', 'remoteunavailable', 'notwritableplugintype', 'notwritableplugin', 'cannotdowngrade'];

    /**
     * Parse a CLI boolean option as returned by cli_get_params().
     *
     * "--flag" gives true and "--no-flag" false; "--flag=value" gives the literal string, which is read here.
     *
     * @param mixed $value
     * @return bool|null null when the value is not a recognised boolean
     */
    public static function parse_bool($value): ?bool {
        if (is_bool($value)) {
            return $value;
        }
        if ($value === null) {
            return false;
        }
        $value = \core_text::strtolower(trim((string) $value));
        if (in_array($value, ['1', 'true', 'yes', 'on'], true)) {
            return true;
        }
        if (in_array($value, ['0', 'false', 'no', 'off'], true)) {
            return false;
        }
        return null;
    }

    /**
     * Split an exclusion list into patterns.
     *
     * Entries are separated by new lines, commas or spaces; "#" starts a comment that runs to the end of the line.
     * Entries without a wildcard are normalised to their frankenstyle name ("forum" becomes "mod_forum").
     *
     * @param string|null $text
     * @return string[] unique, lower-case patterns
     */
    public static function parse_patterns(?string $text): array {
        $patterns = [];
        foreach (preg_split('/\R/', (string) $text) as $line) {
            $line = preg_replace('/#.*$/', '', $line);
            foreach (preg_split('/[\s,]+/', $line, -1, PREG_SPLIT_NO_EMPTY) as $entry) {
                $entry = \core_text::strtolower($entry);
                if (strpos($entry, '*') === false && preg_match('/^[a-z0-9_]+$/', $entry)) {
                    $entry = \core_component::normalize_componentname($entry);
                }
                $patterns[$entry] = $entry;
            }
        }
        return array_values($patterns);
    }

    /**
     * Return the patterns that are not valid component names or wildcards.
     *
     * @param string[] $patterns
     * @return string[]
     */
    public static function get_invalid_patterns(array $patterns): array {
        return array_values(array_filter($patterns, fn($pattern) => !preg_match('/^[a-z0-9_*]+$/', $pattern)));
    }

    /**
     * The exclusion patterns in force: the site setting (which config.php may force) plus any given for this run.
     *
     * @param string|null $extra patterns from the --exclude option
     * @return string[]
     */
    public static function get_excluded_patterns(?string $extra = null): array {
        $configured = self::get_configured_list();
        return array_values(array_unique(array_merge(self::parse_patterns($configured), self::parse_patterns($extra))));
    }

    /**
     * The stored exclusion list, or the one config.php forces.
     *
     * config.php may give the list as a string or as an array of entries; get_config() would turn an array into
     * the word "Array", so a forced array is read directly.
     *
     * @return string entries separated by new lines or commas
     */
    public static function get_configured_list(): string {
        global $CFG;
        $forced = $CFG->forced_plugin_settings['tool_updatepluginscli']['excluded'] ?? null;
        if (is_array($forced)) {
            return implode("\n", array_map('strval', $forced));
        }
        return (string) get_config('tool_updatepluginscli', 'excluded');
    }

    /**
     * Return the first pattern that matches the component, if any. "*" matches any run of name characters.
     *
     * @param string $component
     * @param string[] $patterns
     * @return string|null
     */
    public static function match_pattern(string $component, array $patterns): ?string {
        foreach ($patterns as $pattern) {
            $regex = '/^' . str_replace('\*', '[a-z0-9_]*', preg_quote($pattern, '/')) . '$/';
            if (preg_match($regex, $component)) {
                return $pattern;
            }
        }
        return null;
    }

    /**
     * Say whether a plugin is held back from updating, and why.
     *
     * @param plugin_manager $pluginmanager
     * @param string $component
     * @param string[] $patterns exclusion patterns
     * @param bool $includevcs true to update plugins whose folder is under version control
     * @return array|null ['code' => self::HELD_*, 'detail' => matching pattern or VCS type], or null if not held back
     */
    public static function get_hold(plugin_manager $pluginmanager, string $component, array $patterns, bool $includevcs): ?array {
        $pattern = self::match_pattern($component, $patterns);
        if ($pattern !== null) {
            return ['code' => self::HELD_EXCLUDED, 'detail' => $pattern];
        }
        if (!$includevcs) {
            $vcs = $pluginmanager->plugin_external_source($component);
            if ($vcs) {
                return ['code' => self::HELD_VCS, 'detail' => $vcs];
            }
        }
        return null;
    }

    /**
     * Describe a hold for the console.
     *
     * @param array $hold as returned by get_hold()
     * @return string
     */
    public static function describe_hold(array $hold): string {
        return get_string('held' . $hold['code'], 'tool_updatepluginscli', $hold['detail']);
    }

    /**
     * Get the available update with the highest version, or null if there is none.
     *
     * @param base $plugin
     * @return info|null
     */
    public static function get_latest_update(base $plugin): ?info {
        $availableupdates = $plugin->available_updates();
        if (!$availableupdates) {
            return null;
        }
        $maxupdate = null;
        foreach ($availableupdates as $update) {
            if (!is_null($maxupdate) && $maxupdate->version > $update->version) {
                continue;
            }
            $maxupdate = $update;
        }
        return $maxupdate;
    }

    /**
     * Get the remote information needed to install an update, or false if it cannot be installed remotely.
     *
     * @param plugin_manager $pluginmanager
     * @param info $updateinfo
     * @param string|null $reason set to core's reason code when false is returned
     * @return remote_info|false
     */
    public static function get_remote_update(plugin_manager $pluginmanager, info $updateinfo, ?string &$reason = null) {
        $reason = null;
        if (!$pluginmanager->is_remote_plugin_installable($updateinfo->component, $updateinfo->version, $reason)) {
            return false;
        }
        $remoteinfo = $pluginmanager->get_remote_plugin_info($updateinfo->component, $updateinfo->version, true);
        if (!$remoteinfo) {
            $reason = 'remoteunavailable';
            return false;
        }
        return $remoteinfo;
    }

    /**
     * Describe why an update cannot be installed remotely.
     *
     * @param string|null $reason core's reason code
     * @return string
     */
    public static function describe_reason(?string $reason): string {
        if (in_array($reason, self::KNOWN_REASONS, true)) {
            return get_string('reason' . $reason, 'tool_updatepluginscli');
        }
        return get_string('reasonunknown', 'tool_updatepluginscli', (string) $reason);
    }
}
