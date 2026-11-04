<?php

declare(strict_types=1);

namespace EasyQuicklinks\Tests;

use EasyQuicklinks\Admin\QuickEditColumn;
use EasyQuicklinks\Admin\QuickEditSave;
use EasyQuicklinks\PostTypes;

class QuickEditSaveTest extends \WP_UnitTestCase
{
    public function tear_down(): void
    {
        $_POST = [];
        delete_option(PostTypes::OPTION_KEY);
        parent::tear_down();
    }

    /**
     * @param string|null $nonce Null creates a valid nonce for the acting user, '' omits it.
     */
    private function save(int $postId, string $slug, ?string $nonce = null, string $role = 'editor'): void
    {
        // A nonce is tied to the user, so the user must be set before it is created.
        wp_set_current_user(self::factory()->user->create(['role' => $role]));

        $_POST = ['easy_quicklinks_slug' => $slug];

        if ($nonce !== '') {
            $_POST['easy_quicklinks_nonce'] = $nonce ?? wp_create_nonce('easy_quicklinks_quick_edit');
        }

        (new QuickEditSave())->save($postId, get_post($postId));
    }

    public function test_valid_slug_is_saved(): void
    {
        $id = self::factory()->post->create(['post_type' => 'page']);

        $this->save($id, 'shortcut');

        $this->assertSame('shortcut', get_post_meta($id, QuickEditColumn::META_KEY, true));
    }

    public function test_empty_slug_removes_existing_quick_link(): void
    {
        $id = self::factory()->post->create(['post_type' => 'page']);
        update_post_meta($id, QuickEditColumn::META_KEY, 'shortcut');

        $this->save($id, '');

        $this->assertSame('', get_post_meta($id, QuickEditColumn::META_KEY, true));
    }

    public function test_invalid_slug_is_not_saved(): void
    {
        $id = self::factory()->post->create(['post_type' => 'page']);

        $this->save($id, 'Bad_Slug1');

        $this->assertSame('', get_post_meta($id, QuickEditColumn::META_KEY, true));
    }

    public function test_slug_used_by_another_page_is_not_saved(): void
    {
        $other = self::factory()->post->create(['post_type' => 'page']);
        update_post_meta($other, QuickEditColumn::META_KEY, 'shortcut');
        $id = self::factory()->post->create(['post_type' => 'page']);

        $this->save($id, 'shortcut');

        $this->assertSame('', get_post_meta($id, QuickEditColumn::META_KEY, true));
    }

    public function test_missing_nonce_changes_nothing(): void
    {
        $id = self::factory()->post->create(['post_type' => 'page']);

        $this->save($id, 'shortcut', '');

        $this->assertSame('', get_post_meta($id, QuickEditColumn::META_KEY, true));
    }

    public function test_invalid_nonce_changes_nothing(): void
    {
        $id = self::factory()->post->create(['post_type' => 'page']);

        $this->save($id, 'shortcut', 'invalid');

        $this->assertSame('', get_post_meta($id, QuickEditColumn::META_KEY, true));
    }

    public function test_user_without_permission_changes_nothing(): void
    {
        $id = self::factory()->post->create(['post_type' => 'page']);

        $this->save($id, 'shortcut', null, 'subscriber');

        $this->assertSame('', get_post_meta($id, QuickEditColumn::META_KEY, true));
    }

    public function test_slug_is_saved_for_an_enabled_post_type(): void
    {
        update_option(PostTypes::OPTION_KEY, ['page', 'post']);
        $id = self::factory()->post->create(['post_type' => 'post']);

        $this->save($id, 'shortcut');

        $this->assertSame('shortcut', get_post_meta($id, QuickEditColumn::META_KEY, true));
    }

    public function test_slug_is_not_saved_for_a_post_type_that_is_not_enabled(): void
    {
        update_option(PostTypes::OPTION_KEY, ['page']);
        $id = self::factory()->post->create(['post_type' => 'post']);

        $this->save($id, 'shortcut');

        $this->assertSame('', get_post_meta($id, QuickEditColumn::META_KEY, true));
    }
}
