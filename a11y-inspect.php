<?php
/*
 * Plugin Name:       A11yInspect
 * Plugin URI:        https://www.barrierbreak.com/
 * Description:       Detect and fix accessibility issues in your wordpress site.
 * Version:           1.0.0
 * Requires at least: 5.2
 * Requires PHP:      7.2
 * Author:            Barrier Break
 * Author URI:        https://www.barrierbreak.com/
 * License:           GPL v2 or later
 * License URI:       https://example.html
 * Text Domain:       a11y-inspect
 */
defined('ABSPATH') || exit;

// ─── Constants ──────────────────────────────────────────────────────────────
function a11y_define($name, $value) {
    if (!defined($name)) {
        define($name, $value);
    }
}

a11y_define('A11YINSPECT_VERSION', '1.0.0');
a11y_define('A11YINSPECT_FILE', __FILE__);
a11y_define('A11YINSPECT_DIR', plugin_dir_path(__FILE__));
a11y_define('A11YINSPECT_URL', plugin_dir_url(__FILE__));
a11y_define('A11YINSPECT_SLUG', 'a11yinspect');
a11y_define('A11YINSPECT_DB_VERSION', '1');


// ─── Autoloader ─────────────────────────────────────────────────────────────
spl_autoload_register(function (string $class) {
	$prefix = 'A11YINSPECT\\';
	if (strncmp($prefix, $class, strlen($prefix)) !== 0) return;

	$relative = str_replace([$prefix, '\\'], ['', DIRECTORY_SEPARATOR], $class);
	$file = A11YINSPECT_DIR . 'includes' . DIRECTORY_SEPARATOR . 'class-' . strtolower($relative) . '.php';
	if (file_exists($file)) {
		require $file;
	}
});

// ─── Bootstrap ──────────────────────────────────────────────────────────────
register_activation_hook( __FILE__, ['A11YINSPECT\\Installer', 'activate']);
register_deactivation_hook( __FILE__, ['A11YINSPECT\\Installer', 'deactivate']);

add_action( 'plugins_loaded', function () {
    load_plugin_textdomain( 'a11y-inspect', false, A11YINSPECT_DIR . 'languages' );
    A11YINSPECT\Plugin::instance()->boot();
} );

/* add_action('template_redirect', function () {
    ob_start(function ($html) {
		file_put_contents(A11YINSPECT_DIR . '/test.html', $html);
        return $html;
    });
}); */

/* function scan_all_pages_and_posts() {
    $args = [
        'post_type' => ['post', 'page'],
        'posts_per_page' => -1,
        'post_status' => 'publish'
    ];

    $query = new WP_Query($args);
    $results = [];

    while ($query->have_posts()) {
        $query->the_post();

        $id    = get_the_ID();
        $title = get_the_title();
        $url   = get_permalink($id);

        $html = apply_filters('the_content', get_post_field('post_content', $id));
        echo '<pre>';
        var_dump($html);
        echo '</pre>';
        $results[] = [
            'id'    => $id,
            'title' => $title,
            'url'   => $url,
            'html'  => $html
        ];
    }

    wp_reset_postdata();
    return $results;
}

add_action('init', function() {
    if (isset($_GET['scan'])) {
        echo '<pre>';
        print_r(scan_all_pages_and_posts());
        echo '</pre>';
        exit;
    }
}); */

// add_action( 'admin_init', function () {
//     $results = \A11YINSPECT\Fetcher::fetch_all( limit: 5 );

//     foreach ( $results as $item ) {
//         if ( $item['error'] ) {
//             error_log( "A11YINSPECT FETCH ERROR [{$item['post_id']}] {$item['url']} — {$item['error']}" );
//             continue;
//         }

//         $html = $item['html'];

//         error_log( sprintf(
//             "A11YINSPECT FETCHED [%d] %s — %d bytes of HTML",
//             $item['post_id'],
//             $item['url'],
//             strlen( $html )
//         ) );
//        file_put_contents(A11YINSPECT_DIR . 'fetchedHTML/page-' . $item['post_id'] . '.html', $html);
//     }
// } );


