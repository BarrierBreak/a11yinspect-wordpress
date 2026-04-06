<?php
namespace A11YINSPECT;

defined( 'ABSPATH' ) || exit;

class Database{
    private static ?self $instance = null;
    public static function instance(): self {
        return self::$instance ??= new self();
    }

    
}