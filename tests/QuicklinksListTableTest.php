<?php

declare(strict_types=1);

namespace EasyQuicklinks\Tests;

use EasyQuicklinks\Admin\QuickEditColumn;
use EasyQuicklinks\Admin\QuicklinksListTable;
use EasyQuicklinks\PostTypes;

class QuicklinksListTableTest extends \WP_UnitTestCase
{
    public function set_up(): void
    {
        parent::set_up();
        set_current_screen('tools_page_easy-quicklinks');
    }

    public function tear_down(): void
    {
        $_GET = [];
        delete_option(PostTypes::OPTION_KEY);
        parent::tear_down();
    }

    private function withQuickLink(string $type, string $title, string $slug = 'shortcut'): int
    {
        $id = self::factory()->post->create(['post_type' => $type, 'post_title' => $title]);
        update_post_meta($id, QuickEditColumn::META_KEY, $slug);

        return $id;
    }

    /**
     * @return list<string> Titles of the listed items.
     */
    private function titles(): array
    {
        $table = new QuicklinksListTable();
        $table->prepare_items();

        return array_map(static fn (\WP_Post $post): string => $post->post_title, $table->items);
    }

    public function test_lists_posts_with_a_quick_link_of_the_enabled_types(): void
    {
        update_option(PostTypes::OPTION_KEY, ['page', 'post']);
        $this->withQuickLink('page', 'A page', 'one');
        $this->withQuickLink('post', 'A post', 'two');

        $this->assertEqualsCanonicalizing(['A page', 'A post'], $this->titles());
    }

    public function test_does_not_list_posts_without_a_quick_link(): void
    {
        self::factory()->post->create(['post_type' => 'page', 'post_title' => 'Plain page']);

        $this->assertSame([], $this->titles());
    }

    public function test_does_not_list_quick_links_of_disabled_types(): void
    {
        update_option(PostTypes::OPTION_KEY, ['page']);
        $this->withQuickLink('post', 'A post');

        $this->assertSame([], $this->titles());
    }

    public function test_lists_nothing_when_no_type_is_enabled(): void
    {
        update_option(PostTypes::OPTION_KEY, []);
        $this->withQuickLink('page', 'A page');

        $this->assertSame([], $this->titles());
    }

    public function test_search_narrows_the_list(): void
    {
        $this->withQuickLink('page', 'Alpha school', 'alpha');
        $this->withQuickLink('page', 'Beta school', 'beta');
        $_GET['s'] = 'Alpha';

        $this->assertSame(['Alpha school'], $this->titles());
    }

    public function test_orders_by_title_in_the_requested_direction(): void
    {
        $this->withQuickLink('page', 'Alpha', 'alpha');
        $this->withQuickLink('page', 'Beta', 'beta');
        $_GET['order'] = 'desc';

        $this->assertSame(['Beta', 'Alpha'], $this->titles());
    }
}
