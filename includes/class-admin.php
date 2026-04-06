<?php
namespace A11YINSPECT;

defined( 'ABSPATH' ) || exit;

class Admin{

    private static ? self $instance = null;
    public static function instance(): self { return self::$instance ??= new self(); }

    public function init(): void {
        add_action( 'admin_menu',            [ $this, 'register_menus'  ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets'  ] );
        add_action( 'add_meta_boxes',        [ $this, 'add_meta_boxes'  ] );
    }

    public function register_menus(): void {
        add_menu_page(
            __( 'A11yinspect', 'accessibility-checker' ),
            __( 'A11yinspect', 'accessibility-checker' ),
            'manage_options',
            A11YINSPECT_SLUG,
            [ $this, 'page_dashboard' ],
            $this->menu_icon(),
            30
        );

        add_submenu_page( A11YINSPECT_SLUG, __( 'Dashboard',  'accessibility-checker' ), __( 'Dashboard',  'accessibility-checker' ), 'manage_options', A11YINSPECT_SLUG,                          [ $this, 'page_dashboard'  ] );
        add_submenu_page( A11YINSPECT_SLUG, __( 'All Issues', 'accessibility-checker' ), __( 'All Issues', 'accessibility-checker' ), 'manage_options', A11YINSPECT_SLUG . '-issues',              [ $this, 'page_issues'     ] );
        add_submenu_page( A11YINSPECT_SLUG, __( 'Scan History','accessibility-checker'),  __( 'Scan History','accessibility-checker'), 'manage_options', A11YINSPECT_SLUG . '-history',             [ $this, 'page_history'    ] );
        add_submenu_page( A11YINSPECT_SLUG, __( 'Settings',   'accessibility-checker' ), __( 'Settings',   'accessibility-checker' ), 'manage_options', A11YINSPECT_SLUG . '-settings',            [ $this, 'page_settings'   ] );
    }

    private function render_view( string $view ): void {
        $file = A11YINSPECT_DIR . "admin/views/{$view}.php";
        if ( file_exists( $file ) ) {
            include $file;
        }
    }

    public function page_dashboard(): void  { $this->render_view( 'dashboard' );  }
    public function page_issues(): void     { $this->render_view( 'issues' );     }
    public function page_history(): void    { $this->render_view( 'history' );    }
    public function page_settings(): void   { $this->render_view( 'settings' );   }


    public function enqueue_assets( string $hook ): void {
        $a11yinspect_pages = [
            'toplevel_page_accessibility-checker',
            'accessibility_page_accessibility-checker-issues',
            'accessibility_page_accessibility-checker-history',
            'accessibility_page_accessibility-checker-settings',
        ];

        $is_a11yinspect_page = in_array( $hook, $a11yinspect_pages, true )
                    || str_contains( $hook, A11YINSPECT_SLUG );

        if ( ! $is_a11yinspect_page && ! $this->is_post_edit_screen() ) return;

        // Styles
        wp_enqueue_style(
            'a11yinspect-admin',
            A11YINSPECT_URL . 'admin/css/admin.css',
            [],
            A11YINSPECT_VERSION
        );

        // Scripts
        wp_enqueue_script(
            'a11yinspect-admin',
            A11YINSPECT_URL . 'admin/js/admin.js',
            [ 'jquery', 'wp-util', 'wp-api-fetch' ],
            A11YINSPECT_VERSION,
            true
        );

        /* wp_enqueue_script(
            'a11y-scanner-engine',
            A11YINSPECT_URL . 'admin/js/scanner-engine.min.js',
            ['jquery'],
            '1.0',
            true
        ); */

        wp_enqueue_script(
            'a11yinspect-scanner',
            A11YINSPECT_URL . 'admin/js/scanner.js',
            [],
            A11YINSPECT_VERSION,
            true
        );
    }

    public function add_meta_boxes(): void {
        $post_types = get_post_types( [ 'public' => true ], 'names' );
        foreach ( $post_types as $pt ) {
            add_meta_box(
                'a11yinspect-meta-box',
                __( 'A11yinspect', 'accessibility-checker' ),
                [ $this, 'render_meta_box' ],
                $pt,
                'side',
                'high'
            );
        }
    }

    private function is_post_edit_screen(): bool {
        $screen = get_current_screen();
        return $screen && in_array( $screen->base, [ 'post', 'edit' ], true );
    }
    
    public function render_meta_box( \WP_Post $post ): void {
        $post_url = get_permalink($post->ID);
        include A11YINSPECT_DIR . 'admin/views/meta-box.php';
    }

    private function menu_icon(): string {
        return 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 64 64" fill="none">
<g clip-path="url(#clip0_428_2042)">
<path d="M29.7324 49.1082V54.0959H34.1883V49.1082C34.1883 43.052 36.0678 40.2016 53.2209 40.2016H62.9394C59.3165 53.8988 46.8428 64 31.998 64C17.1531 64 4.57985 53.8135 1.01797 40.031H28.9176V35.5757H0.201156C0.0670522 34.4014 0 33.2047 0 31.998C0 30.7912 0.0670522 29.5966 0.201156 28.4203H10.6511C19.6787 28.4203 24.7909 27.693 28.2898 25.9153C32.2763 23.8938 34.1355 20.4401 34.1355 15.0583V10.0667H29.6796V15.0583C29.6796 21.1105 27.8001 23.965 10.6511 23.965H1.01594C4.57985 10.1845 17.0982 0 32 0C46.9018 0 59.5238 10.2617 63.0267 24.1295H34.9503V28.5849H63.8171C63.937 29.7063 64 30.842 64 31.9959C64 33.2657 63.9268 34.5111 63.7806 35.7422H53.2189C37.6405 35.7422 29.7304 37.8084 29.7304 49.1042L29.7324 49.1082Z" fill="#f0f6fc99"/>
</g>
</svg>' );
    }
}