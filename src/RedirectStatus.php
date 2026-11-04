<?php

declare(strict_types=1);

namespace EasyQuicklinks;

/**
 * The HTTP status code used when a quick link redirects.
 *
 * 302 is the default because browsers cache a 301 indefinitely, which makes
 * it impossible to point a quick link at another page later.
 */
class RedirectStatus
{
    public const OPTION_KEY = 'easy_quicklinks_redirect_status';

    public const DEFAULT = 302;

    public const ALLOWED = [301, 302];

    public static function get(): int
    {
        $status = (int) get_option(self::OPTION_KEY, self::DEFAULT);

        /**
         * Filters the status code of quick link redirects.
         *
         * @param int $status 301 or 302.
         */
        $status = (int) apply_filters('easy_quicklinks_redirect_status', $status);

        return in_array($status, self::ALLOWED, true) ? $status : self::DEFAULT;
    }
}
