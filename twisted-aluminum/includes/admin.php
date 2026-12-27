<?php
/**
 * Staff area in wp-admin: quote requests, saved designs, account approval, settings, page setup.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Menu ---------- */

function ta_pending_count() {
	$q = new WP_User_Query(
		array(
			'meta_key'    => 'ta_status',
			'meta_value'  => 'pending',
			'count_total' => true,
			'number'      => 1,
			'fields'      => 'ID',
		)
	);
	return (int) $q->get_total();
}

function ta_new_quote_count() {
	$q = new WP_Query(
		array(
			'post_type'      => 'ta_quote',
			'post_status'    => 'any',
			'meta_key'       => '_ta_status',
			'meta_value'     => 'received',
			'fields'         => 'ids',
			'posts_per_page' => 1,
		)
	);
	return (int) $q->found_posts;
}

add_action(
	'admin_menu',
	function () {
		$nq     = ta_new_quote_count();
		$np     = ta_pending_count();
		$bubble = function ( $n ) {
			return $n ? ' <span class="awaiting-mod">' . (int) $n . '</span>' : '';
		};
		add_menu_page( 'Twisted Aluminum', 'Twisted Aluminum' . $bubble( $nq + $np ), 'ta_manage', 'edit.php?post_type=ta_quote', '', 'dashicons-image-rotate', 26 );
		add_submenu_page( 'edit.php?post_type=ta_quote', 'Quote requests', 'Quote requests' . $bubble( $nq ), 'ta_manage', 'edit.php?post_type=ta_quote' );
		add_submenu_page( 'edit.php?post_type=ta_quote', 'Saved designs', 'Saved designs', 'ta_manage', 'edit.php?post_type=ta_design' );
		add_submenu_page( 'edit.php?post_type=ta_quote', 'Customer accounts', 'Customer accounts' . $bubble( $np ), 'ta_manage', 'users.php?role=ta_customer' );
		add_submenu_page( 'edit.php?post_type=ta_quote', 'Settings', 'Settings & setup', 'ta_manage', 'ta-settings', 'ta_settings_page' );
	}
);

// Highlight our menu on our screens.
add_filter(
	'parent_file',
	function ( $parent ) {
		global $current_screen;
		if ( $current_screen && in_array( $current_screen->post_type, array( 'ta_quote', 'ta_design', 'ta_download' ), true ) ) {
			return 'edit.php?post_type=ta_quote';
		}
		return $parent;
	}
);

/* ---------- Quote requests list ---------- */

add_filter(
	'manage_ta_quote_posts_columns',
	function () {
		return array(
			'cb'         => '<input type="checkbox">',
			'title'      => 'Request',
			'ta_who'     => 'Customer',
			'ta_role'    => 'Role',
			'ta_design'  => 'Design',
			'ta_status'  => 'Status',
			'date'       => 'Received',
		);
	}
);

add_action(
	'manage_ta_quote_posts_custom_column',
	function ( $col, $id ) {
		$m = function ( $k ) use ( $id ) {
			return (string) get_post_meta( $id, '_ta_' . $k, true );
		};
		switch ( $col ) {
			case 'ta_who':
				echo esc_html( $m( 'name' ) ) . '<br><span style="color:#666">' . esc_html( $m( 'company' ) ) . '</span>';
				break;
			case 'ta_role':
				echo esc_html( ta_roles()[ $m( 'role' ) ] ?? '' );
				break;
			case 'ta_design':
				if ( ta_design_json( $id ) ) {
					echo (int) $m( 'fins' ) . ' fins · ' . (int) $m( 'types' ) . ' types<br><a href="' . esc_url( ta_download_url( $id ) ) . '">Download .alubend</a>';
				} else {
					echo '<span style="color:#666">No design</span>';
				}
				break;
			case 'ta_status':
				echo esc_html( ta_quote_statuses()[ $m( 'status' ) ] ?? 'Received' );
				break;
		}
	},
	10,
	2
);

add_filter(
	'post_row_actions',
	function ( $actions, $post ) {
		if ( in_array( $post->post_type, array( 'ta_quote', 'ta_design' ), true ) ) {
			unset( $actions['inline hide-if-no-js'], $actions['view'] );
			if ( ta_design_json( $post->ID ) ) {
				$actions['ta_dl'] = '<a href="' . esc_url( ta_download_url( $post->ID ) ) . '">Download .alubend</a>';
			}
		}
		return $actions;
	},
	10,
	2
);

