<?php
/**
 * Saved designs: private records owned by one customer, reached through a small REST API
 * (ta/v1/designs). A customer only ever sees and changes their own designs.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const TA_MAX_DESIGNS = 300;

/** Store / read the design JSON. */
function ta_design_json( $post_id ) {
	return (string) get_post_meta( $post_id, '_ta_json', true );
}

function ta_set_design_json( $post_id, $json ) {
	update_post_meta( $post_id, '_ta_json', wp_slash( $json ) );
	$d = json_decode( $json, true );
	$s = ta_design_summary( $d );
	update_post_meta( $post_id, '_ta_fins', $s['fins'] );
	update_post_meta( $post_id, '_ta_types', $s['types'] );
	update_post_meta( $post_id, '_ta_profile', $s['profile'] );
}

/** Create a design for a user. Returns post ID or WP_Error. */
function ta_create_design( $user_id, $title, $json, $shared_by = '' ) {
	$d = ta_parse_design( $json );
	if ( is_wp_error( $d ) ) {
		return $d;
	}
	$count = (int) ( new WP_Query(
		array(
			'post_type'      => 'ta_design',
			'author'         => $user_id,
			'post_status'    => 'any',
			'fields'         => 'ids',
			'posts_per_page' => 1,
			'no_found_rows'  => false,
		)
	) )->found_posts;
	if ( $count >= TA_MAX_DESIGNS ) {
		return new WP_Error( 'ta_limit', 'You have reached the limit of saved designs. Delete some old ones first.' );
	}
	$title = sanitize_text_field( $title );
	if ( '' === $title ) {
		$s     = ta_design_summary( $d );
		$title = $s['project'] ? $s['project'] : 'Untitled design';
	}
	$id = wp_insert_post(
		array(
			'post_type'   => 'ta_design',
			'post_status' => 'private',
			'post_title'  => mb_substr( $title, 0, 140 ),
			'post_author' => $user_id,
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	ta_set_design_json( $id, $json );
	if ( $shared_by ) {
		update_post_meta( $id, '_ta_shared_by', sanitize_text_field( $shared_by ) );
	}
	return $id;
}

/** Can the current user reach this design? */
function ta_can_access_design( $post_id, $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	$p       = get_post( $post_id );
	if ( ! $p || 'ta_design' !== $p->post_type ) {
		return false;
	}
	return (int) $p->post_author === (int) $user_id || ta_is_staff( $user_id );
}

/** Latest quote status for a design. */
function ta_design_quote_status( $design_id ) {
	$q = get_posts(
		array(
			'post_type'      => 'ta_quote',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'meta_key'       => '_ta_design_id',
			'meta_value'     => (int) $design_id,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
	if ( ! $q ) {
		return '';
	}
	$s = get_post_meta( $q[0]->ID, '_ta_status', true );
	$all = ta_quote_statuses();
	return isset( $all[ $s ] ) ? $all[ $s ] : 'Received';
}

function ta_design_rest_item( $p, $with_json = false ) {
	$item = array(
		'id'        => $p->ID,
		'title'     => get_post_field( 'post_title', $p ),
		'updated'   => get_post_modified_time( 'c', true, $p ),
		'updated_h' => human_time_diff( get_post_modified_time( 'U', true, $p ), time() ) . ' ago',
		'fins'      => (int) get_post_meta( $p->ID, '_ta_fins', true ),
		'types'     => (int) get_post_meta( $p->ID, '_ta_types', true ),
		'profile'   => (string) get_post_meta( $p->ID, '_ta_profile', true ),
		'shared_by' => (string) get_post_meta( $p->ID, '_ta_shared_by', true ),
		'quote'     => ta_design_quote_status( $p->ID ),
		'open_url'  => ta_url( 'designer', array( 'design' => $p->ID ) ),
		'quote_url' => ta_url( 'request-a-quote', array( 'design' => $p->ID ) ),
	);
	if ( $with_json ) {
		$item['json'] = ta_design_json( $p->ID );
	}
	return $item;
}

/* ---------- REST API ---------- */

function ta_rest_can() {
	if ( ! is_user_logged_in() ) {
		return new WP_Error( 'ta_auth', 'Please sign in.', array( 'status' => 401 ) );
	}
	if ( ! ta_is_approved() ) {
		return new WP_Error( 'ta_pending', 'Your account is waiting for approval.', array( 'status' => 403 ) );
	}
	return true;
}

function ta_rest_own( WP_REST_Request $r ) {
	$ok = ta_rest_can();
	if ( true !== $ok ) {
		return $ok;
	}
	return ta_can_access_design( (int) $r['id'] ) ? true : new WP_Error( 'ta_forbidden', 'Design not found.', array( 'status' => 404 ) );
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'ta/v1',
			'/designs',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => 'ta_rest_can',
					'callback'            => function () {
						$posts = get_posts(
							array(
								'post_type'      => 'ta_design',
								'post_status'    => 'private',
								'author'         => get_current_user_id(),
								'posts_per_page' => TA_MAX_DESIGNS,
								'orderby'        => 'modified',
								'order'          => 'DESC',
							)
						);
						return array_map( 'ta_design_rest_item', $posts );
					},
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => 'ta_rest_can',
					'callback'            => function ( WP_REST_Request $r ) {
						$id = ta_create_design( get_current_user_id(), (string) $r['title'], (string) $r['json'] );
						if ( is_wp_error( $id ) ) {
							$id->add_data( array( 'status' => 400 ) );
							return $id;
						}
						return ta_design_rest_item( get_post( $id ) );
					},
				),
			)
		);
		register_rest_route(
			'ta/v1',
			'/designs/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => 'ta_rest_own',
					'callback'            => function ( WP_REST_Request $r ) {
						return ta_design_rest_item( get_post( (int) $r['id'] ), true );
					},
				),
				array(
					'methods'             => 'PUT',
					'permission_callback' => 'ta_rest_own',
					'callback'            => function ( WP_REST_Request $r ) {
						$id  = (int) $r['id'];
						$upd = array( 'ID' => $id );
						if ( null !== $r['title'] && '' !== trim( (string) $r['title'] ) ) {
							$upd['post_title'] = mb_substr( sanitize_text_field( $r['title'] ), 0, 140 );
						}
						if ( null !== $r['json'] ) {
							$d = ta_parse_design( (string) $r['json'] );
							if ( is_wp_error( $d ) ) {
								$d->add_data( array( 'status' => 400 ) );
								return $d;
							}
							ta_set_design_json( $id, (string) $r['json'] );
						}
						wp_update_post( $upd );
						return ta_design_rest_item( get_post( $id ) );
					},
				),
				array(
					'methods'             => 'DELETE',
					'permission_callback' => 'ta_rest_own',
					'callback'            => function ( WP_REST_Request $r ) {
						wp_delete_post( (int) $r['id'], true );
						return array( 'deleted' => true );
					},
				),
			)
		);
		register_rest_route(
			'ta/v1',
			'/designs/(?P<id>\d+)/duplicate',
			array(
				'methods'             => 'POST',
				'permission_callback' => 'ta_rest_own',
				'callback'            => function ( WP_REST_Request $r ) {
					$src = get_post( (int) $r['id'] );
					$id  = ta_create_design( get_current_user_id(), 'Copy of ' . $src->post_title, ta_design_json( $src->ID ) );
					if ( is_wp_error( $id ) ) {
						$id->add_data( array( 'status' => 400 ) );
						return $id;
					}
					return ta_design_rest_item( get_post( $id ) );
				},
			)
		);
		register_rest_route(
			'ta/v1',
			'/designs/(?P<id>\d+)/share',
			array(
				'methods'             => 'POST',
				'permission_callback' => 'ta_rest_own',
				'callback'            => 'ta_rest_share',
			)
		);
	}
);

