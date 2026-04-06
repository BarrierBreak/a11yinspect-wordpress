<?php
namespace A11YINSPECT;
defined( 'ABSPATH' ) || exit;

class Frontend {
    private static ? self $instance = null;
    public static function instance(): self { return self::$instance ??= new self(); }

    public function init() {
        add_action('wp_enqueue_scripts', [$this, 'enqueue_frontend_scripts']);
    }

    public function enqueue_frontend_scripts(string $hook ): void{
        wp_enqueue_script(
            'a11y-scanner-engine',
            A11YINSPECT_URL . 'admin/js/scanner-engine.min.js',
            ['jquery'],
            '1.0',
            true
        );

        wp_enqueue_script(
            'a11yinspect-scanner',
            A11YINSPECT_URL . 'admin/js/scanner.js',
            [ 'a11y-scanner-engine'],
            A11YINSPECT_VERSION,
            true
        );
    }
}