// Status filter above the list.
add_action(
	'restrict_manage_posts',
	function ( $post_type ) {
		if ( 'ta_quote' !== $post_type ) {
			return;
		}
		$cur = isset( $_GET['ta_status'] ) ? sanitize_key( $_GET['ta_status'] ) : '';
		echo '<select name="ta_status"><option value="">All statuses</option>';
		foreach ( ta_quote_statuses() as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select>';
	}
);
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() && $q->is_main_query() && 'ta_quote' === $q->get( 'post_type' ) && ! empty( $_GET['ta_status'] ) ) {
			$q->set( 'meta_key', '_ta_status' );
			$q->set( 'meta_value', sanitize_key( $_GET['ta_status'] ) );
		}
	}
);

/* ---------- Quote request screen ---------- */

add_action(
	'add_meta_boxes',
	function () {
		add_meta_box( 'ta_quote_details', 'Request', 'ta_quote_details_box', 'ta_quote', 'normal', 'high' );
		add_meta_box( 'ta_quote_status', 'Status', 'ta_quote_status_box', 'ta_quote', 'side', 'high' );
		add_meta_box( 'ta_design_details', 'Design', 'ta_design_details_box', 'ta_design', 'normal', 'high' );
		remove_meta_box( 'authordiv', 'ta_quote', 'normal' );
		remove_meta_box( 'authordiv', 'ta_design', 'normal' );
	}
);

function ta_quote_details_box( $post ) {
	$m   = function ( $k ) use ( $post ) {
		return (string) get_post_meta( $post->ID, '_ta_' . $k, true );
	};
	$rows = array(
		'Name'     => esc_html( $m( 'name' ) ),
		'Company'  => esc_html( $m( 'company' ) ),
		'Role'     => esc_html( ta_roles()[ $m( 'role' ) ] ?? '' ),
		'Email'    => is_email( $m( 'email' ) ) ? '<a href="mailto:' . esc_attr( $m( 'email' ) ) . '">' . esc_html( $m( 'email' ) ) . '</a>' : esc_html( $m( 'email' ) ),
		'Phone'    => esc_html( $m( 'phone' ) ),
		'Location' => esc_html( $m( 'location' ) ),
		'Account'  => (int) get_post_meta( $post->ID, '_ta_user', true ) ? '<a href="' . esc_url( get_edit_user_link( (int) get_post_meta( $post->ID, '_ta_user', true ) ) ) . '">View account</a>' : 'Guest (no account)',
	);
	echo '<table class="form-table" role="presentation"><tbody>';
	foreach ( $rows as $k => $v ) {
		echo '<tr><th scope="row">' . esc_html( $k ) . '</th><td>' . $v . '</td></tr>'; // phpcs:ignore -- escaped above.
	}
	echo '</tbody></table>';
	if ( $m( 'message' ) ) {
		echo '<h3>Message</h3><p style="white-space:pre-line;background:#f6f7f7;padding:12px">' . esc_html( $m( 'message' ) ) . '</p>';
	}
	ta_design_details_box( $post );
}

