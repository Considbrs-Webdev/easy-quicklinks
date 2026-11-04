<?php

declare(strict_types=1);

namespace EasyQuicklinks\Tests;

use EasyQuicklinks\Admin\SettingsPage;
use EasyQuicklinks\PostTypes;

class SettingsPageTest extends \WP_UnitTestCase
{
    public function set_up(): void
    {
        parent::set_up();
        register_post_type('book', ['public' => true, 'show_ui' => true]);
    }

    public function tear_down(): void
    {
        unregister_post_type('book');
        delete_option(PostTypes::OPTION_KEY);
        parent::tear_down();
    }

    public function test_sanitize_keeps_selectable_types(): void
    {
        $this->assertSame(['page', 'book'], (new SettingsPage())->sanitize(['page', 'book']));
    }

    public function test_sanitize_drops_unknown_and_unselectable_types(): void
    {
        $result = (new SettingsPage())->sanitize(['page', 'attachment', 'nonexistent', '<script>']);

        $this->assertSame(['page'], $result);
    }

    public function test_sanitize_returns_an_empty_list_when_nothing_is_submitted(): void
    {
        $this->assertSame([], (new SettingsPage())->sanitize(null));
        $this->assertSame([], (new SettingsPage())->sanitize('page'));
    }

    public function test_the_registered_setting_is_sanitized_when_saved(): void
    {
        (new SettingsPage())->registerSettings();

        update_option(PostTypes::OPTION_KEY, ['book', 'bogus']);

        $this->assertSame(['book'], PostTypes::enabled());
        $this->assertSame(['book'], get_option(PostTypes::OPTION_KEY));
    }

    public function test_the_settings_page_requires_manage_options(): void
    {
        wp_set_current_user(self::factory()->user->create(['role' => 'editor']));

        $this->expectException(\WPDieException::class);

        (new SettingsPage())->render();
    }

    public function test_the_settings_page_lists_the_post_types(): void
    {
        wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
        update_option(PostTypes::OPTION_KEY, ['book']);
        (new SettingsPage())->registerSettings();

        ob_start();
        (new SettingsPage())->render();
        $html = (string) ob_get_clean();

        $this->assertMatchesRegularExpression('/value="book"\s+checked=\'checked\'/', $html);
        $this->assertDoesNotMatchRegularExpression('/value="page"\s+checked/', $html);
    }
}
