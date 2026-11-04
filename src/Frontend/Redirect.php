<?php

declare(strict_types=1);

namespace EasyQuicklinks\Frontend;

use EasyQuicklinks\PostTypes;
use EasyQuicklinks\RedirectStatus;

class Redirect
{
    private const META_KEY     = '_easy_quicklinks_slug';
    private const SLUG_PATTERN = '/^[a-z][a-z-]*$/';

    public function register(): void
    {
        add_action('template_redirect', [$this, 'handleRedirect']);
    }

    protected function disableCaching(): void
    {
        nocache_headers();
    }

    public function handleRedirect(): void
    {
        if (! is_404()) {
            return;
        }

        global $wp;

        $requestPath = trim($wp->request, '/');

        // Only act on single-segment paths (no slashes).
        if (empty($requestPath) || str_contains($requestPath, '/')) {
            return;
        }

        if (! preg_match(self::SLUG_PATTERN, $requestPath)) {
            return;
        }

        $postTypes = PostTypes::enabled();

        // An empty post_type would make WP_Query fall back to posts.
        if ($postTypes === []) {
            return;
        }

        $query = new \WP_Query([
            'post_type'      => $postTypes,
            'post_status'    => 'publish',
            'meta_key'       => self::META_KEY,
            'meta_value'     => $requestPath,
            'posts_per_page' => 1,
            'no_found_rows'  => true,
        ]);

        if (! $query->have_posts()) {
            return;
        }

        $url = get_permalink($query->posts[0]->ID);

        if (! $url) {
            return;
        }

        $status = RedirectStatus::get();

        // A temporary redirect must not be cached, or a changed target never reaches visitors.
        if ($status !== 301) {
            $this->disableCaching();
        }

        wp_redirect($url, $status);
        exit;
    }
}
