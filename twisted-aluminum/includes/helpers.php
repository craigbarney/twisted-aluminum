<?php
/**
 * Shared helpers: settings, page links, account status, e-mail.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Default settings. */
function ta_default_settings() {
	return array(
		'sales_email'      => get_option( 'admin_email' ),
		'teams_webhook'    => '',
		'require_approval' => 1,
		'guest_quotes'     => 1,
		'turnstile_site'   => '',
		'turnstile_secret' => '',
		'main_phone'       => '',
		'privacy_email'    => '',
		'whole_site'       => 1,
		'ga4_id'           => '',
		'social'           => array(),
		'company_line'     => 'Twisted Aluminum is a trading name of Alubend USA LLC · 1220 Claussen Drive, Woodstock, IL 60098',
	);
}

/** Read one setting. */
function ta_opt( $key ) {
	$all = wp_parse_args( (array) get_option( 'ta_settings', array() ), ta_default_settings() );
	return isset( $all[ $key ] ) ? $all[ $key ] : '';
}

/** The site's pages, by slug. Title => slug. */
function ta_pages() {
	return array(
		'home'          => array( 'title' => 'Twisted Aluminum', 'file' => 'home.html' ),
		'what-twisting-can-do' => array( 'title' => 'What twisting can do', 'file' => 'capability.html' ),
		'designer'      => array( 'title' => 'Wall Designer', 'file' => 'designer.html' ),
		'news'          => array( 'title' => 'News', 'file' => '' ),
		'projects'      => array( 'title' => 'Projects', 'file' => 'projects.html' ),
		'architects-engineers-contractors' => array( 'title' => 'Architects, engineers and contractors', 'file' => 'audiences.html' ),
		'request-a-quote' => array( 'title' => 'Request a quote', 'file' => 'quote.html' ),
		'account'       => array( 'title' => 'My account', 'file' => 'account.html' ),
		'privacy'       => array( 'title' => 'Privacy notice', 'file' => 'privacy.html' ),
		'terms'         => array( 'title' => 'Terms of use', 'file' => 'terms.html' ),
	);
}

/** URL of one of our pages (falls back to the home URL + slug). */
function ta_url( $slug, $args = array() ) {
	if ( 'home' === $slug ) {
		$url = home_url( '/' );
	} else {
		$page = get_page_by_path( $slug );
		$url  = $page ? get_permalink( $page ) : home_url( '/' . $slug . '/' );
	}
	return $args ? add_query_arg( $args, $url ) : $url;
}

/** Staff can see every design and quote. */
function ta_is_staff( $user_id = 0 ) {
	return $user_id ? user_can( $user_id, 'ta_manage' ) : current_user_can( 'ta_manage' );
}

/** Account status for customers: pending | approved | rejected. Staff are always approved. */
function ta_user_status( $user_id ) {
	if ( ! $user_id ) {
		return '';
	}
	if ( ta_is_staff( $user_id ) ) {
		return 'approved';
	}
	$s = get_user_meta( $user_id, 'ta_status', true );
	return $s ? $s : 'approved';
}

function ta_is_approved( $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	return $user_id && 'approved' === ta_user_status( $user_id );
}

/** Roles a customer can pick. */
function ta_roles() {
	return array(
		'architect'  => 'Architect / designer',
		'engineer'   => 'Structural or façade engineer',
		'contractor' => 'Main contractor / installer',
		'owner'      => 'Building owner / developer',
		'other'      => 'Other',
	);
}

/** Quote request statuses. */
function ta_quote_statuses() {
	return array(
		'received' => 'Received',
		'priced'   => 'Being priced',
		'sent'     => 'Quote sent',
		'closed'   => 'Closed',
	);
}

/** Send a plain, branded HTML e-mail. */
function ta_mail( $to, $subject, $html_body, $attachments = array(), $reply_to = '' ) {
	$headers = array( 'Content-Type: text/html; charset=UTF-8' );
	if ( $reply_to && is_email( $reply_to ) ) {
		$headers[] = 'Reply-To: ' . $reply_to;
	}
	$logo = esc_url( TA_URL . 'assets/img/twisted-aluminum-logo-light.png' );
	$body = '<div style="font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.5;color:#222;max-width:620px">'
		. '<p><img src="' . $logo . '" alt="Twisted Aluminum" style="height:28px;width:auto"></p>'
		. $html_body
		. '<p style="color:#777;font-size:12px;border-top:1px solid #ddd;padding-top:10px;margin-top:24px">' . esc_html( ta_opt( 'company_line' ) ) . '</p></div>';
	return wp_mail( $to, $subject, $body, $headers, $attachments );
}

/** Staff recipients for alerts. */
function ta_sales_emails() {
	$list = array_filter( array_map( 'trim', explode( ',', (string) ta_opt( 'sales_email' ) ) ), 'is_email' );
	return $list ? $list : array( get_option( 'admin_email' ) );
}

/**
 * Validate a design text from the Wall Designer.
 * Returns the decoded array or WP_Error.
 */
function ta_parse_design( $text ) {
	$text = is_string( $text ) ? trim( $text ) : '';
	if ( '' === $text ) {
		return new WP_Error( 'ta_empty', 'No design was given.' );
	}
	if ( strlen( $text ) > 8 * MB_IN_BYTES ) {
		return new WP_Error( 'ta_big', 'This design is too large (over 8 MB). Remove your own background photo and try again.' );
	}
	$d = json_decode( $text, true );
	if ( ! is_array( $d ) || ! isset( $d['app'] ) || 'alubend-twist-design' !== $d['app'] || empty( $d['profile'] ) || ! isset( $d['types'] ) ) {
		return new WP_Error( 'ta_bad', 'This is not a Twisted Fin Wall Designer design file.' );
	}
	return $d;
}

/** One-line summary of a design array. */
function ta_design_summary( $d ) {
	if ( ! is_array( $d ) ) {
		return array( 'fins' => 0, 'types' => 0, 'profile' => '', 'project' => '' );
	}
	return array(
		'fins'    => isset( $d['wall']['count'] ) ? (int) $d['wall']['count'] : 0,
		'types'   => isset( $d['types'] ) && is_array( $d['types'] ) ? count( $d['types'] ) : 0,
		'profile' => isset( $d['profile']['name'] ) ? sanitize_text_field( $d['profile']['name'] ) : '',
		'project' => isset( $d['project'] ) ? sanitize_text_field( $d['project'] ) : '',
	);
}

/** Where privacy requests go: the setting, else the first sales email. */
function ta_privacy_email() {
	$p = ta_opt( 'privacy_email' );
	if ( is_email( $p ) ) {
		return $p;
	}
	$s = ta_sales_emails();
	return $s[0];
}

/** A safe file name for a design download. */
function ta_design_filename( $title ) {
	$name = sanitize_file_name( preg_replace( '/[^A-Za-z0-9 _.-]+/', '-', remove_accents( $title ? $title : 'design' ) ) );
	return ( $name ? $name : 'design' ) . '.alubend';
}
