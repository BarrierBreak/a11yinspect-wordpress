<?php
namespace A11YINSPECT;

defined( 'ABSPATH' ) || exit;


final class Plugin{
    
    private static ?self $instance = null;
    public static function instance(): self {
        return self::$instance ??= new self();
    }

    public function boot(): void {
        $this->load_dependencies();
        API::instance()->init();
        if ( is_admin() ) {
            Admin::instance()->init();
        }
        // Frontend::instance()->init();
    }
    
    private function load_dependencies(): void {
        $files = [
            'installer',
            'fetcher',
            'scanner',
            'admin',
            'database',
            'api',
            'frontend'
        ];
        foreach ( $files as $file ) {
            require_once A11YINSPECT_DIR . "includes/class-{$file}.php";
        }
    }
}