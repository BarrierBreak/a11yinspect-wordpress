<?php
namespace A11YINSPECT;
defined( 'ABSPATH' ) || exit;

class API {
    
    private static ?self $instance = null;
    public static function instance(): self {
        return self::$instance ??= new self();
    }

    public function init(): void {
        self::demo_function();
        self::scan_single_page();
    }

    public function demo_function(): void {
        add_action('rest_api_init', function () {
            register_rest_route('a11yinspect/v1', '/scan', [
                'methods'  => ['GET', 'POST'],
                'callback' => [ $this, 'start_scan_api' ],
                'permission_callback' => '__return_true'
            ]);
        });
    }

    public function start_scan_api($request) {
        $params = $request->get_json_params();
        if (!class_exists('\A11YINSPECT\Scanner')) {
            error_log('Scanner class NOT found');
        }
        $scanner = new \A11YINSPECT\Scanner();
        $data = $scanner->call_api('', '');
        return [
            'message' => 'API Working fine',
            'data' => $data,
            'received' => $params
        ];
    }

    public function scan_single_page(){
        add_action('wp_ajax_get_a11y_issues', function () {
            if (!isset($_POST['issues'])) {
                wp_send_json_error("No data");
            }
            $issues = json_decode(stripslashes($_POST['issues']), true);
            $url = $_POST['url'];
            error_log(print_r($issue, true));
        });
    }
}
