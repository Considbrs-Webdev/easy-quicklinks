<?php

declare(strict_types=1);

namespace EasyQuicklinks\Admin;

use EasyQuicklinks\PostTypes;
use EasyQuicklinks\RedirectStatus;

class SettingsPage
{
    private const GROUP = 'easy_quicklinks';
    private const PAGE  = 'easy-quicklinks-settings';

    public function register(): void
    {
        add_action('admin_init', [$this, 'registerSettings']);
        add_action('admin_menu', [$this, 'addMenuPage']);
        add_filter(
            'plugin_action_links_' . plugin_basename(EASY_QUICKLINKS_FILE),
            [$this, 'addActionLink']
        );
    }

    public function registerSettings(): void
    {
        register_setting(self::GROUP, PostTypes::OPTION_KEY, [
            'type'              => 'array',
            'sanitize_callback' => [$this, 'sanitize'],
            'default'           => ['page'],
            'show_in_rest'      => false,
        ]);

        add_settings_section(
            'easy_quicklinks_post_types',
            __('Post types', 'easy-quicklinks'),
            static function (): void {
                echo '<p>' . esc_html__(
                    'Choose which post types can have a quick link. Quick links already set on a post type that is switched off are kept, but stop redirecting.',
                    'easy-quicklinks'
                ) . '</p>';
            },
            self::PAGE
        );

        register_setting(self::GROUP, RedirectStatus::OPTION_KEY, [
            'type'              => 'integer',
            'sanitize_callback' => [$this, 'sanitizeStatus'],
            'default'           => RedirectStatus::DEFAULT,
            'show_in_rest'      => false,
        ]);

        add_settings_section(
            'easy_quicklinks_redirect',
            __('Redirect', 'easy-quicklinks'),
            '__return_null',
            self::PAGE
        );

        add_settings_field(
            RedirectStatus::OPTION_KEY,
            __('Redirect type', 'easy-quicklinks'),
            [$this, 'renderStatusField'],
            self::PAGE,
            'easy_quicklinks_redirect'
        );

        add_settings_field(
            PostTypes::OPTION_KEY,
            __('Enabled for', 'easy-quicklinks'),
            [$this, 'renderPostTypeField'],
            self::PAGE,
            'easy_quicklinks_post_types'
        );
    }

    /**
     * Keep only registered, selectable post types.
     *
     * @param mixed $value Submitted value. Null or a non-array when no box is checked.
     * @return list<string>
     */
    public function sanitize(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $submitted = array_map(static fn ($type): string => sanitize_key((string) $type), $value);

        return array_values(array_intersect($submitted, array_keys(PostTypes::selectable())));
    }

    /**
     * Keep a supported status code, falling back to the default.
     *
     * @param mixed $value Submitted value.
     */
    public function sanitizeStatus(mixed $value): int
    {
        $status = (int) $value;

        return in_array($status, RedirectStatus::ALLOWED, true) ? $status : RedirectStatus::DEFAULT;
    }

    public function addMenuPage(): void
    {
        add_options_page(
            __('Quick Links settings', 'easy-quicklinks'),
            __('Quick Links', 'easy-quicklinks'),
            'manage_options',
            self::PAGE,
            [$this, 'render']
        );
    }

    /**
     * @param list<string> $links
     * @return list<string>
     */
    public function addActionLink(array $links): array
    {
        $url = admin_url('options-general.php?page=' . self::PAGE);

        array_unshift(
            $links,
            sprintf('<a href="%s">%s</a>', esc_url($url), esc_html__('Settings', 'easy-quicklinks'))
        );

        return $links;
    }

    public function render(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'easy-quicklinks'));
        }
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <form action="options.php" method="post">
                <?php
                settings_fields(self::GROUP);
                do_settings_sections(self::PAGE);
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    public function renderStatusField(): void
    {
        $current = RedirectStatus::get();

        $options = [
            302 => [
                __('302 Temporary (recommended)', 'easy-quicklinks'),
                __('Browsers do not remember the redirect, so a quick link can be pointed at another page later. Search engines keep the short address.', 'easy-quicklinks'),
            ],
            301 => [
                __('301 Permanent', 'easy-quicklinks'),
                __('Browsers cache the redirect indefinitely, so a changed target does not reach visitors who already used the link. Search engines treat the target page as the new address.', 'easy-quicklinks'),
            ],
        ];

        echo '<fieldset><legend class="screen-reader-text">' . esc_html__('Redirect type', 'easy-quicklinks') . '</legend>';

        foreach ($options as $status => [$label, $description]) {
            printf(
                '<label style="display:block;margin:0 0 8px"><input type="radio" name="%s" value="%d" %s /> %s<br><span class="description">%s</span></label>',
                esc_attr(RedirectStatus::OPTION_KEY),
                $status,
                checked($current === $status, true, false),
                esc_html($label),
                esc_html($description)
            );
        }

        echo '</fieldset>';
    }

    public function renderPostTypeField(): void
    {
        $enabled = PostTypes::enabled();

        echo '<fieldset><legend class="screen-reader-text">'
            . esc_html__('Post types', 'easy-quicklinks') . '</legend>';

        foreach (PostTypes::selectable() as $name => $type) {
            printf(
                '<label style="display:block;margin:0 0 6px"><input type="checkbox" name="%s[]" value="%s" %s /> %s <code>%s</code></label>',
                esc_attr(PostTypes::OPTION_KEY),
                esc_attr($name),
                checked(in_array($name, $enabled, true), true, false),
                esc_html($type->labels->name),
                esc_html($name)
            );
        }

        echo '</fieldset>';
    }
}
