<?php
/**
 * Populära resor automatiskt från bokningar.
 *
 * Bokningsregistret (projektet Bokningar, Apps Script Populara.gs) skickar en gång i veckan
 * de mest bokade resorna de senaste veckorna: POST /wp-json/cvfs/v1/populara med
 * headern X-Cvfs-Key och { weeks, trips: [ { url, name, count, year, last } ] }.
 * Bara resornas adresser och antal – inga personuppgifter.
 *
 * Listan sparas i optionen cvfs_popular. Sektionen "Populära resor" i läget "bookings" visar
 * de första `count` (standard 10) självguidade, publicerade resorna i listan (minus "Visa aldrig"),
 * och fyller på med den manuella listan om det blir för få.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CVFS_POPULAR_OPTION', 'cvfs_popular' );
define( 'CVFS_POPULAR_KEY_OPTION', 'cvfs_popular_key' );

/** Nyckeln som Bokningar skickar (skapas första gången). */
function cvfs_popular_key( $renew = false ) {
	$key = (string) get_option( CVFS_POPULAR_KEY_OPTION, '' );
	if ( '' === $key || $renew ) {
		$key = wp_generate_password( 40, false, false );
		update_option( CVFS_POPULAR_KEY_OPTION, $key, false );
	}
	return $key;
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'cvfs/v1',
			'/populara',
			array(
				'methods'             => 'POST',
				'callback'            => 'cvfs_popular_receive',
				'permission_callback' => function ( $req ) {
					$sent = (string) $req->get_header( 'x_cvfs_key' );
					$key  = (string) get_option( CVFS_POPULAR_KEY_OPTION, '' );
					return '' !== $key && '' !== $sent && hash_equals( $key, $sent );
				},
			)
		);
	}
);

/** Ta emot listan från bokningsregistret. */
function cvfs_popular_receive( WP_REST_Request $req ) {
	$body  = $req->get_json_params();
	$trips = is_array( $body['trips'] ?? null ) ? $body['trips'] : array();
	$items = array();
	foreach ( array_slice( $trips, 0, 60 ) as $t ) {
		$url = esc_url_raw( (string) ( $t['url'] ?? '' ) );
		if ( '' === $url ) {
			continue;
		}
		$items[] = array(
			'url'   => $url,
			'name'  => sanitize_text_field( (string) ( $t['name'] ?? '' ) ),
			'count' => absint( $t['count'] ?? 0 ),
			'year'  => absint( $t['year'] ?? 0 ),
			'last'  => sanitize_text_field( (string) ( $t['last'] ?? '' ) ),
			'page'  => cvfs_in_lang(
				cvfs_default_lang(),
				function () use ( $url ) {
					return cvfs_url_to_page_id( $url );
				}
			),
		);
	}
	update_option(
		CVFS_POPULAR_OPTION,
		array(
			'time'  => time(),
			'weeks' => absint( $body['weeks'] ?? 0 ),
			'items' => $items,
		),
		false
	);
	do_action( 'cvfs_saved', 'popular' );
	// Töm sidcachen så att förstasidan visar den nya listan.
	if ( function_exists( 'wpfc_clear_all_cache' ) ) {
		wpfc_clear_all_cache( true );
	}
	return array(
		'ok'      => true,
		'trips'   => count( $items ),
		'matched' => count( array_filter( wp_list_pluck( $items, 'page' ) ) ),
	);
}

/** Senast mottagna listan: { time, weeks, items }. */
function cvfs_popular_data() {
	$d = get_option( CVFS_POPULAR_OPTION, array() );
	return is_array( $d ) ? $d + array(
		'time'  => 0,
		'weeks' => 0,
		'items' => array(),
	) : array(
		'time'  => 0,
		'weeks' => 0,
		'items' => array(),
	);
}

/** True om sidan (standardspråket) är en självguidad resa. */
function cvfs_is_selfguided( $page_id ) {
	$tags = cvfs_tag_ids( cvfs_trip_tags()['self'], cvfs_default_lang() );
	if ( ! $tags ) {
		return true; // Taggen finns inte – sortera inte bort något.
	}
	$own = wp_get_post_terms( $page_id, 'post_tag', array( 'fields' => 'ids' ) );
	return ! is_wp_error( $own ) && (bool) array_intersect( array_map( 'intval', $own ), $tags );
}

/**
 * Resorna för läget "Automatiskt från bokningar", på standardspråket.
 *
 * @param array $s Standardspråkets inställningar.
 * @return array[] Rader i samma format som sparade resor (egna texter ur popular.trips).
 */
function cvfs_popular_rows( $s ) {
	$want    = max( 1, (int) ( $s['popular']['count'] ?? 10 ) );
	$exclude = array_map( 'intval', (array) ( $s['popular']['exclude'] ?? array() ) );
	$ids     = array();
	foreach ( cvfs_popular_data()['items'] as $it ) {
		$id = (int) $it['page'];
		if ( ! $id || in_array( $id, $exclude, true ) || in_array( $id, $ids, true ) ) {
			continue;
		}
		$p = get_post( $id );
		if ( ! $p || 'publish' !== $p->post_status || ! cvfs_is_selfguided( $id ) ) {
			continue;
		}
		$ids[] = $id;
		if ( count( $ids ) >= $want ) {
			break;
		}
	}
	// Fyll på med den manuella listan.
	foreach ( (array) $s['popular']['trips'] as $t ) {
		if ( count( $ids ) >= $want ) {
			break;
		}
		$id = (int) $t['id'];
		if ( $id && ! in_array( $id, $ids, true ) && ! in_array( $id, $exclude, true ) ) {
			$ids[] = $id;
		}
	}
	return cvfs_follow_trips( array_map( 'cvfs_trip', $ids ), $s['popular']['trips'] );
}
