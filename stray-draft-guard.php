<?php
/**
 * Plugin Name: Stray Draft Guard
 * Description: Stops unpublished posts that share a slug with a published one (for example a Rewrite & Republish copy) from being shown under it, or from turning it into a 404. Adds a Site Health check that lists them.
 * Version: 1.0.1
 * Requires at least: 5.2
 * Requires PHP: 7.4
 * Author: Gioxx
 * Author URI: https://gioxx.org
 * Plugin URI: https://github.com/gioxx/wp-stray-draft-guard
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: stray-draft-guard
 *
 * GitHub Plugin URI: gioxx/wp-stray-draft-guard
 * GitHub Branch: main
 * Release Asset: true
 *
 * @package StrayDraftGuard
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'STRAY_DRAFT_GUARD_VERSION', '1.0.1' );

/*
 * -------------------------------------------------------------------------
 * Front end: keep singular views to the published post
 * -------------------------------------------------------------------------
 *
 * For a singular request (a post or page looked up by its slug) WP_Query adds
 * no post_status condition and no LIMIT, then checks the status of the first
 * row only. When an unpublished post shares the slug of a published one:
 *
 * - if the published post comes first, the unpublished one is still in the
 *   loop and the theme prints it below, comments form included;
 * - if the unpublished post comes first (newer date), it fails the check and
 *   the whole result is emptied, so visitors get a 404.
 *
 * Running on posts_results, before that check, removes the unpublished rows
 * whenever at least one row has a viewable status.
 */

/**
 * Whether a post has a status that anyone may view.
 *
 * @param WP_Post $post Post object.
 * @return bool
 */
function stray_draft_guard_is_viewable( $post ) {
	if ( function_exists( 'is_post_status_viewable' ) ) {
		return is_post_status_viewable( get_post_status( $post ) );
	}

	$status = get_post_status_object( get_post_status( $post ) );

	return $status && $status->public;
}

/**
 * Drops unpublished rows from singular results that also hold a viewable post.
 *
 * @param WP_Post[] $posts Query results.
 * @param WP_Query  $query The query.
 * @return WP_Post[]
 */
function stray_draft_guard_filter_results( $posts, $query ) {
	if ( ! is_array( $posts ) || count( $posts ) < 2 ) {
		return $posts;
	}

	if ( ! ( $query instanceof WP_Query ) || ! ( $query->is_single || $query->is_page ) ) {
		return $posts;
	}

	// A preview asks for a specific post: leave it alone.
	if ( $query->is_preview() ) {
		return $posts;
	}

	/**
	 * Filters whether Stray Draft Guard cleans the results of this query.
	 *
	 * @param bool     $enabled Default true.
	 * @param WP_Query $query   The query.
	 */
	if ( ! apply_filters( 'stray_draft_guard_enabled', true, $query ) ) {
		return $posts;
	}

	$viewable = array();
	foreach ( $posts as $post ) {
		if ( $post instanceof WP_Post && stray_draft_guard_is_viewable( $post ) ) {
			$viewable[] = $post;
		}
	}

	if ( empty( $viewable ) || count( $viewable ) === count( $posts ) ) {
		return $posts;
	}

	return $viewable;
}
add_filter( 'posts_results', 'stray_draft_guard_filter_results', 10, 2 );

/*
 * -------------------------------------------------------------------------
 * Site Health: list the slugs at risk
 * -------------------------------------------------------------------------
 */

/**
 * Finds unpublished posts that share a slug with a published post of the same type.
 *
 * @return array<int, object{id: int, status: string, type: string, slug: string, published_id: int}>
 */