function ta_design_details_box( $post ) {
	$json = ta_design_json( $post->ID );
	if ( ! $json ) {
		echo '<p>No design attached.</p>';
		return;
	}
	$d = json_decode( $json, true );
	$s = ta_design_summary( $d );
	echo '<h3>Design</h3><p><strong>' . esc_html( $s['project'] ? $s['project'] : 'Untitled' ) . '</strong> · ' . (int) $s['fins'] . ' fins · ' . (int) $s['types'] . ' fin types · ' . esc_html( $s['profile'] ) . '</p>';
	if ( ! empty( $d['types'] ) && is_array( $d['types'] ) ) {
		echo '<table class="widefat striped" style="max-width:720px"><thead><tr><th>Fin type</th><th>Qty</th><th>Length</th><th>Twists</th></tr></thead><tbody>';
		foreach ( array_slice( $d['types'], 0, 60 ) as $t ) {
			$tw = isset( $t['twists'] ) && is_array( $t['twists'] ) ? count( $t['twists'] ) : 0;
			echo '<tr><td>' . esc_html( $t['type'] ?? '' ) . '</td><td>' . (int) ( $t['qty'] ?? 0 ) . '</td><td>' . esc_html( (string) ( $t['length'] ?? '' ) ) . ' mm</td><td>' . (int) $tw . '</td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '<p><a class="button button-primary" href="' . esc_url( ta_download_url( $post->ID ) ) . '">Download .alubend for the quote tool</a> <span class="description">Drop the file on “Import a wall design” in the internal quote tool.</span></p>';
}

function ta_quote_status_box( $post ) {
	wp_nonce_field( 'ta_status_' . $post->ID, '_ta_status_nonce' );
	$cur = get_post_meta( $post->ID, '_ta_status', true );
	echo '<select name="ta_status" style="width:100%">';
	foreach ( ta_quote_statuses() as $k => $l ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	echo '</select><p class="description">Customers with an account see this status in My account.</p>';
}

add_action(
	'save_post_ta_quote',
	function ( $post_id ) {
		if ( ! isset( $_POST['_ta_status_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_ta_status_nonce'] ) ), 'ta_status_' . $post_id ) || ! ta_is_staff() ) {
			return;
		}
		$s = sanitize_key( $_POST['ta_status'] ?? '' );
		if ( isset( ta_quote_statuses()[ $s ] ) ) {
			update_post_meta( $post_id, '_ta_status', $s );
		}
	}
);

// Keep our records private whatever the edit screen sends.
add_filter(
	'wp_insert_post_data',
	function ( $data ) {
		if ( in_array( $data['post_type'], array( 'ta_quote', 'ta_design' ), true ) && 'trash' !== $data['post_status'] && 'auto-draft' !== $data['post_status'] ) {
			$data['post_status'] = 'private';
		}
		return $data;
	}
);

/* ---------- Saved designs list ---------- */

add_filter(
	'manage_ta_design_posts_columns',
	function () {
		return array(
			'cb'       => '<input type="checkbox">',
			'title'    => 'Design',
			'ta_owner' => 'Customer',
			'ta_wall'  => 'Wall',
			'modified' => 'Last saved',
		);
	}
);
add_action(
	'manage_ta_design_posts_custom_column',
	function ( $col, $id ) {
		if ( 'ta_owner' === $col ) {
			$u = get_userdata( (int) get_post_field( 'post_author', $id ) );
			echo $u ? esc_html( $u->display_name ) . '<br><span style="color:#666">' . esc_html( get_user_meta( $u->ID, 'ta_company', true ) ) . '</span>' : '–';
		} elseif ( 'ta_wall' === $col ) {
			echo (int) get_post_meta( $id, '_ta_fins', true ) . ' fins · ' . (int) get_post_meta( $id, '_ta_types', true ) . ' types';
		} elseif ( 'modified' === $col ) {
			echo esc_html( get_the_modified_date( '', $id ) );
		}
	},
	10,
	2
);

/* ---------- Customer accounts: approval ---------- */

add_filter(
	'manage_users_columns',
	function ( $cols ) {
		$cols['ta_company'] = 'Company';
		$cols['ta_status']  = 'Twisted Aluminum';
		return $cols;
	}
);
add_filter(
	'manage_users_custom_column',
	function ( $out, $col, $uid ) {
		if ( 'ta_company' === $col ) {
			$r = get_user_meta( $uid, 'ta_role', true );
			return esc_html( get_user_meta( $uid, 'ta_company', true ) ) . ( $r ? '<br><span style="color:#666">' . esc_html( ta_roles()[ $r ] ?? '' ) . '</span>' : '' );
		}
		if ( 'ta_status' === $col ) {
			$s = get_user_meta( $uid, 'ta_status', true );
			if ( ! $s ) {
				return '';
			}
			$colors = array( 'pending' => '#b26a00', 'approved' => '#2e7d32', 'rejected' => '#a11d1d' );
			return '<strong style="color:' . esc_attr( $colors[ $s ] ?? '#333' ) . '">' . esc_html( ucfirst( $s ) ) . '</strong>';
		}
		return $out;
	},
	10,
	3
);

add_filter(
	'user_row_actions',
	function ( $actions, $user ) {
		if ( ! ta_is_staff() || ! get_user_meta( $user->ID, 'ta_status', true ) ) {
			return $actions;
		}
		$s = get_user_meta( $user->ID, 'ta_status', true );
		foreach ( array( 'approved' => 'Approve', 'rejected' => 'Reject' ) as $to => $label ) {
			if ( $s !== $to ) {
				$url               = wp_nonce_url( admin_url( 'admin-post.php?action=ta_user_status&to=' . $to . '&user=' . $user->ID ), 'ta_user_status_' . $user->ID );
				$actions[ 'ta_' . $to ] = '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
			}
		}
		return $actions;
	},
	10,
	2
);

add_action(
	'pre_get_users',
	function ( $q ) {
		if ( is_admin() && ! empty( $_GET['ta_status'] ) && isset( $GLOBALS['pagenow'] ) && 'users.php' === $GLOBALS['pagenow'] ) {
			$q->set( 'meta_key', 'ta_status' );
			$q->set( 'meta_value', sanitize_key( $_GET['ta_status'] ) );
		}
	}
);

add_filter(
	'views_users',
	function ( $views ) {
		$n                   = ta_pending_count();
		$views['ta_pending'] = '<a href="' . esc_url( admin_url( 'users.php?ta_status=pending' ) ) . '">Waiting for approval <span class="count">(' . (int) $n . ')</span></a>';
		return $views;
	}
);

function ta_set_user_status( $uid, $to ) {
	$was = get_user_meta( $uid, 'ta_status', true );
	update_user_meta( $uid, 'ta_status', $to );
	$u = get_userdata( $uid );
	if ( 'approved' === $to && 'approved' !== $was && $u ) {
		do_action( 'ta_user_approved', $uid );
		ta_mail( $u->user_email, 'Your Twisted Aluminum account is ready', '<p>Hello ' . esc_html( $u->first_name ? $u->first_name : $u->display_name ) . ',</p><p>Your account is approved. You can now save designs, share them with your team, request quotes and download bracket drawings.</p><p><a href="' . esc_url( ta_url( 'account' ) ) . '">Sign in to Twisted Aluminum</a></p>' );
	}
}

add_action(
	'admin_post_ta_user_status',
	function () {
		$uid = isset( $_GET['user'] ) ? (int) $_GET['user'] : 0;
		check_admin_referer( 'ta_user_status_' . $uid );
		if ( ! ta_is_staff() ) {
			wp_die( 'Not allowed.' );
		}
		$to = sanitize_key( $_GET['to'] ?? '' );
		if ( in_array( $to, array( 'approved', 'rejected', 'pending' ), true ) ) {
			ta_set_user_status( $uid, $to );
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'users.php?role=ta_customer' ) );
		exit;
	}
);

