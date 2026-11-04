<?php

declare(strict_types=1);

namespace EasyQuicklinks\Tests;

use EasyQuicklinks\Admin\QuickEditColumn;
use EasyQuicklinks\Frontend\Redirect;
use EasyQuicklinks\PostTypes;

class RedirectTest extends \WP_UnitTestCase
{
    private ?string $redirectUrl = null;
    private ?int $redirectStatus = null;

    public function set_up(): void
    {
        parent::set_up();
        $this->set_permalink_structure('/%postname%/');
        register_post_type('book', ['public' => true, 'show_ui' => true]);
        $this->redirectUrl    = null;
        $this->redirectStatus = null;

        // Abort the request at the redirect instead of calling exit.
        add_filter('wp_redirect', function (string $location, int $status): string {
            $this->redirectUrl    = $location;
            $this->redirectStatus = $status;

            throw new \RuntimeException('redirect');
        }, 10, 2);
    }

    public function tear_down(): void
    {
        unregister_post_type('book');
        delete_option(PostTypes::OPTION_KEY);
        parent::tear_down();
    }

    private function request(string $path): void
    {
        $this->go_to(home_url('/' . $path));

        try {
            (new Redirect())->handleRedirect();
        } catch (\RuntimeException $e) {
            $this->assertSame('redirect', $e->getMessage());
        }
    }

    private function page(string $slug, string $status = 'publish', string $type = 'page'): int
    {
        $id = self::factory()->post->create(['post_type' => $type, 'post_status' => $status]);
        update_post_meta($id, QuickEditColumn::META_KEY, $slug);

        return $id;
    }

    public function test_known_quick_link_redirects_permanently_to_the_page(): void
    {
        $id = $this->page('shortcut');

        $this->request('shortcut');

        $this->assertSame(get_permalink($id), $this->redirectUrl);
        $this->assertSame(301, $this->redirectStatus);
    }

    public function test_unknown_slug_does_not_redirect(): void
    {
        $this->page('shortcut');

        $this->request('other');

        $this->assertNull($this->redirectUrl);
    }

    public function test_unpublished_page_does_not_redirect(): void
    {
        $this->page('shortcut', 'draft');

        $this->request('shortcut');

        $this->assertNull($this->redirectUrl);
    }

    public function test_multi_segment_path_does_not_redirect(): void
    {
        $this->page('shortcut');

        $this->request('foo/shortcut');

        $this->assertNull($this->redirectUrl);
    }

    public function test_path_with_invalid_characters_does_not_redirect(): void
    {
        $this->page('shortcut');

        $this->request('shortcut1');

        $this->assertNull($this->redirectUrl);
    }

    public function test_existing_content_is_not_redirected(): void
    {
        $this->page('shortcut');
        self::factory()->post->create(['post_type' => 'page', 'post_name' => 'shortcut-real']);

        $this->request('shortcut-real');

        $this->assertNull($this->redirectUrl);
    }

    public function test_quick_link_on_an_enabled_custom_post_type_redirects(): void
    {
        update_option(PostTypes::OPTION_KEY, ['page', 'book']);
        $id = $this->page('shortcut', 'publish', 'book');

        $this->request('shortcut');

        $this->assertSame(get_permalink($id), $this->redirectUrl);
    }

    public function test_quick_link_on_a_disabled_post_type_does_not_redirect(): void
    {
        update_option(PostTypes::OPTION_KEY, ['page']);
        $this->page('shortcut', 'publish', 'book');

        $this->request('shortcut');

        $this->assertNull($this->redirectUrl);
    }

    public function test_pages_stop_redirecting_when_they_are_disabled(): void
    {
        update_option(PostTypes::OPTION_KEY, ['book']);
        $this->page('shortcut');

        $this->request('shortcut');

        $this->assertNull($this->redirectUrl);
    }

    public function test_nothing_redirects_when_no_post_type_is_enabled(): void
    {
        update_option(PostTypes::OPTION_KEY, []);
        $this->page('shortcut');
        self::factory()->post->create(['post_type' => 'post']);

        $this->request('shortcut');

        $this->assertNull($this->redirectUrl);
    }
}
