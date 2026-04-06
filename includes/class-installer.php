<?php
namespace A11YINSPECT;

defined( 'ABSPATH' ) || exit;

class Installer {
    public static function activate(): void {
        self::create_tables();
        self::set_defaults();
        flush_rewrite_rules();
    }

    public static function deactivate(): void {
        flush_rewrite_rules();
    }

    public static function create_tables(): void{
        error_log('Table created');
    }

    public static function set_defaults(): void{
        error_log('set default method run');
    }
}