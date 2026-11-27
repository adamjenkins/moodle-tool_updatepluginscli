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

/**
 * Tests for the excluded-plugins checkbox setting and its settings page.
 *
 * @package     tool_updatepluginscli
 * @copyright   2026 Adam Jenkins <adam@wisecat.net>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers      \tool_updatepluginscli\admin\setting_excluded
 */
#[\PHPUnit\Framework\Attributes\CoversClass(setting_excluded::class)]
final class setting_excluded_test extends \advanced_testcase {
    /**
     * Load the admin library the setting classes live in.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        parent::setUpBeforeClass();
    }

    /**
     * Create the setting as settings.php does.
     *
     * @return setting_excluded
     */
    protected function make_setting(): setting_excluded {
        return new setting_excluded('tool_updatepluginscli/excluded', 'Plugins never to update', '');
    }

    /**
     * Only plugins that are not part of standard Moodle are offered.
     */
    public function test_choices_are_additional_plugins_only(): void {
        $setting = $this->make_setting();
        $setting->load_choices();
        $this->assertArrayHasKey('tool_updatepluginscli', $setting->choices);
        $this->assertArrayNotHasKey('mod_forum', $setting->choices);
        $this->assertArrayNotHasKey('tool_phpunit', $setting->choices);
        $this->assertStringContainsString('(tool_updatepluginscli)', $setting->choices['tool_updatepluginscli']);
    }

    /**
     * Ticked plugins are stored comma-separated; unknown keys are dropped.
     */
    public function test_write_and_read(): void {
        $this->resetAfterTest();
        $setting = $this->make_setting();
        $this->assertSame('', $setting->write_setting(['xxxxx' => 1, 'tool_updatepluginscli' => 1, 'mod_forum' => 1]));
        $this->assertSame('tool_updatepluginscli', get_config('tool_updatepluginscli', 'excluded'));
        $this->assertSame(['tool_updatepluginscli' => 1], $setting->get_setting());

        $this->assertSame('', $setting->write_setting(['xxxxx' => 1]));
        $this->assertSame('', get_config('tool_updatepluginscli', 'excluded'));
        $this->assertSame([], $setting->get_setting());
    }

    /**
     * The config.php line sets exactly the given list.
     */
    public function test_get_config_line(): void {
        $line = setting_excluded::get_config_line(['mod_a', 'local_b']);
        $this->assertSame("\$CFG->forced_plugin_settings['tool_updatepluginscli']['excluded'] = 'mod_a,local_b';", $line);
    }

    /**
     * Not forced: the page shows ticked boxes, the matching config.php line and the copy button.
     */
    public function test_page_not_forced(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('excluded', 'tool_updatepluginscli', 'tool_updatepluginscli');

        $html = $this->render_page();
        $this->assertMatchesRegularExpression(
            '/name="s_tool_updatepluginscli_excluded\[tool_updatepluginscli\]"[^>]*checked/',
            $html
        );
        $this->assertStringNotContainsString('s_tool_updatepluginscli_excluded[mod_forum]', $html);
        $this->assertStringContainsString(
            s("\$CFG->forced_plugin_settings['tool_updatepluginscli']['excluded'] = 'tool_updatepluginscli';"),
            $html
        );
        $this->assertStringContainsString('data-action="copytoclipboard"', $html);
        $this->assertStringNotContainsString('defined in config.php', $html);
        $this->assertStringNotContainsString('[[', $html);
    }

    /**
     * The page warns that Moodle's own update buttons ignore the list, only while they can install updates.
     */
    public function test_web_update_warning(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->setAdminUser();

        $CFG->disableupdateautodeploy = false;
        $html = $this->render_page();
        $this->assertStringContainsString('ignore this list', $html);
        $this->assertStringContainsString('$CFG-&gt;disableupdateautodeploy = true;', $html);

        $CFG->disableupdateautodeploy = true;
        $html = $this->render_page();
        $this->assertStringNotContainsString('ignore this list', $html);
    }

    /**
     * Forced by config.php: the page says so, lists every entry (wildcards too), and the boxes are disabled.
     */
    public function test_page_forced(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->setAdminUser();
        $CFG->forced_plugin_settings['tool_updatepluginscli']['excluded'] = "tool_update*  # ours\nmod_notinstalled";

        $html = $this->render_page();
        $this->assertStringContainsString('This list is defined in config.php', $html);
        $this->assertStringContainsString('tool_update*, mod_notinstalled', $html);
        $this->assertMatchesRegularExpression(
            '/name="s_tool_updatepluginscli_excluded\[tool_updatepluginscli\]"[^>]*disabled[^>]*checked/',
            $html
        );
        $this->assertStringNotContainsString('_configline"', $html);
        $this->assertStringNotContainsString('[[', $html);
    }

    /**
     * A list forced as an array is shown and applied entry by entry.
     */
    public function test_page_forced_array(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->setAdminUser();
        $CFG->forced_plugin_settings['tool_updatepluginscli']['excluded'] = ['tool_updatepluginscli', 'mod_other'];

        $html = $this->render_page();
        $this->assertStringContainsString('tool_updatepluginscli, mod_other', $html);
        $this->assertStringNotContainsString('Array', $html);
        $this->assertMatchesRegularExpression(
            '/name="s_tool_updatepluginscli_excluded\[tool_updatepluginscli\]"[^>]*disabled[^>]*checked/',
            $html
        );
    }

    /**
     * Render the plugin's settings page.
     *
     * @return string
     */
    protected function render_page(): string {
        $page = admin_get_root(true, true)->locate('tool_updatepluginscli');
        $this->assertInstanceOf(\admin_settingpage::class, $page);
        return $page->output_html();
    }
}
