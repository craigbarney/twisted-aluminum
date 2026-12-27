<?php
/**
 * Roles, capabilities and the two private record types: saved designs and quote requests.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ta_activate() {
	add_role( 'ta_customer', 'Twisted Aluminum customer', array( 'read' => true ) );
	add_role(
		'ta_staff',
		'Twisted Aluminum staff',
		array(
			'read'         => true,
			'ta_manage'    => true,
			'upload_files' => true,
			'list_users'   => true,
		)
	);
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		$admin->add_cap( 'ta_manage' );
	}
	if ( ! get_option( 'ta_settings' ) ) {
		add_option( 'ta_settings', ta_default_settings() );
	}
	ta_register_types();
	flush_rewrite_rules();
}

function ta_deactivate() {
	wp_clear_scheduled_hook( 'ta_daily' );
	flush_rewrite_rules();
}

function ta_register_types() {
	$caps = array(
		'edit_post'              => 'ta_manage',
		'read_post'              => 'ta_manage',
		'delete_post'            => 'ta_manage',
		'edit_posts'             => 'ta_manage',
		'edit_others_posts'      => 'ta_manage',
		'publish_posts'          => 'ta_manage',
		'read_private_posts'     => 'ta_manage',
		'delete_posts'           => 'ta_manage',
		'delete_others_posts'    => 'ta_manage',
		'delete_published_posts' => 'ta_manage',
		'edit_published_posts'   => 'ta_manage',
		'create_posts'           => 'do_not_allow',
	);
	$common = array(
		'public'              => false,
		'publicly_queryable'  => false,
		'exclude_from_search' => true,
		'show_ui'             => true,
		'show_in_menu'        => false,
		'show_in_rest'        => false,
		'has_archive'         => false,
		'rewrite'             => false,
		'query_var'           => false,
		'supports'            => array( 'title', 'author' ),
		'capabilities'        => $caps,
		'map_meta_cap'        => false,
	);
	register_post_type(
		'ta_design',
		array_merge(
			$common,
			array(
				'labels' => array(
					'name'          => 'Saved designs',
					'singular_name' => 'Saved design',
					'edit_item'     => 'Saved design',
					'search_items'  => 'Search designs',
					'not_found'     => 'No saved designs yet.',
				),
			)
		)
	);
	register_post_type(
		'ta_quote',
		array_merge(
			$common,
			array(
				'labels' => array(
					'name'          => 'Quote requests',
					'singular_name' => 'Quote request',
					'edit_item'     => 'Quote request',
					'search_items'  => 'Search quote requests',
					'not_found'     => 'No quote requests yet.',
				),
			)
		)
	);
}
add_action( 'init', 'ta_register_types' );

/** Make sure roles exist after an update without re-activation. */
add_action(
	'admin_init',
	function () {
		if ( get_option( 'ta_db_version' ) !== TA_VERSION ) {
			ta_activate();
			update_option( 'ta_db_version', TA_VERSION );
		}
	}
);

/* ---------- Data retention (as stated in the privacy notice) ---------- */

add_action(
	'wp_login',
	function ( $login, $user ) {
		update_user_meta( $user->ID, 'ta_last_login', time() );
	},
	10,
	2
);

add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'ta_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'ta_daily' );
		}
	}
);

add_action(
	'ta_daily',
	function () {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		// Customer accounts with no sign-in for three years.
		$cut   = time() - 3 * YEAR_IN_SECONDS;
		$users = get_users(
			array(
				'role'   => 'ta_customer',
				'number' => 200,
				'fields' => array( 'ID', 'user_registered' ),
			)
		);
		foreach ( $users as $u ) {
			$last = (int) get_user_meta( $u->ID, 'ta_last_login', true );
			$last = $last ? $last : strtotime( $u->user_registered );
			if ( $last && $last < $cut && ! ta_is_staff( $u->ID ) ) {
				ta_erase_user_data( $u->ID );
				wp_delete_user( $u->ID );
			}
		}
		// Quote requests older than six years.
		$old = get_posts(
			array(
				'post_type'      => 'ta_quote',
				'post_status'    => 'any',
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'date_query'     => array( array( 'before' => '6 years ago' ) ),
			)
		);
		foreach ( $old as $id ) {
			wp_delete_post( $id, true );
		}
	}
);
