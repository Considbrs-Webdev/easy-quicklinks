<?php

declare(strict_types=1);

namespace EasyQuicklinks;

/**
 * Single source of truth for which post types support quick links.
 */
class PostTypes
{
    public const OPTION_KEY = 'easy_quicklinks_post_types';

    private const DEFAULT = ['page'];

    /**
     * Post types that quick links are enabled for.
     *
     * Types that are no longer registered are dropped, so the result can be
     * used directly in queries. May be empty, which means quick links are off.
     *
     * @return list<string>
     */
    public static function enabled(): array
    {
        $saved = get_option(self::OPTION_KEY, self::DEFAULT);
        $types = is_array($saved) ? $saved : self::DEFAULT;

        /**
         * Filters the post types that support quick links.
         *
         * @param list<string> $types Post type names.
         */
        $types = (array) apply_filters('easy_quicklinks_post_types', $types);

        return array_values(array_intersect(array_map('strval', $types), array_keys(self::selectable())));
    }

    public static function isEnabled(string $postType): bool
    {
        return in_array($postType, self::enabled(), true);
    }

    /**
     * Post types an administrator may choose from, keyed by name.
     *
     * Only types with an admin UI and a public URL can have a quick link that
     * redirects somewhere useful. Attachments are excluded.
     *
     * @return array<string, \WP_Post_Type>
     */
    public static function selectable(): array
    {
        $types = get_post_types(['public' => true, 'show_ui' => true], 'objects');

        unset($types['attachment']);

        return $types;
    }

    /**
     * Every registered post type, used for slug uniqueness checks so a quick
     * link on a post type that is switched off later still cannot be reused.
     *
     * @return list<string>
     */
    public static function all(): array
    {
        return array_values(get_post_types());
    }
}
