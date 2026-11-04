<?php

declare(strict_types=1);

namespace EasyQuicklinks\Tests;

use EasyQuicklinks\Admin\QuickEditColumn;
use EasyQuicklinks\Frontend\Redirect;
use EasyQuicklinks\PostTypes;
use EasyQuicklinks\RedirectStatus;

class RedirectTest extends \WP_UnitTestCase
{
    private ?string $redirectUrl = null;
    private ?int $redirectStatus = null;
    public bool $cacheDisabled = false;

    public function set_up(): void
    {
        parent::set_up();
        $this->set_permalink_structure('/%postname%/');
        register_post_type('book', ['public' => true, 'show_ui' => true]);
        $this->redirectUrl    = null;
        $this->redirectStatus = null;
        $this->cacheDisabled  = false;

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
        delete_option(RedirectStatus::OPTION_KEY);
        parent::tear_down();
    }

    /**
     * A Redirect that records whether caching was disabled, because headers
     * cannot be sent from inside PHPUnit.
     */
    private function redirect(): Redirect
    {
        $test = $this;

        return new class ($test) extends Redirect {
            public function __construct(private RedirectTest $test) {}

            protected function disableCaching(): void
            {
                $this->test->cacheDisabled = true;
            }
        };
    }

    private function request(string $path): void
    {
        $this->go_to(home_url('/' . $path));

        try {
            $this->redirect()->handleRedirect();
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

    public function test_known_quick_link_redirects_to_the_page(): void
    {
        $id = $this->page('shortcut');

        $this->request('shortcut');

        $this->assertSame(get_permalink($id), $this->redirectUrl);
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

    public function test_redirect_is_temporary_by_default(): void
    {
        $this->page('shortcut');

        $this->request('shortcut');

        $this->assertSame(302, $this->redirectStatus);
    }

    public function test_temporary_redirect_is_not_cacheable(): void
    {
        $this->page('shortcut');

        $this->request('shortcut');

        $this->assertTrue($this->cacheDisabled);
    }

    public function test_permanent_redirect_can_be_chosen(): void
    {
        update_option(RedirectStatus::OPTION_KEY, 301);
        $this->page('shortcut');

        $this->request('shortcut');

        $this->assertSame(301, $this->redirectStatus);
        $this->assertFalse($this->cacheDisabled);
    }

    public function test_an_unsupported_status_falls_back_to_the_default(): void
    {
        update_option(RedirectStatus::OPTION_KEY, 307);
        $this->page('shortcut');

        $this->request('shortcut');

        $this->assertSame(302, $this->redirectStatus);
    }
}