// Bulk approve on the Users screen.
add_filter(
	'bulk_actions-users',
	function ( $a ) {
		if ( ta_is_staff() ) {
			$a['ta_approve'] = 'Approve for Twisted Aluminum';
		}
		return $a;
	}
);
add_filter(
	'handle_bulk_actions-users',
	function ( $redirect, $action, $ids ) {
		if ( 'ta_approve' === $action && ta_is_staff() ) {
			foreach ( $ids as $id ) {
				if ( get_user_meta( (int) $id, 'ta_status', true ) ) {
					ta_set_user_status( (int) $id, 'approved' );
				}
			}
		}
		return $redirect;
	},
	10,
	3
);

/* ---------- Settings & setup ---------- */

add_action(
	'admin_init',
	function () {
		register_setting(
			'ta_settings',
			'ta_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => function ( $in ) {
					$d   = ta_default_settings();
					$out = array();
					$out['sales_email']      = implode( ', ', array_filter( array_map( 'sanitize_email', explode( ',', (string) ( $in['sales_email'] ?? '' ) ) ), 'is_email' ) );
					$out['teams_webhook']    = esc_url_raw( trim( (string) ( $in['teams_webhook'] ?? '' ) ), array( 'https' ) );
					$out['require_approval'] = empty( $in['require_approval'] ) ? 0 : 1;
					$out['guest_quotes']     = empty( $in['guest_quotes'] ) ? 0 : 1;
					$out['turnstile_site']   = sanitize_text_field( $in['turnstile_site'] ?? '' );
					$out['turnstile_secret'] = sanitize_text_field( $in['turnstile_secret'] ?? '' );
					$out['main_phone']       = sanitize_text_field( $in['main_phone'] ?? '' );
					$out['privacy_email']    = sanitize_email( $in['privacy_email'] ?? '' );
					$out['whole_site']       = empty( $in['whole_site'] ) ? 0 : 1;
					$out['ga4_id']           = preg_replace( '/[^A-Z0-9\-]/', '', strtoupper( (string) ( $in['ga4_id'] ?? '' ) ) );
					foreach ( array( 'verify_google', 'verify_bing', 'verify_pinterest', 'verify_facebook' ) as $vk ) {
						$v = (string) ( $in[ $vk ] ?? '' );
						if ( preg_match( '/content=["\']([^"\']+)["\']/', $v, $m ) ) {
							$v = $m[1];
						}
						$out[ $vk ] = preg_replace( '/[^A-Za-z0-9_\-=.:]/', '', $v );
					}
					$out['social']           = array();
					foreach ( ta_social_networks() as $k => $l ) {
						$u = esc_url_raw( trim( (string) ( $in['social'][ $k ] ?? '' ) ), array( 'https' ) );
						if ( $u ) {
							$out['social'][ $k ] = $u;
						}
					}
					$out['company_line']     = sanitize_text_field( $in['company_line'] ?? $d['company_line'] );
					return $out;
				},
			)
		);
	}
);

