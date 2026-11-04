<?php

declare(strict_types=1);

namespace EasyQuicklinks\Admin;

use EasyQuicklinks\PostTypes;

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
