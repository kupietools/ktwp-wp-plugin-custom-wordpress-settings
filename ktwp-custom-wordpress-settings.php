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
3. Include custom post types in the main RSS feed.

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
        register_setting('ktwp_custom_wp_settings_options', 'ktwp_custom_wp_settings_disable_widgets_blocks');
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


/**
 * Include custom post types in the main RSS feed.
 */
add_action('pre_get_posts', function (WP_Query $q) {
    // Only affect the main query for feeds on the front end
    if (is_admin() || !$q->is_main_query() || !$q->is_feed()) {
        return;
    }

    // Choose which post types to include
    // Use an explicit list (safer than "any")
    $types = ['post', 'blog-post', 'page', 'recipe','fragrance-review'];

    $q->set('post_type', $types);

    // Optional: include CPT items even if they have no "post" category, etc.
    // Optional: adjust count
    // $q->set('posts_per_rss', 20);
});
