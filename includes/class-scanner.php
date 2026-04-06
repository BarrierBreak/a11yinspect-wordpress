<?php
namespace A11YINSPECT;
defined( 'ABSPATH' ) || exit;

class Scanner{
    private const DEMO_API_ENDPOINT = "";
    private const CUSTOM_PREFIX = "a11yinspect_";
    private string $api_key;

    public function __construct() {
        // $this->api_key = (string) get_option( CUSTOM_PREFIX . 'api_key', '' );
    }

    public function start( string $url, int $post_id = 0, string $scope = 'page' ): int|\WP_Error {
        global $wpdb;
        $table = $wpdb->prefix . CUSTOM_PREFIX . 'scans';
        $wpdb->insert(
            $table,
            [
                'post_id'      => $post_id,
                'scan_url'     => $url,
                'scan_type'    => $scope,
                'status'       => 'pending',
                'initiated_by' => get_current_user_id(),
                'started_at'   => current_time('mysql'),
            ],
            [
                '%d', // post_id
                '%s', // scan_url
                '%s', // scan_type
                '%s', // status
                '%d', // initiated_by
                '%s', // started_at
            ]
        );

        $scan_id = (int) $wpdb->insert_id;
        if ( ! $scan_id ) {
            return new \WP_Error( 'db_error', __( 'Could not create scan record.', 'a11yinspect' ) );
        }

        as_schedule_single_action( time(), 'a11yinspect_process_scan', [ $scan_id, $url, $scope ] );

        if ( ! function_exists( 'as_schedule_single_action' ) ) {
            $this->process( $scan_id, $url, $scope );
        }

        return $scan_id;
    }
    
    /* TODO:: Needs to update this function as not clear about which data API will take(HTML/URL) */
    public function process( int $scan_id, string $url, string $scope ): void {
        global $wpdb;
        $table = $wpdb->prefix . CUSTOM_PREFIX . 'scans';

        $wpdb->update( $table, [ 'status' => 'running' ], [ 'id' => $scan_id ] );

        $raw = $this->call_api( $url, $scope );

        if ( is_wp_error( $raw ) ) {
            $wpdb->update( $table, [ 'status' => 'failed' ], [ 'id' => $scan_id ] );
            return;
        }

        $counts = $this->save_issues( $scan_id, $raw['issues'] ?? [] );

        //taken reference from allynow
        $wpdb->update(
            $table,
            [
                'status'        => 'done',
                'total'         => $counts['total'],
                'blocker'       => $counts['blocker'],
                'critical'      => $counts['critical'],
                'major'         => $counts['major'],
                'minor'         => $counts['minor'],
                'best_practice' => $counts['best_practice'],
                'score'         => $score,
                'finished_at'   => current_time('mysql'),
            ],
            [ 'id' => $scan_id ],
            [
                '%s', // status
                '%d', // total
                '%d', // blocker
                '%d', // critical
                '%d', // major
                '%d', // minor
                '%d', // best_practice
                '%d', // score
                '%s', // finished_at
            ],
            [ '%d' ] // WHERE id
        );
    }

    public function call_api( string $url, string $scope ): array|\WP_Error {
        /* TODO:: Need to call real api */
        return self::demo_response($url);
    }

    private function save_issues( int $scan_id, array $issues ): array {
        global $wpdb;
        $table = $wpdb->prefix . CUSTOM_PREFIX . 'issues';

        $counts = [ 'blocker' => 0, 'critical' => 0, 'major' => 0, 'minor' => 0, 'best_practice' => 0,  'total' => 0 ];

        foreach ( $issues as $issue ) {
            /* TODO:: After getting the APIs need to create the entries in the DB */
        }
        return $counts;
    }