function stray_draft_guard_find_conflicts() {
	global $wpdb;

	$types = array_values( array_filter( get_post_types( array(), 'names' ), 'is_post_type_viewable' ) );
	$types = array_diff( $types, array( 'attachment' ) );

	$public_statuses = array_values( get_post_stati( array( 'public' => true ) ) );

	if ( empty( $types ) || empty( $public_statuses ) ) {
		return array();
	}

	$skip_statuses = array_merge( $public_statuses, array( 'trash', 'auto-draft', 'inherit' ) );

	$type_in   = implode( ',', array_fill( 0, count( $types ), '%s' ) );
	$public_in = implode( ',', array_fill( 0, count( $public_statuses ), '%s' ) );
	$skip_in   = implode( ',', array_fill( 0, count( $skip_statuses ), '%s' ) );

	// $type_in, $skip_in and $public_in are lists of %s placeholders built above, never
	// data: every value goes through $wpdb->prepare(). Site Health runs this once per
	// check, so no cache is needed.
	// phpcs:disable WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
	$sql = $wpdb->prepare(
		"SELECT d.ID AS id, d.post_status AS status, d.post_type AS type, d.post_name AS slug, p.ID AS published_id
		FROM {$wpdb->posts} d
		INNER JOIN {$wpdb->posts} p
			ON p.post_name = d.post_name AND p.post_type = d.post_type AND p.ID <> d.ID
		WHERE d.post_name <> ''
			AND d.post_type IN ($type_in)
			AND d.post_status NOT IN ($skip_in)
			AND p.post_status IN ($public_in)
		ORDER BY d.ID
		LIMIT 50",
		array_merge( array_values( $types ), $skip_statuses, $public_statuses )
	);

	$rows = $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	// phpcs:enable

	return is_array( $rows ) ? $rows : array();
}

/**
 * Site Health test.
 *
 * @return array
 */
function stray_draft_guard_site_health_test() {
	$conflicts = stray_draft_guard_find_conflicts();

	$result = array(
		'label'       => __( 'No unpublished posts share a slug with a published one', 'stray-draft-guard' ),
		'status'      => 'good',
		'badge'       => array(
			'label' => __( 'Privacy', 'stray-draft-guard' ),
			'color' => 'blue',
		),
		'description' => '<p>' . esc_html__( 'Without a guard, WordPress shows an unpublished post below the published one that shares its slug, or answers with a 404.', 'stray-draft-guard' ) . '</p>',
		'actions'     => '',
		'test'        => 'stray_draft_guard',
	);

	if ( empty( $conflicts ) ) {
		return $result;
	}

	$items = '';
	foreach ( $conflicts as $row ) {
		$items .= sprintf(
			'<li>%1$s (#%2$d, %3$s) &rarr; %4$s (#%5$d)</li>',
			esc_html( get_the_title( (int) $row->id ) ),
			(int) $row->id,
			esc_html( $row->status ),
			esc_html( $row->slug ),
			(int) $row->published_id
		);
	}

	$result['status']      = 'recommended';
	$result['label']       = __( 'Some unpublished posts share a slug with a published one', 'stray-draft-guard' );
	$result['description'] = '<p>' . esc_html__( 'Stray Draft Guard keeps these posts off the published pages, but they should still get a slug of their own, be published or be deleted. Rewrite & Republish copies are a common cause.', 'stray-draft-guard' ) . '</p><ul>' . $items . '</ul>';

	return $result;
}

/**
 * Registers the Site Health test.
 *
 * @param array $tests Site Health tests.
 * @return array
 */
function stray_draft_guard_register_test( $tests ) {
	$tests['direct']['stray_draft_guard'] = array(
		'label' => __( 'Unpublished posts sharing a slug', 'stray-draft-guard' ),
		'test'  => 'stray_draft_guard_site_health_test',
	);

	return $tests;
}
add_filter( 'site_status_tests', 'stray_draft_guard_register_test' );

/*
 * -------------------------------------------------------------------------
 * Plugins screen
 * -------------------------------------------------------------------------
 */

/**
 * Links under the plugin description: the GitHub repository (unless the row
 * already links to it) and the author's plugin gallery.
 *
 * @param string[] $links Row meta links.
 * @param string   $file  Plugin basename of the row.
 * @return string[]
 */
function stray_draft_guard_plugin_row_meta( $links, $file ) {
	if ( plugin_basename( __FILE__ ) !== $file ) {
		return $links;
	}
	if ( false === strpos( implode( ' ', (array) $links ), 'https://github.com/gioxx/wp-stray-draft-guard' ) ) {
		$links[] = '<a href="https://github.com/gioxx/wp-stray-draft-guard" target="_blank" rel="noopener noreferrer">' . esc_html__( 'View on GitHub', 'stray-draft-guard' ) . '</a>';
	}
	$links[] = '<a href="https://wordpress.gxware.org/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'More plugins by Gioxx', 'stray-draft-guard' ) . '</a>';

	return $links;
}
add_filter( 'plugin_row_meta', 'stray_draft_guard_plugin_row_meta', 10, 2 );
