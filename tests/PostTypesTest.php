<?php

declare(strict_types=1);

namespace EasyQuicklinks\Tests;

use EasyQuicklinks\PostTypes;

class PostTypesTest extends \WP_UnitTestCase
{
    public function set_up(): void
    {
        parent::set_up();
        register_post_type('book', ['public' => true, 'show_ui' => true]);
        register_post_type('hidden_type', ['public' => false, 'show_ui' => true]);
    }

    public function tear_down(): void
    {
        unregister_post_type('book');
        unregister_post_type('hidden_type');
        delete_option(PostTypes::OPTION_KEY);
        parent::tear_down();
    }

    public function test_pages_are_enabled_by_default(): void
    {
        delete_option(PostTypes::OPTION_KEY);

        $this->assertSame(['page'], PostTypes::enabled());
    }

    public function test_saved_post_types_are_used(): void
    {
        update_option(PostTypes::OPTION_KEY, ['page', 'book']);

        $this->assertSame(['page', 'book'], PostTypes::enabled());
        $this->assertTrue(PostTypes::isEnabled('book'));
    }

    public function test_an_empty_selection_disables_everything(): void
    {
        update_option(PostTypes::OPTION_KEY, []);

        $this->assertSame([], PostTypes::enabled());
        $this->assertFalse(PostTypes::isEnabled('page'));
    }

    public function test_unregistered_post_types_are_dropped(): void
    {
        update_option(PostTypes::OPTION_KEY, ['page', 'gone']);

        $this->assertSame(['page'], PostTypes::enabled());
    }

    public function test_corrupt_option_falls_back_to_default(): void
    {
        update_option(PostTypes::OPTION_KEY, 'page');

        $this->assertSame(['page'], PostTypes::enabled());
    }

    public function test_filter_can_override_the_selection(): void
    {
        add_filter('easy_quicklinks_post_types', static fn (): array => ['book']);

        $this->assertSame(['book'], PostTypes::enabled());
    }

    public function test_selectable_contains_public_types_with_ui_but_not_attachments(): void
    {
        $selectable = array_keys(PostTypes::selectable());

        $this->assertContains('page', $selectable);
        $this->assertContains('post', $selectable);
        $this->assertContains('book', $selectable);
        $this->assertNotContains('attachment', $selectable);
        $this->assertNotContains('hidden_type', $selectable);
    }

    public function test_a_type_that_is_not_selectable_cannot_be_enabled(): void
    {
        update_option(PostTypes::OPTION_KEY, ['attachment', 'hidden_type']);

        $this->assertSame([], PostTypes::enabled());
    }
}
