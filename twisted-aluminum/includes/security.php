<?php
/**
 * Bot protection (Cloudflare Turnstile, honeypot), rate limits and general hardening.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Turnstile widget + honeypot, for our public forms. */
function ta_form_guard_fields() {
	$out = '<div class="ta-hp" aria-hidden="true"><label>Leave this empty <input type="text" name="ta_website" tabindex="-1" autocomplete="off"></label></div>';
	$out .= '<input type="hidden" name="ta_t" value="' . esc_attr( time() ) . '">';
	$site = ta_opt( 'turnstile_site' );
	if ( $site ) {
		wp_enqueue_script( 'cf-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', array(), null, true );
		$out .= '<div class="cf-turnstile" data-sitekey="' . esc_attr( $site ) . '"></div>';
	}
	return $out;
}

/** Check honeypot, a minimum fill time and Turnstile. Returns true or WP_Error. */
function ta_form_guard_check() {
	if ( ! empty( $_POST['ta_website'] ) ) {
		return new WP_Error( 'ta_bot', 'Your form could not be sent. Please try again.' );
	}
	$t = isset( $_POST['ta_t'] ) ? (int) $_POST['ta_t'] : 0;
	if ( $t && ( time() - $t ) < 3 ) {
		return new WP_Error( 'ta_bot', 'That was very quick – please try again.' );
	}
	$secret = ta_opt( 'turnstile_secret' );
	if ( $secret ) {
		$token = isset( $_POST['cf-turnstile-response'] ) ? sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ) ) : '';
		if ( ! $token ) {
			return new WP_Error( 'ta_bot', 'Please complete the check that you are not a robot.' );
		}
		$r = wp_remote_post(
			'https://challenges.cloudflare.com/turnstile/v0/siteverify',
			array(
				'timeout' => 10,
				'body'    => array(
					'secret'   => $secret,
					'response' => $token,
					'remoteip' => ta_client_ip(),
				),
			)
		);
		$ok = ! is_wp_error( $r ) ? json_decode( wp_remote_retrieve_body( $r ), true ) : null;
		if ( empty( $ok['success'] ) ) {
			return new WP_Error( 'ta_bot', 'The robot check failed. Please try again.' );
		}
	}
	return true;
}

/** Visitor IP (only used, hashed, for rate limits – never stored with an account). */
function ta_client_ip() {
	$ip = isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ? $_SERVER['HTTP_CF_CONNECTING_IP'] : ( isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '' );
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
}

/** Allow at most $max actions of $kind per IP in $window seconds. */
function ta_rate_limit( $kind, $max, $window ) {
	$key   = 'ta_rl_' . $kind . '_' . substr( hash_hmac( 'sha256', ta_client_ip(), wp_salt( 'nonce' ) ), 0, 20 );
	$count = (int) get_transient( $key );
	if ( $count >= $max ) {
		return new WP_Error( 'ta_rate', 'Too many attempts from your connection. Please wait a while and try again.' );
	}
	set_transient( $key, $count + 1, $window );
	return true;
}

/* ---------- General hardening ---------- */

// No XML-RPC (a common password-guessing route).
add_filter( 'xmlrpc_enabled', '__return_false' );

// Don't list user accounts through the public REST API.
add_filter(
	'rest_endpoints',
	function ( $endpoints ) {
		if ( ! current_user_can( 'list_users' ) ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}
);

// Stop ?author=N revealing user names.
add_action(
	'template_redirect',
	function () {
		if ( is_author() && ! current_user_can( 'list_users' ) ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}
);

// Vague login errors.
add_filter(
	'login_errors',
	function ( $msg ) {
		return ( false !== strpos( $msg, 'pending' ) || false !== strpos( $msg, 'not been approved' ) ) ? $msg : 'The email or password is not right.';
	}
);
