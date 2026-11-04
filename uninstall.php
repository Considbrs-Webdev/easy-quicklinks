<?php

declare(strict_types=1);

if (! defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Only the settings are removed. Quick link slugs stay on the posts so they survive a reinstall.
delete_option('easy_quicklinks_post_types');
delete_option('easy_quicklinks_redirect_status');
