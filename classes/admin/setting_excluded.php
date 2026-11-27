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

namespace tool_updatepluginscli\admin;

use tool_updatepluginscli\local\updater;

/**
 * Admin setting listing the site's additional plugins as checkboxes: the ticked ones are never updated by the CLI.
 *
 * The value is stored as a comma-separated list of components, the format a config.php override uses too. When
 * config.php forces the value, the page says so and lists what it holds back; otherwise it offers the exact
 * config.php line for the current selection.
 *
 * @package     tool_updatepluginscli
 * @copyright   2026 Adam Jenkins <adam@wisecat.net>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_excluded extends \admin_setting_configmulticheckbox {
    /**
     * Constructor.
     *
     * @param string $name unique setting name, plugin/name
     * @param string|\lang_string $visiblename
     * @param string|\lang_string $description
     */
    public function __construct($name, $visiblename, $description) {
        parent::__construct($name, $visiblename, $description, [], null);
    }

    /**
     * Load the installed plugins that are not part of standard Moodle, labelled "Name (component)".
     *
     * @return bool
     */
    public function load_choices() {
        if (is_array($this->choices)) {
            return true;
        }
        $choices = [];
        foreach (\core\plugin_manager::instance()->get_plugins() as $plugins) {
            foreach ($plugins as $plugin) {
                if ($plugin->is_standard()) {
                    continue;
                }
                $choices[$plugin->component] = get_string('excludedchoice', 'tool_updatepluginscli', (object) [
                    'name' => $plugin->displayname,
                    'component' => $plugin->component,
                ]);
            }
        }
        \core_collator::asort($choices);
        $this->choices = $choices;
        return true;
    }

    /**
     * Read the stored or forced list; a forced value may use new lines, comments and wildcards.
     *
     * @return array|null component or pattern => 1
     */
    public function get_setting() {
        if ($this->is_readonly()) {
            return array_fill_keys(updater::parse_patterns(updater::get_configured_list()), 1);
        }
        $result = $this->config_read($this->name);
        if (is_null($result)) {
            return null;
        }
        return array_fill_keys(updater::parse_patterns($result), 1);
    }

    /**
     * Save the ticked plugins; also stores an empty list on a site with no additional plugins.
     *
     * @param array $data checkbox key => value
     * @return string empty on success, or the error message
     */
    public function write_setting($data) {
        if (!is_array($data)) {
            return '';
        }
        $this->load_choices();
        unset($data['xxxxx']);
        $result = [];
        foreach ($data as $key => $value) {
            if ($value && array_key_exists($key, $this->choices)) {
                $result[] = $key;
            }
        }
        return $this->config_write($this->name, implode(',', $result)) ? '' : get_string('errorsetting', 'admin');
    }

    /**
     * The config.php line that forces the given list.
     *
     * @param string[] $components
     * @return string
     */
    public static function get_config_line(array $components): string {
        return self::config_line_prefix() . implode(',', $components) . "';";
    }

    /**
     * The part of the config.php line before the list.
     *
     * @return string
     */
    protected static function config_line_prefix(): string {
        return "\$CFG->forced_plugin_settings['tool_updatepluginscli']['excluded'] = '";
    }

    /**
     * Render the checkboxes, then either the config.php notice or the line to copy.
     *
     * @param mixed $data array of component => 1, or null
     * @param string $query
     * @return string
     */
    public function output_html($data, $query = '') {
        global $CFG, $OUTPUT;

        $this->load_choices();
        $data = is_array($data) ? $data : [];
        $patterns = array_keys($data);
        $forced = $this->is_readonly();

        $options = [];
        $checked = [];
        foreach ($this->choices as $key => $label) {
            $ischecked = updater::match_pattern($key, $patterns) !== null;
            if ($ischecked) {
                $checked[] = $key;
            }
            $options[] = ['key' => $key, 'checked' => $ischecked, 'label' => highlightfast($query, s($label))];
        }

        $context = [
            'id' => $this->get_id(),
            'name' => $this->get_full_name(),
            'readonly' => $forced,
            'options' => $options,
            'hasoptions' => !empty($options),
            'forced' => $forced,
            'forcedlist' => implode(', ', $patterns),
            'line' => self::get_config_line($checked),
            'lineprefix' => self::config_line_prefix(),
            'linesuffix' => "';",
            'webdeploy' => empty($CFG->disableupdateautodeploy),
            'webdeployline' => '$CFG->disableupdateautodeploy = true;',
        ];
        $element = $OUTPUT->render_from_template('tool_updatepluginscli/setting_excluded', $context);

        return format_admin_setting(
            $this,
            $this->visiblename,
            $element,
            $this->description,
            false,
            '',
            get_string('none'),
            $query
        );
    }
}
