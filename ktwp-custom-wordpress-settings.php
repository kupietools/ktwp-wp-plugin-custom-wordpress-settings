<?php
/*
 * Plugin Name: KupieTools Custom WordPress Settings
 * Plugin URI:        https://michaelkupietz.com/
 * Description:       My custom non-theme-specific WordPress code and settings.
 * Version:           1
 * Requires at least: 5.2
 * Requires PHP:      7.2
 * Author:            Michael Kupietz
 * Author URI:        https://michaelkupietz.com/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Update URI:        https://michaelkupietz.com/my-plugin/kupietools-custom-wordpress-settings/
 * Text Domain:       mk-plugin
 * Domain Path:       /languages
 */

/* This plugin adds the following functionality:
1. Adds a Kupietools admin settings page which gives you the option to select classic widgets instead of blocks
2. Make archive pages and similar searches show custom post types, not just ordinary posts
3. Add admin settings to select custom post types to include in feed


/**
 * Your code goes below.
 */

add_action('admin_menu', function () {
    global $menu;
    $exists = false;

    if ($menu) {
        foreach($menu as $item) {
            if (isset($item[0]) && $item[0] === 'KupieTools') {
                $exists = true;
                break;
            }
        }
    }

    if (!$exists) {
        add_menu_page(
            'KupieTools Settings',
            'KupieTools',
            'manage_options',
            'kupietools',
            function() {
                echo '<div class="wrap"><h1>KupieTools</h1>';
                do_action('kupietools_sections');
                echo '</div>';
            },
            'dashicons-admin-tools'
        );
    }
});

// Register settings
add_action('admin_init', function() {
    register_setting('ktwp_custom_wp_options', 'ktwp_custom_wp_settings_disable_widgets_blocks');
    register_setting('ktwp_custom_wp_options', 'ktwp_custom_wp_settings_feed_post_types');
});


// Add THIS plugin's section
add_action('kupietools_sections', function() {
    ?>
    <details class="card ktwp-settings-card ktwp_custom_wp_settings-settings-card" style="max-width: 800px; padding: 20px; margin-top: 20px;" open="true">
    <!-- settings section added by <?php echo(__FILE__); ?> -->
        <summary style="font-weight:bold;">KupieTools Custom WordPress Settings</summary>
        <!-- SETTINGS SECTION DESCRIPTION OR INSTRUCTIONS GO HERE -->
        <form method="post" action="options.php">
            <?php
            settings_fields('ktwp_custom_wp_options');
            ?>
            <div>
                <p>
                    <label>
                        <input type="checkbox" name="ktwp_custom_wp_settings_disable_widgets_blocks" value="1"
                            <?php checked(get_option('ktwp_custom_wp_settings_disable_widgets_blocks', '1'), '1'); /* default checked */ ?>>
                        <strong>Use classic widgets instead of blocks</strong>
                    </label>
                </p>

                <div style="margin-top: 16px;">
                    <strong>Include these custom post types in the main feed</strong>
                    <div style="margin-top: 8px; padding-left: 12px;">
                        <?php
                        $selected = get_option('ktwp_custom_wp_settings_feed_post_types', array());
                        if (!is_array($selected)) {
                            $selected = array();
                        }

                        $post_types = get_post_types(array('public' => true), 'objects');

                        foreach ($post_types as $pt) {
                            if ($pt->name === 'post' || $pt->name === 'page' || $pt->name === 'attachment') {
                                continue;
                            }
                            ?>
                            <p style="margin: 6px 0;">
                                <label>
                                    <input type="checkbox"
                                           name="ktwp_custom_wp_settings_feed_post_types[]"
                                           value="<?php echo esc_attr($pt->name); ?>"
                                        <?php checked(in_array($pt->name, $selected, true)); ?>>
                                    <?php echo esc_html($pt->labels->singular_name); ?>
                                    <code><?php echo esc_html($pt->name); ?></code>
                                </label>
                            </p>
                            <?php
                        }
                        ?>
                    </div>
                </div>

            </div>
            <?php submit_button('Save Settings'); ?>
        </form>
    </details>
    <?php
});
//});

$ktwp_custom_wp_settings_disable_widgets_blocks = get_option('ktwp_custom_wp_settings_disable_widgets_blocks','1'); /* default checked, if never set before */


if($ktwp_custom_wp_settings_disable_widgets_blocks) {
function mk_classic_widgets() {
    remove_theme_support( 'widgets-block-editor' );
}


add_action( 'after_setup_theme', 'mk_classic_widgets' );
}


/* Make archive pages and similar searches show custom post types, not just ordinary posts. */
function add_all_post_types_to_taxonomies( $query ) {
    // Only run this for the main query on taxonomy archive pages.
    if ( $query->is_main_query() && ( is_tag() || is_category() || is_tax() ) ) {
        // Get all public post types.
        $post_types = get_post_types();
        // Set the query to include all of them.
        $query->set( 'post_type', $post_types );
    }
}
add_action( 'pre_get_posts', 'add_all_post_types_to_taxonomies' );
/* Add selected custom post types to the main feed. */
function ktwp_add_selected_cpts_to_feed( $query ) {
    if (is_admin() || ! $query->is_feed()) {
        return;
    }

    $selected = get_option('ktwp_custom_wp_settings_feed_post_types', array());
    if (!is_array($selected) || empty($selected)) {
        return;
    }

    // Only modify the "default" posts feed unless a post_type was explicitly requested.
    // (Prevents interfering with feeds like ?post_type=foo&feed=rss2 if you ever use them.)
    $existing_post_type = $query->get('post_type');
    if (!empty($existing_post_type) && $existing_post_type !== 'post') {
        return;
    }

    $post_types = array_values(array_unique(array_merge(array('post'), $selected)));
    $query->set('post_type', $post_types);

    // Make sure we're only pulling published content
    if (!$query->get('post_status')) {
        $query->set('post_status', 'publish');
    }
} 
add_action('pre_get_posts', 'ktwp_add_selected_cpts_to_feed', 9999);