function ta_settings_page() {
	if ( ! ta_is_staff() ) {
		return;
	}
	$o   = wp_parse_args( (array) get_option( 'ta_settings', array() ), ta_default_settings() );
	$msg = isset( $_GET['ta_pages'] ) ? sanitize_text_field( wp_unslash( $_GET['ta_pages'] ) ) : '';
	?>
<div class="wrap">
	<h1>Twisted Aluminum – settings &amp; setup</h1>
	<?php if ( $msg ) : ?><div class="notice notice-success"><p><?php echo esc_html( $msg ); ?></p></div><?php endif; ?>
	<?php if ( ! is_plugin_active( 'two-factor/two-factor.php' ) && ! is_plugin_active( 'wordfence/wordfence.php' ) && ! is_plugin_active( 'wp-2fa/wp-2fa.php' ) ) : ?>
		<div class="notice notice-warning"><p><strong>Turn on two-step sign-in for staff.</strong> Install the free <em>Two Factor</em> plugin (Plugins › Add New › search “Two Factor”) and switch it on for every administrator and Twisted Aluminum staff account.</p></div>
	<?php endif; ?>
	<form method="post" action="options.php">
		<?php settings_fields( 'ta_settings' ); ?>
		<table class="form-table" role="presentation"><tbody>
			<tr><th scope="row"><label for="ta1">Sales email(s)</label></th><td><input id="ta1" class="regular-text" name="ta_settings[sales_email]" value="<?php echo esc_attr( $o['sales_email'] ); ?>"><p class="description">Quote requests and new accounts go here. Separate several with commas.</p></td></tr>
			<tr><th scope="row"><label for="ta2">Teams webhook URL</label></th><td><input id="ta2" class="large-text" name="ta_settings[teams_webhook]" value="<?php echo esc_attr( $o['teams_webhook'] ); ?>"><p class="description">In Teams: channel › … › Workflows › “Post to a channel when a webhook request is received”. Paste the URL it gives you.</p></td></tr>
			<tr><th scope="row">New accounts</th><td><label><input type="checkbox" name="ta_settings[require_approval]" value="1"<?php checked( $o['require_approval'], 1 ); ?>> Staff approve every new account before it can sign in</label></td></tr>
			<tr><th scope="row">Quotes without an account</th><td><label><input type="checkbox" name="ta_settings[guest_quotes]" value="1"<?php checked( $o['guest_quotes'], 1 ); ?>> Visitors can request a quote without signing in</label></td></tr>
			<tr><th scope="row"><label for="ta3">Cloudflare Turnstile</label></th><td><input id="ta3" class="regular-text" placeholder="Site key" name="ta_settings[turnstile_site]" value="<?php echo esc_attr( $o['turnstile_site'] ); ?>"> <input class="regular-text" placeholder="Secret key" type="password" name="ta_settings[turnstile_secret]" value="<?php echo esc_attr( $o['turnstile_secret'] ); ?>"><p class="description">Free bot check for sign-up and quote forms (dash.cloudflare.com › Turnstile). Leave empty to use only the built-in checks.</p></td></tr>
			<tr><th scope="row"><label for="ta4">Main phone number</label></th><td><input id="ta4" class="regular-text" name="ta_settings[main_phone]" value="<?php echo esc_attr( $o['main_phone'] ); ?>"><p class="description">Shown in the footer. Use the Woodstock main line, not a personal mobile.</p></td></tr>
			<tr><th scope="row"><label for="ta6">Privacy contact email</label></th><td><input id="ta6" class="regular-text" name="ta_settings[privacy_email]" value="<?php echo esc_attr( $o['privacy_email'] ); ?>"><p class="description">Shown in the privacy notice. Empty = the first sales email.</p></td></tr>
			<tr><th scope="row">Site look</th><td><label><input type="checkbox" name="ta_settings[whole_site]" value="1"<?php checked( $o['whole_site'], 1 ); ?>> Use the Twisted Aluminum header, footer and styles on every page, news post and project (recommended – the theme is then not shown)</label></td></tr>
			<tr><th scope="row"><label for="ta7">Google Analytics 4 ID</label></th><td><input id="ta7" class="regular-text" placeholder="G-XXXXXXXXXX" name="ta_settings[ga4_id]" value="<?php echo esc_attr( $o['ga4_id'] ); ?>"><p class="description">Loads only after a visitor presses “Accept analytics” in the cookie bar. Leave empty for no analytics and no cookie bar.</p></td></tr>
			<?php $soc = (array) $o['social']; foreach ( ta_social_networks() as $k => $l ) : ?>
			<tr><th scope="row"><label for="ta_s_<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $l ); ?> page</label></th><td><input id="ta_s_<?php echo esc_attr( $k ); ?>" class="regular-text" placeholder="https://" name="ta_settings[social][<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $soc[ $k ] ?? '' ); ?>"></td></tr>
			<?php endforeach; ?>
			<?php foreach ( array( 'verify_google' => 'Google Search Console code', 'verify_bing' => 'Bing Webmaster code', 'verify_pinterest' => 'Pinterest website claim code', 'verify_facebook' => 'Facebook domain verification code' ) as $vk => $vl ) : ?>
			<tr><th scope="row"><label for="ta_<?php echo esc_attr( $vk ); ?>"><?php echo esc_html( $vl ); ?></label></th><td><input id="ta_<?php echo esc_attr( $vk ); ?>" class="regular-text" name="ta_settings[<?php echo esc_attr( $vk ); ?>]" value="<?php echo esc_attr( $o[ $vk ] ?? '' ); ?>"><p class="description">Paste the code or the whole &lt;meta&gt; tag the service gives you.</p></td></tr>
			<?php endforeach; ?>
			<tr><th scope="row"><label for="ta5">Company line</label></th><td><input id="ta5" class="large-text" name="ta_settings[company_line]" value="<?php echo esc_attr( $o['company_line'] ); ?>"></td></tr>
		</tbody></table>
		<?php submit_button(); ?>
	</form>
	<hr>
	<h2>Site pages</h2>
	<p>Creates the Twisted Aluminum pages (home, what twisting can do, Wall Designer, projects, architects/engineers/contractors, request a quote, my account, privacy, terms), sets the home page and the privacy page. Pages that already exist are left alone unless you tick the box.</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="ta_create_pages"><?php wp_nonce_field( 'ta_create_pages' ); ?>
		<label><input type="checkbox" name="overwrite" value="1"> Replace the content of existing pages with the plugin's version (your edits to them will be lost)</label>
		<?php submit_button( 'Create site pages', 'secondary' ); ?>
	</form>
	<h2>Shortcodes</h2>
	<p><code>[alubend_fin_designer]</code> the Wall Designer · <code>[ta_quote_form]</code> quote request form · <code>[ta_account]</code> sign in / My account · <code>[ta_downloads]</code> BIM &amp; CAD downloads · <code>[ta_members]…[/ta_members]</code> content for approved accounts only.</p>
</div>
	<?php
}