    private function demo_response( string $url ): array {
        return [
            'issues' => [
                [
                    'rule_id'        => 'image-alt',
                    'wcag_ref'       => '1.1.1',
                    'wcag_level'     => 'A',
                    'severity'       => 'critical',
                    'element'        => '<img src="/wp-content/uploads/hero.jpg">',
                    'context'        => 'Hero section',
                    'message'        => 'Image element is missing an alt attribute.',
                    'recommendation' => 'Add a descriptive alt attribute. If decorative, use alt="".',
                    'selector'       => '.hero-section > img',
                    'line_number'    => 42,
                ],
                [
                    'rule_id'        => 'color-contrast',
                    'wcag_ref'       => '1.4.3',
                    'wcag_level'     => 'AA',
                    'severity'       => 'critical',
                    'element'        => '<p class="tagline" style="color:#aaa;background:#fff;">',
                    'context'        => 'Tagline paragraph',
                    'message'        => 'Text has insufficient colour contrast ratio (2.5:1). Minimum is 4.5:1.',
                    'recommendation' => 'Increase text colour contrast. Use #767676 or darker on white.',
                    'selector'       => 'p.tagline',
                    'line_number'    => 91,
                ],
                [
                    'rule_id'        => 'button-name',
                    'wcag_ref'       => '4.1.2',
                    'wcag_level'     => 'A',
                    'severity'       => 'critical',
                    'element'        => '<button><svg aria-hidden="true">…</svg></button>',
                    'context'        => 'Primary navigation',
                    'message'        => 'Button has no accessible name.',
                    'recommendation' => 'Add aria-label="Menu" or visible text inside the button.',
                    'selector'       => 'nav .hamburger-btn',
                    'line_number'    => 18,
                ],
                [
                    'rule_id'        => 'form-label',
                    'wcag_ref'       => '1.3.1',
                    'wcag_level'     => 'A',
                    'severity'       => 'critical',
                    'element'        => '<input type="email" placeholder="Email">',
                    'context'        => 'Newsletter sign-up form',
                    'message'        => 'Form input has no associated label.',
                    'recommendation' => 'Add a <label for="…"> or use aria-label attribute.',
                    'selector'       => 'form.newsletter input[type=email]',
                    'line_number'    => 215,
                ],
                [
                    'rule_id'        => 'link-name',
                    'wcag_ref'       => '2.4.4',
                    'wcag_level'     => 'A',
                    'severity'       => 'warning',
                    'element'        => '<a href="/blog">Read more</a>',
                    'context'        => 'Blog listing cards (×6)',
                    'message'        => 'Link text "Read more" is ambiguous out of context.',
                    'recommendation' => 'Use aria-label="Read more about {post title}" or include context in visible text.',
                    'selector'       => '.blog-card a.read-more',
                    'line_number'    => 134,
                ],
                [
                    'rule_id'        => 'heading-order',
                    'wcag_ref'       => '1.3.1',
                    'wcag_level'     => 'AA',
                    'severity'       => 'warning',
                    'element'        => '<h4>Our Services</h4>',
                    'context'        => 'Services section',
                    'message'        => 'Heading level skipped from H2 to H4.',
                    'recommendation' => 'Use sequential heading levels. Replace H4 with H3.',
                    'selector'       => '#services h4',
                    'line_number'    => 78,
                ],
                [
                    'rule_id'        => 'focus-visible',
                    'wcag_ref'       => '2.4.7',
                    'wcag_level'     => 'AA',
                    'severity'       => 'warning',
                    'element'        => '<a class="nav-item">Home</a>',
                    'context'        => 'Main navigation',
                    'message'        => 'Focus indicator is not visible (outline removed via CSS).',
                    'recommendation' => 'Remove or override `outline: none` and add a visible :focus style.',
                    'selector'       => 'nav a.nav-item',
                    'line_number'    => 5,
                ],
                [
                    'rule_id'        => 'landmark-one-main',
                    'wcag_ref'       => '1.3.6',
                    'wcag_level'     => 'AAA',
                    'severity'       => 'notice',
                    'element'        => '<body>',
                    'context'        => 'Page structure',
                    'message'        => 'Page has no <main> landmark element.',
                    'recommendation' => 'Wrap the main content in <main> so screen-reader users can skip to it.',
                    'selector'       => 'body',
                    'line_number'    => 1,
                ],
                [
                    'rule_id'        => 'video-captions',
                    'wcag_ref'       => '1.2.2',
                    'wcag_level'     => 'A',
                    'severity'       => 'critical',
                    'element'        => '<video src="/intro.mp4" autoplay>',
                    'context'        => 'Intro video',
                    'message'        => 'Video element does not have captions.',
                    'recommendation' => 'Add a <track kind="captions"> element with a VTT file.',
                    'selector'       => 'section.hero video',
                    'line_number'    => 55,
                ],
                [
                    'rule_id'        => 'table-headers',
                    'wcag_ref'       => '1.3.1',
                    'wcag_level'     => 'A',
                    'severity'       => 'warning',
                    'element'        => '<table>…</table>',
                    'context'        => 'Pricing comparison table',
                    'message'        => 'Data table does not have any <th> header cells.',
                    'recommendation' => 'Add <th scope="col"> for column headers and <th scope="row"> for row headers.',
                    'selector'       => '.pricing-table table',
                    'line_number'    => 180,
                ],
                [
                    'rule_id'        => 'meta-refresh',
                    'wcag_ref'       => '2.2.1',
                    'wcag_level'     => 'A',
                    'severity'       => 'notice',
                    'element'        => '<meta http-equiv="refresh" content="30">',
                    'context'        => 'Page head',
                    'message'        => 'Page uses an automatic refresh which may disrupt users.',
                    'recommendation' => 'Remove the meta refresh or provide a way to suppress it.',
                    'selector'       => 'meta[http-equiv=refresh]',
                    'line_number'    => 8,
                ],
                [
                    'rule_id'        => 'html-lang',
                    'wcag_ref'       => '3.1.1',
                    'wcag_level'     => 'A',
                    'severity'       => 'notice',
                    'element'        => '<html>',
                    'context'        => 'Document root',
                    'message'        => 'HTML element is missing the lang attribute.',
                    'recommendation' => 'Add lang="en" (or appropriate BCP-47 language code) to <html>.',
                    'selector'       => 'html',
                    'line_number'    => 1,
                ],
            ],
        ];
    }
}