/**
 * Share = give the colleague their own copy. If they have no account yet, they get an
 * invitation and the copy arrives when their account is approved.
 */
function ta_rest_share( WP_REST_Request $r ) {
	$email = sanitize_email( (string) $r['email'] );
	if ( ! is_email( $email ) ) {
		return new WP_Error( 'ta_email', 'Please enter a valid email address.', array( 'status' => 400 ) );
	}
	$rl = ta_rate_limit( 'share', 30, HOUR_IN_SECONDS );
	if ( is_wp_error( $rl ) ) {
		$rl->add_data( array( 'status' => 429 ) );
		return $rl;
	}
	$src  = get_post( (int) $r['id'] );
	$me   = wp_get_current_user();
	$from = $me->display_name . ( get_user_meta( $me->ID, 'ta_company', true ) ? ' (' . get_user_meta( $me->ID, 'ta_company', true ) . ')' : '' );
	$to   = get_user_by( 'email', $email );

	if ( $to && (int) $to->ID === (int) $me->ID ) {
		return new WP_Error( 'ta_self', 'That is your own email address.', array( 'status' => 400 ) );
	}
	if ( $to && ta_is_approved( $to->ID ) ) {
		$id = ta_create_design( $to->ID, $src->post_title, ta_design_json( $src->ID ), $from );
		if ( is_wp_error( $id ) ) {
			$id->add_data( array( 'status' => 400 ) );
			return $id;
		}
		ta_mail(
			$email,
			$me->display_name . ' shared a twisted fin design with you',
			'<p>' . esc_html( $from ) . ' shared the design <strong>' . esc_html( $src->post_title ) . '</strong> with you.</p><p><a href="' . esc_url( ta_url( 'designer', array( 'design' => $id ) ) ) . '">Open it in the Wall Designer</a></p>',
			array(),
			$me->user_email
		);
		return array( 'message' => 'Shared. ' . $email . ' now has a copy in My designs.' );
	}
	// No account (or not approved yet): keep an invitation on the design.
	$invites   = (array) get_post_meta( $src->ID, '_ta_invites', true );
	$invites[] = array(
		'email' => strtolower( $email ),
		'from'  => $from,
		'at'    => time(),
	);
	update_post_meta( $src->ID, '_ta_invites', array_slice( $invites, -50 ) );
	update_post_meta( $src->ID, '_ta_invite_emails', implode( ' ', array_unique( wp_list_pluck( $invites, 'email' ) ) ) );
	ta_mail(
		$email,
		$me->display_name . ' wants to share a twisted fin design with you',
		'<p>' . esc_html( $from ) . ' wants to share the design <strong>' . esc_html( $src->post_title ) . '</strong> with you on Twisted Aluminum.</p><p><a href="' . esc_url( ta_url( 'account', array( 'signup' => 1 ) ) ) . '#ta-register">Create your free account</a> with this email address. The design will be waiting in My designs once your account is ready.</p>',
		array(),
		$me->user_email
	);
	return array( 'message' => $email . ' has no account yet, so we sent an invitation. The design will appear in their account once it is approved.' );
}

