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

use core\update\info;

#[\PHPUnit\Framework\Attributes\CoversClass(updater::class)]
/**
 * Tests for the CLI updater helpers.
 *
 * @package     tool_updatepluginscli
 * @copyright   2026 Adam Jenkins <adam@wisecat.net>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers      \tool_updatepluginscli\local\updater
 */
final class updater_test extends \advanced_testcase {
    /**
     * Boolean flags read the strings cli_get_params() returns for --flag=value.
     */
    public function test_parse_bool(): void {
        foreach ([true, '1', 'true', 'TRUE', 'yes', 'on', ' On '] as $value) {
            $this->assertTrue(updater::parse_bool($value), var_export($value, true));
        }
        foreach ([false, null, '0', 'false', 'False', 'no', 'off'] as $value) {
            $this->assertFalse(updater::parse_bool($value), var_export($value, true));
        }
        foreach (['', 'maybe', '2', 'falsey'] as $value) {
            $this->assertNull(updater::parse_bool($value), var_export($value, true));
        }
    }

    /**
     * Lists split on lines, commas and spaces, drop comments and normalise plain names.
     */
    public function test_parse_patterns(): void {
        $text = "mod_quizgame  # our fork\nlocal_myco_*, block_HTML\n\n# whole-line comment\nforum, mod_forum\r\ntool_x tool_y";
        $this->assertSame(
            ['mod_quizgame', 'local_myco_*', 'block_html', 'mod_forum', 'tool_x', 'tool_y'],
            updater::parse_patterns($text)
        );
        $this->assertSame([], updater::parse_patterns(''));
        $this->assertSame([], updater::parse_patterns(null));
        $this->assertSame([], updater::parse_patterns("  # nothing here\n"));
    }

    /**
     * Entries with characters outside component names are reported.
     */
    public function test_get_invalid_patterns(): void {
        $patterns = updater::parse_patterns("mod_ok, local_*, mod/forum, bad-name, mod_é");
        $this->assertSame(['mod/forum', 'bad-name', 'mod_é'], updater::get_invalid_patterns($patterns));
        $this->assertSame([], updater::get_invalid_patterns(['mod_forum', '*', 'theme_*_child']));
    }

    /**
     * Wildcards match name characters only, and plain entries match whole components.
     */
    public function test_match_pattern(): void {
        $patterns = ['mod_quizgame', 'local_myco_*'];
        $this->assertSame('mod_quizgame', updater::match_pattern('mod_quizgame', $patterns));
        $this->assertSame('local_myco_*', updater::match_pattern('local_myco_reports', $patterns));
        $this->assertSame('local_myco_*', updater::match_pattern('local_myco_', $patterns));
        $this->assertNull(updater::match_pattern('mod_quizgame2', $patterns));
        $this->assertNull(updater::match_pattern('xmod_quizgame', $patterns));
        $this->assertNull(updater::match_pattern('local_mycoreports', $patterns));
        $this->assertNull(updater::match_pattern('mod_forum', []));
    }

    /**
     * The setting and the per-run list are merged.
     */
    public function test_get_excluded_patterns(): void {
        $this->resetAfterTest();
        $this->assertSame([], updater::get_excluded_patterns());
        set_config('excluded', "mod_quizgame\nlocal_myco_*", 'tool_updatepluginscli');
        $this->assertSame(['mod_quizgame', 'local_myco_*'], updater::get_excluded_patterns());
        $this->assertSame(
            ['mod_quizgame', 'local_myco_*', 'mod_reader'],
            updater::get_excluded_patterns('mod_reader,mod_quizgame')
        );
    }

    /**
     * A list config.php forces as an array is read entry by entry, not as the word "Array".
     */
    public function test_get_excluded_patterns_forced_array(): void {
        global $CFG;
        $this->resetAfterTest();
        $CFG->forced_plugin_settings['tool_updatepluginscli']['excluded'] = ['mod_scheduler', 'local_myco_*'];
        $this->assertSame(['mod_scheduler', 'local_myco_*'], updater::get_excluded_patterns());

        $CFG->forced_plugin_settings['tool_updatepluginscli']['excluded'] = 'mod_scheduler,local_x';
        $this->assertSame(['mod_scheduler', 'local_x'], updater::get_excluded_patterns());
    }

    /**
     * Exclusion wins over version control; version control holds back unless included.
     */
    public function test_get_hold(): void {
        $pluginmanager = $this->createMock(\core\plugin_manager::class);
        $pluginmanager->method('plugin_external_source')->willReturnMap([
            ['mod_quizgame', 'git'],
            ['mod_forum', false],
        ]);

        $this->assertSame(
            ['code' => updater::HELD_EXCLUDED, 'detail' => 'mod_quiz*'],
            updater::get_hold($pluginmanager, 'mod_quizgame', ['mod_quiz*'], false)
        );
        $this->assertSame(
            ['code' => updater::HELD_VCS, 'detail' => 'git'],
            updater::get_hold($pluginmanager, 'mod_quizgame', [], false)
        );
        $this->assertNull(updater::get_hold($pluginmanager, 'mod_quizgame', [], true));
        $this->assertNull(updater::get_hold($pluginmanager, 'mod_forum', ['mod_quiz*'], false));

        $this->assertSame(
            'excluded by "mod_quiz*"',
            updater::describe_hold(['code' => updater::HELD_EXCLUDED, 'detail' => 'mod_quiz*'])
        );
        $this->assertSame(
            'under version control (git)',
            updater::describe_hold(['code' => updater::HELD_VCS, 'detail' => 'git'])
        );
    }

    /**
     * The highest available version is picked whatever the order.
     */
    public function test_get_latest_update(): void {
        $plugin = $this->createMock(\core\plugininfo\base::class);
        $plugin->method('available_updates')->willReturn([
            new info('mod_x', ['version' => 2025010100]),
            new info('mod_x', ['version' => 2025030100]),
            new info('mod_x', ['version' => 2025020100]),
        ]);
        $this->assertSame(2025030100, updater::get_latest_update($plugin)->version);

        $none = $this->createMock(\core\plugininfo\base::class);
        $none->method('available_updates')->willReturn(null);
        $this->assertNull(updater::get_latest_update($none));
    }

    /**
     * Core's reason for refusing a remote install reaches the caller.
     */
    public function test_get_remote_update_reports_reason(): void {
        global $CFG;
        $this->resetAfterTest();
        $CFG->disableupdateautodeploy = true;

        $reason = 'stale';
        $update = new info('mod_forum', ['version' => 2099010100]);
        $result = updater::get_remote_update(\core\plugin_manager::instance(), $update, $reason);
        $this->assertFalse($result);
        $this->assertSame('disabled', $reason);
        $this->assertSame('installing from moodle.org is disabled', updater::describe_reason($reason));
        $this->assertSame('reason: odd', updater::describe_reason('odd'));
    }
}