add_action(
	'admin_post_ta_create_pages',
	function () {
		check_admin_referer( 'ta_create_pages' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Only an administrator can create pages.' );
		}
		$n = ta_create_pages( ! empty( $_POST['overwrite'] ) );
		$d = function_exists( 'ta_create_launch_drafts' ) ? ta_create_launch_drafts() : 0;
		wp_safe_redirect( admin_url( 'admin.php?page=ta-settings&ta_pages=' . rawurlencode( $n . ' pages created or updated. ' . ( $d ? $d . ' launch news stories added to Posts as drafts.' : '' ) ) ) );
		exit;
	}
);

/** Create the site pages from /pages/*.html as Custom HTML blocks. */
function ta_create_pages( $overwrite = false ) {
	$done = 0;
	foreach ( ta_pages() as $slug => $p ) {
		$file = $p['file'] ? TA_DIR . 'pages/' . $p['file'] : '';
		if ( $file && ! file_exists( $file ) ) {
			continue;
		}
		$content = $file ? "<!-- wp:html -->\n" . file_get_contents( $file ) . "\n<!-- /wp:html -->" : ''; // phpcs:ignore
		$slug_db = 'home' === $slug ? 'twisted-aluminum-home' : $slug;
		$exist   = get_page_by_path( $slug_db );
		$data    = array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $p['title'],
			'post_name'    => $slug_db,
			'post_content' => $content,
		);
		if ( $exist ) {
			if ( ! $overwrite ) {
				update_post_meta( $exist->ID, '_wp_page_template', TA_TEMPLATE );
				continue;
			}
			$data['ID'] = $exist->ID;
			$id         = wp_update_post( wp_slash( $data ) );
		} else {
			$id = wp_insert_post( wp_slash( $data ) );
		}
		if ( $id && ! is_wp_error( $id ) ) {
			update_post_meta( $id, '_wp_page_template', TA_TEMPLATE );
			update_post_meta( $id, '_ta_content_hash', ta_page_hash( $content ) );
			++$done;
			if ( 'home' === $slug ) {
				update_option( 'show_on_front', 'page' );
				update_option( 'page_on_front', $id );
			}
			if ( 'news' === $slug ) {
				update_option( 'page_for_posts', $id );
			}
			if ( 'privacy' === $slug ) {
				update_option( 'wp_page_for_privacy_policy', $id );
			}
		}
	}
	return $done;
}

