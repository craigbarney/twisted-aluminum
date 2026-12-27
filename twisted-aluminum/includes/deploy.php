<?php
/**
 * One-click deploy from the public GitHub repo craigbarney/twisted-aluminum.
 *
 * POST /wp-json/ta/v1/deploy  (administrators only, REST nonce required)
 * Downloads the main branch, copies the twisted-aluminum/ folder over this plugin,
 * then refreshes any site pages that have not been edited in WordPress.
 * The source URL is fixed here; nothing in the request can change it.
 */

defined( 'ABSPATH' ) || exit;

const TA_DEPLOY_ZIP = 'https://codeload.github.com/craigbarney/twisted-aluminum/zip/refs/heads/main';

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'ta/v1',
			'/deploy',
			array(
				'methods'             => 'POST',
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
				'callback'            => 'ta_deploy_from_github',
			)
		);
	}
);

function ta_deploy_from_github() {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	if ( ! WP_Filesystem() ) {
		return new WP_Error( 'ta_fs', 'WordPress could not get file access.', array( 'status' => 500 ) );
	}
	global $wp_filesystem;

	$zip = download_url( TA_DEPLOY_ZIP, 120 );
	if ( is_wp_error( $zip ) ) {
		return $zip;
	}
	$tmp = trailingslashit( get_temp_dir() ) . 'ta-deploy-' . wp_generate_password( 8, false );
	$res = unzip_file( $zip, $tmp );
	wp_delete_file( $zip );
	if ( is_wp_error( $res ) ) {
		$wp_filesystem->delete( $tmp, true );
		return $res;
	}
	$src  = trailingslashit( $tmp ) . 'twisted-aluminum-main/twisted-aluminum';
	$main = $src . '/twisted-aluminum.php';
	if ( ! $wp_filesystem->exists( $main ) ) {
		$wp_filesystem->delete( $tmp, true );
		return new WP_Error( 'ta_pkg', 'The download did not contain the plugin.', array( 'status' => 500 ) );
	}
	$data = get_file_data( $main, array( 'Version' => 'Version' ) );
	$dest = WP_PLUGIN_DIR . '/twisted-aluminum';
	$res  = copy_dir( $src, $dest );
	$wp_filesystem->delete( $tmp, true );
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	if ( function_exists( 'opcache_reset' ) ) {
		@opcache_reset(); // phpcs:ignore
	}
	return array(
		'ok'      => true,
		'version' => $data['Version'],
		'note'    => 'Files updated. Load any wp-admin page to refresh the site pages.',
	);
}