/** Deliver waiting shares when an account is approved. */
function ta_deliver_invites( $user_id ) {
	$u = get_userdata( $user_id );
	if ( ! $u ) {
		return;
	}
	$email = strtolower( $u->user_email );
	$q     = get_posts(
		array(
			'post_type'      => 'ta_design',
			'post_status'    => 'any',
			'posts_per_page' => 100,
			'meta_query'     => array(
				array(
					'key'     => '_ta_invite_emails',
					'value'   => $email,
					'compare' => 'LIKE',
				),
			),
		)
	);
	foreach ( $q as $p ) {
		$invites = (array) get_post_meta( $p->ID, '_ta_invites', true );
		$keep    = array();
		foreach ( $invites as $inv ) {
			if ( isset( $inv['email'] ) && $inv['email'] === $email ) {
				ta_create_design( $user_id, $p->post_title, ta_design_json( $p->ID ), $inv['from'] );
			} else {
				$keep[] = $inv;
			}
		}
		update_post_meta( $p->ID, '_ta_invites', $keep );
		update_post_meta( $p->ID, '_ta_invite_emails', implode( ' ', array_unique( wp_list_pluck( $keep, 'email' ) ) ) );
	}
}
add_action( 'ta_user_approved', 'ta_deliver_invites' );

/** Staff download of a design or a quote's design as an .alubend file (for the internal quote tool). */
add_action(
	'admin_post_ta_download',
	function () {
		$id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
		check_admin_referer( 'ta_download_' . $id );
		$p = get_post( $id );
		if ( ! $p || ! in_array( $p->post_type, array( 'ta_design', 'ta_quote' ), true ) ) {
			wp_die( 'Not found.' );
		}
		$allowed = ta_is_staff() || ( 'ta_design' === $p->post_type && ta_can_access_design( $id ) );
		if ( ! $allowed ) {
			wp_die( 'Not allowed.' );
		}
		$json = ta_design_json( $id );
		if ( '' === $json ) {
			wp_die( 'This request has no design attached.' );
		}
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . ta_design_filename( $p->post_title ) . '"' );
		echo $json; // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}
);

function ta_download_url( $post_id ) {
	return wp_nonce_url( admin_url( 'admin-post.php?action=ta_download&id=' . (int) $post_id ), 'ta_download_' . (int) $post_id );
}
