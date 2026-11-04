<?php

declare(strict_types=1);

namespace EasyQuicklinks\Tests;

use EasyQuicklinks\Admin\QuickEditColumn;
use EasyQuicklinks\Admin\SlugValidator;
use EasyQuicklinks\PostTypes;

class SlugValidatorTest extends \WP_UnitTestCase
{
    private SlugValidator $validator;

    public function set_up(): void
    {
        parent::set_up();
        $this->validator = new SlugValidator();
    }

    public function test_empty_slug_is_valid(): void
    {
        $this->assertNull($this->validator->validate(''));
    }

    /**
     * @dataProvider invalidFormats
     */
    public function test_invalid_format_is_rejected(string $slug): void
    {
        $this->assertNotNull($this->validator->validate($slug));
    }

    public static function invalidFormats(): array
    {
        return [
            'uppercase'      => ['Test'],
            'digit'          => ['test1'],
            'leading dash'   => ['-test'],
            'underscore'     => ['te_st'],
            'slash'          => ['a/b'],
            'space'          => ['te st'],
        ];
    }

    public function test_valid_format_is_accepted(): void
    {
        $this->assertNull($this->validator->validate('test-skolan'));
    }

    public function test_slug_of_top_level_page_is_rejected(): void
    {
        self::factory()->post->create(['post_type' => 'page', 'post_name' => 'taken']);

        $this->assertNotNull($this->validator->validate('taken'));
    }

    public function test_slug_of_top_level_page_is_accepted_for_that_same_page(): void
    {
        $id = self::factory()->post->create(['post_type' => 'page', 'post_name' => 'taken']);

        $this->assertNull($this->validator->validate('taken', $id));
    }

    public function test_slug_of_nested_page_does_not_conflict(): void
    {
        $parent = self::factory()->post->create(['post_type' => 'page', 'post_name' => 'parent']);
        self::factory()->post->create(['post_type' => 'page', 'post_name' => 'child', 'post_parent' => $parent]);

        $this->assertNull($this->validator->validate('child'));
    }

    public function test_quick_link_used_by_another_page_is_rejected(): void
    {
        $other = self::factory()->post->create(['post_type' => 'page']);
        update_post_meta($other, QuickEditColumn::META_KEY, 'shortcut');

        $this->assertNotNull($this->validator->validate('shortcut'));
    }

    public function test_quick_link_is_accepted_for_the_page_that_owns_it(): void
    {
        $owner = self::factory()->post->create(['post_type' => 'page']);
        update_post_meta($owner, QuickEditColumn::META_KEY, 'shortcut');

        $this->assertNull($this->validator->validate('shortcut', $owner));
    }

    public function test_quick_link_on_draft_page_still_counts_as_taken(): void
    {
        $draft = self::factory()->post->create(['post_type' => 'page', 'post_status' => 'draft']);
        update_post_meta($draft, QuickEditColumn::META_KEY, 'shortcut');

        $this->assertNotNull($this->validator->validate('shortcut'));
    }

    public function test_quick_link_on_a_post_is_taken_for_other_posts(): void
    {
        $post = self::factory()->post->create(['post_type' => 'post']);
        update_post_meta($post, QuickEditColumn::META_KEY, 'shortcut');

        $this->assertNotNull($this->validator->validate('shortcut'));
    }

    public function test_quick_link_on_a_disabled_post_type_is_still_taken(): void
    {
        update_option(PostTypes::OPTION_KEY, ['page']);
        $post = self::factory()->post->create(['post_type' => 'post']);
        update_post_meta($post, QuickEditColumn::META_KEY, 'shortcut');

        $this->assertNotNull($this->validator->validate('shortcut'));
        delete_option(PostTypes::OPTION_KEY);
    }
}
