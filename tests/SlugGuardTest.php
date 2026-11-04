<?php

declare(strict_types=1);

namespace EasyQuicklinks\Tests;

use EasyQuicklinks\Admin\QuickEditColumn;

class SlugGuardTest extends \WP_UnitTestCase
{
    private function pageWithQuickLink(string $slug): int
    {
        $id = self::factory()->post->create(['post_type' => 'page']);
        update_post_meta($id, QuickEditColumn::META_KEY, $slug);

        return $id;
    }

    public function test_top_level_page_gets_suffix_when_slug_is_a_quick_link(): void
    {
        $this->pageWithQuickLink('shortcut');

        $id = self::factory()->post->create(['post_type' => 'page', 'post_name' => 'shortcut']);

        $this->assertSame('shortcut-2', get_post($id)->post_name);
    }

    public function test_suffix_increments_while_conflicts_remain(): void
    {
        $this->pageWithQuickLink('shortcut');
        $this->pageWithQuickLink('shortcut-2');

        $id = self::factory()->post->create(['post_type' => 'page', 'post_name' => 'shortcut']);

        $this->assertSame('shortcut-3', get_post($id)->post_name);
    }

    public function test_nested_page_keeps_slug_that_is_a_quick_link(): void
    {
        $this->pageWithQuickLink('shortcut');
        $parent = self::factory()->post->create(['post_type' => 'page']);

        $id = self::factory()->post->create([
            'post_type'   => 'page',
            'post_name'   => 'shortcut',
            'post_parent' => $parent,
        ]);

        $this->assertSame('shortcut', get_post($id)->post_name);
    }

    public function test_slug_without_conflict_is_unchanged(): void
    {
        $id = self::factory()->post->create(['post_type' => 'page', 'post_name' => 'free']);

        $this->assertSame('free', get_post($id)->post_name);
    }

    public function test_page_keeps_its_own_quick_link_as_slug(): void
    {
        $id = $this->pageWithQuickLink('mine');

        wp_update_post(['ID' => $id, 'post_name' => 'mine']);

        $this->assertSame('mine', get_post($id)->post_name);
    }
}