// Every record is private by design; don't label each one "Private".
add_filter(
	'display_post_states',
	function ( $states, $post ) {
		if ( in_array( $post->post_type, array( 'ta_quote', 'ta_design' ), true ) ) {
			unset( $states['private'] );
		}
		return $states;
	},
	10,
	2
);

/**
 * After a plugin update, refresh the site pages that still hold an earlier plugin version
 * of their content. Pages someone has edited in WordPress are never touched.
 */
function ta_page_hash( $content ) {
	return md5( preg_replace( '/\s+/', '', (string) $content ) );
}
add_action(
	'admin_init',
	function () {
		if ( get_option( 'ta_pages_version' ) === TA_VERSION || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// Content of these pages as published by earlier versions (whitespace-insensitive md5).
		$known = array(
			'twisted-aluminum-home'            => array( 'ac8027d6b8d98b6628216c6b0bcf4341' ),
			'projects'                         => array( '8109f15be116b809382a9dfa722951ce' ),
			'architects-engineers-contractors' => array( '6fe4e63b2920c5edc547cb3021f7369f' ),
		);
		$updated = array();
		foreach ( ta_pages() as $slug => $p ) {
			if ( empty( $p['file'] ) || ! file_exists( TA_DIR . 'pages/' . $p['file'] ) ) {
				continue;
			}
			$slug_db = 'home' === $slug ? 'twisted-aluminum-home' : $slug;
			$page    = get_page_by_path( $slug_db );
			if ( ! $page ) {
				continue;
			}
			$now   = ta_page_hash( $page->post_content );
			$ok    = in_array( $now, $known[ $slug_db ] ?? array(), true ) || get_post_meta( $page->ID, '_ta_content_hash', true ) === $now;
			$new   = "<!-- wp:html -->\n" . file_get_contents( TA_DIR . 'pages/' . $p['file'] ) . "\n<!-- /wp:html -->"; // phpcs:ignore
			if ( ! $ok || ta_page_hash( $new ) === $now ) {
				if ( ta_page_hash( $new ) === $now ) {
					update_post_meta( $page->ID, '_ta_content_hash', $now );
				}
				continue;
			}
			$r = wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_content' => $new ) ), true );
			if ( ! is_wp_error( $r ) ) {
				update_post_meta( $page->ID, '_ta_content_hash', ta_page_hash( $new ) );
				$updated[] = $p['title'];
			}
		}
		update_option( 'ta_pages_version', TA_VERSION );
		if ( $updated ) {
			set_transient( 'ta_pages_refreshed', $updated, 300 );
		}
	}
);
add_action(
	'admin_notices',
	function () {
		$u = get_transient( 'ta_pages_refreshed' );
		if ( $u ) {
			delete_transient( 'ta_pages_refreshed' );
			echo '<div class="notice notice-success is-dismissible"><p>Twisted Aluminum updated these pages to the new version: ' . esc_html( implode( ', ', $u ) ) . '.</p></div>';
		}
	}
);
