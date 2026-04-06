<?php
namespace A11YINSPECT;

defined( 'ABSPATH' ) || exit;

class Fetcher {

    private const POST_TYPES = [ 'post', 'page' ];

    public static function fetch_all( int $limit = 0 ): array {
        $urls    = self::collect_urls( $limit );
        $results = [];

        foreach ( $urls as $entry ) {
            $html = self::fetch_single( $entry['url'] );

            $results[] = [
                'post_id' => $entry['post_id'],
                'title'   => $entry['title'],
                'url'     => $entry['url'],
                'html'    => is_wp_error( $html ) ? null       : $html,
                'error'   => is_wp_error( $html ) ? $html->get_error_message() : null,
            ];

            usleep( 200_000 );
        }
        return $results;
    }

    public static function fetch_single( string $url ): string|\WP_Error {
        $response = wp_remote_get( $url, [
            'timeout'    => 30,
            'sslverify'  => false,
        ] );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( (int) $code !== 200 ) {
            return new \WP_Error(
                'bad_status',
                "URL returned HTTP {$code}: {$url}"
            );
        }

        $html = wp_remote_retrieve_body( $response );

        if ( empty( trim( $html ) ) ) {
            return new \WP_Error( 'empty_body', "Empty response body for: {$url}" );
        }

        return $html;
    }

    private static function collect_urls( int $limit ): array {
        $args = [
            'post_type'      => self::POST_TYPES,
            'post_status'    => 'publish',
            'posts_per_page' => $limit > 0 ? $limit : -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'fields'         => 'ids',
        ];

        $post_ids = get_posts( $args );
        $entries  = [];

        foreach ( $post_ids as $id ) {
            $permalink = get_permalink( $id );

            if ( ! $permalink ) {
                continue;
            }

            $entries[] = [
                'post_id' => $id,
                'title'   => get_the_title( $id ),
                'url'     => $permalink,
            ];
        }
        return $entries;
    }
}