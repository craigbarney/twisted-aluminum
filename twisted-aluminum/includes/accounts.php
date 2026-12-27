<?php
/**
 * Customer accounts: sign up (with staff approval), sign in by password or e-mailed link,
 * My account (designs, quotes, details) and delete-my-account.
 * Shortcode: [ta_account]
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Approval gate at sign-in ---------- */

add_filter(
	'authenticate',
	function ( $user ) {
		if ( $user instanceof WP_User ) {
			$s = ta_user_status( $user->ID );
			if ( 'pending' === $s ) {
				return new WP_Error( 'ta_pending', 'Your account is pending approval. We will email you when it is ready.' );
			}
			if ( 'rejected' === $s ) {
				return new WP_Error( 'ta_rejected', 'Your account has not been approved. Please contact us if you think this is a mistake.' );
			}
		}
		return $user;
	},
	99
);

// Customers sign in and land on My account, never in wp-admin.
add_filter(
	'login_redirect',
	function ( $redirect, $requested, $user ) {
		if ( $user instanceof WP_User && in_array( 'ta_customer', (array) $user->roles, true ) ) {
			return ( $requested && false === strpos( $requested, 'wp-admin' ) ) ? $requested : ta_url( 'account' );
		}
		return $redirect;
	},
	10,
	3
);

add_action(
	'admin_init',
	function () {
		if ( wp_doing_ajax() || ! is_user_logged_in() ) {
			return;
		}
		$u = wp_get_current_user();
		if ( in_array( 'ta_customer', (array) $u->roles, true ) && ! ta_is_staff() && ! current_user_can( 'edit_posts' ) ) {
			$script = isset( $_SERVER['SCRIPT_NAME'] ) ? basename( sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) ) : '';
			if ( 'admin-post.php' !== $script ) {
				wp_safe_redirect( ta_url( 'account' ) );
				exit;
			}
		}
	}
);

/* ---------- Flash messages (one-shot, per visitor) ---------- */

function ta_flash( $type, $msg ) {
	$key = 'ta_flash_' . wp_generate_password( 12, false );
	set_transient( $key, array( $type, $msg ), 300 );
	return substr( $key, 9 );
}

function ta_flash_html() {
	if ( empty( $_GET['ta_msg'] ) ) {
		return '';
	}
	$key = 'ta_flash_' . preg_replace( '/[^A-Za-z0-9]/', '', sanitize_text_field( wp_unslash( $_GET['ta_msg'] ) ) );
	$f   = get_transient( $key );
	if ( ! $f ) {
		return '';
	}
	delete_transient( $key );
	return '<div class="ta-msg ta-msg-' . esc_attr( $f[0] ) . '" role="status">' . esc_html( $f[1] ) . '</div>';
}

function ta_redirect_with( $url, $type, $msg, $anchor = '' ) {
	wp_safe_redirect( add_query_arg( 'ta_msg', ta_flash( $type, $msg ), remove_query_arg( 'ta_msg', $url ) ) . $anchor );
	exit;
}

/* ---------- Form handlers ---------- */

add_action( 'admin_post_nopriv_ta_register', 'ta_handle_register' );
add_action( 'admin_post_ta_register', 'ta_handle_register' );
function ta_handle_register() {
	$back = ta_url( 'account', array( 'signup' => 1 ) );
	if ( ! isset( $_POST['_ta'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_ta'] ) ), 'ta_register' ) ) {
		ta_redirect_with( $back, 'err', 'Your session expired. Please try again.', '#ta-register' );
	}
	foreach ( array( ta_form_guard_check(), ta_rate_limit( 'register', 5, HOUR_IN_SECONDS ) ) as $chk ) {
		if ( is_wp_error( $chk ) ) {
			ta_redirect_with( $back, 'err', $chk->get_error_message(), '#ta-register' );
		}
	}
	$name    = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$company = sanitize_text_field( wp_unslash( $_POST['company'] ?? '' ) );
	$email   = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$role    = sanitize_key( $_POST['role'] ?? '' );
	$country = sanitize_text_field( wp_unslash( $_POST['country'] ?? '' ) );
	$pass    = (string) wp_unslash( $_POST['password'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$consent = ! empty( $_POST['consent'] );

	if ( '' === $name || '' === $company || ! is_email( $email ) || ! isset( ta_roles()[ $role ] ) ) {
		ta_redirect_with( $back, 'err', 'Please fill in your name, company, a valid email and your role.', '#ta-register' );
	}
	if ( strlen( $pass ) < 10 ) {
		ta_redirect_with( $back, 'err', 'Please choose a password of at least 10 characters.', '#ta-register' );
	}
	if ( ! $consent ) {
		ta_redirect_with( $back, 'err', 'Please tick the box to agree to the privacy notice.', '#ta-register' );
	}
	if ( email_exists( $email ) ) {
		// Don't reveal who has an account.
		ta_redirect_with( ta_url( 'account' ), 'ok', 'Thank you. If this email is new to us, your account is now waiting for approval; otherwise just sign in.' );
	}
	$login = sanitize_user( strtolower( strtok( $email, '@' ) ), true );
	$login = $login ? $login : 'customer';
	$base  = $login;
	$i     = 1;
	while ( username_exists( $login ) ) {
		$login = $base . ( ++$i );
	}
	$parts   = preg_split( '/\s+/', $name, 2 );
	$approve = ! ta_opt( 'require_approval' );
	$uid     = wp_insert_user(
		array(
			'user_login'   => $login,
			'user_email'   => $email,
			'user_pass'    => $pass,
			'display_name' => $name,
			'nickname'     => $name,
			'first_name'   => $parts[0],
			'last_name'    => $parts[1] ?? '',
			'role'         => 'ta_customer',
		)
	);
	if ( is_wp_error( $uid ) ) {
		ta_redirect_with( $back, 'err', 'Your account could not be created: ' . $uid->get_error_message(), '#ta-register' );
	}
	update_user_meta( $uid, 'ta_company', $company );
	update_user_meta( $uid, 'ta_role', $role );
	update_user_meta( $uid, 'ta_country', $country );
	update_user_meta( $uid, 'ta_status', $approve ? 'approved' : 'pending' );
	update_user_meta( $uid, 'ta_consent', gmdate( 'c' ) . ' privacy-v1' );
	if ( ! empty( $_POST['newsletter'] ) && function_exists( 'ta_sub_add' ) ) {
		ta_sub_add( $email, $name, $role, 'account' );
	}

	$admin_link = admin_url( 'users.php?ta_status=pending' );
	ta_mail(
		ta_sales_emails(),
		'New Twisted Aluminum account: ' . $name . ' (' . $company . ')',
		'<p><strong>' . esc_html( $name ) . '</strong>, ' . esc_html( ta_roles()[ $role ] ) . ' at <strong>' . esc_html( $company ) . '</strong> (' . esc_html( $country ) . ')<br>' . esc_html( $email ) . '</p>'
		. ( $approve ? '<p>The account is active.</p>' : '<p><a href="' . esc_url( $admin_link ) . '">Approve or reject the account</a></p>' )
	);

	if ( $approve ) {
		wp_set_current_user( $uid );
		wp_set_auth_cookie( $uid, true );
		do_action( 'ta_user_approved', $uid );
		ta_redirect_with( ta_url( 'account' ), 'ok', 'Welcome! Your account is ready.' );
	}
	ta_mail(
		$email,
		'Your Twisted Aluminum account',
		'<p>Hello ' . esc_html( $parts[0] ) . ',</p><p>Thank you for signing up. Our team checks every new account, usually within one working day, and we will email you as soon as yours is ready.</p><p>Meanwhile you can use the <a href="' . esc_url( ta_url( 'designer' ) ) . '">Wall Designer</a> without signing in.</p>'
	);
	ta_redirect_with( ta_url( 'account' ), 'ok', 'Thank you. Your account is waiting for approval – we will email you when it is ready.' );
}

/* E-mailed sign-in link. */
add_action( 'admin_post_nopriv_ta_magic', 'ta_handle_magic_request' );
add_action( 'admin_post_ta_magic', 'ta_handle_magic_request' );
function ta_handle_magic_request() {
	$back = ta_url( 'account' );
	if ( ! isset( $_POST['_ta'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_ta'] ) ), 'ta_magic' ) ) {
		ta_redirect_with( $back, 'err', 'Your session expired. Please try again.' );
	}
	$rl = ta_rate_limit( 'magic', 5, HOUR_IN_SECONDS );
	if ( is_wp_error( $rl ) ) {
		ta_redirect_with( $back, 'err', $rl->get_error_message() );
	}
	$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$u     = is_email( $email ) ? get_user_by( 'email', $email ) : false;
	if ( $u && ta_is_approved( $u->ID ) && ! user_can( $u, 'manage_options' ) ) {
		$token = wp_generate_password( 40, false );
		update_user_meta( $u->ID, 'ta_magic', wp_hash_password( $token ) );
		update_user_meta( $u->ID, 'ta_magic_exp', time() + 15 * MINUTE_IN_SECONDS );
		$link = add_query_arg(
			array(
				'ta_login' => rawurlencode( $token ),
				'u'        => $u->ID,
			),
			ta_url( 'account' )
		);
		ta_mail( $u->user_email, 'Your Twisted Aluminum sign-in link', '<p>Use this link within 15 minutes to sign in. It works once.</p><p><a href="' . esc_url( $link ) . '">Sign in to Twisted Aluminum</a></p><p>If you did not ask for it, ignore this email.</p>' );
	}
	ta_redirect_with( $back, 'ok', 'If that email has an active account, a sign-in link is on its way. It works for 15 minutes.' );
}

add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['ta_login'] ) || empty( $_GET['u'] ) ) {
			return;
		}
		$uid   = (int) $_GET['u'];
		$token = sanitize_text_field( wp_unslash( $_GET['ta_login'] ) );
		$hash  = get_user_meta( $uid, 'ta_magic', true );
		$exp   = (int) get_user_meta( $uid, 'ta_magic_exp', true );
		delete_user_meta( $uid, 'ta_magic' );
		delete_user_meta( $uid, 'ta_magic_exp' );
		$u = get_userdata( $uid );
		if ( $u && $hash && $exp > time() && wp_check_password( $token, $hash ) && ta_is_approved( $uid ) && ! user_can( $u, 'manage_options' ) ) {
			wp_set_current_user( $uid );
			wp_set_auth_cookie( $uid, false );
			ta_redirect_with( ta_url( 'account' ), 'ok', 'You are signed in.' );
		}
		ta_redirect_with( ta_url( 'account' ), 'err', 'That sign-in link has expired or was already used. Ask for a new one.' );
	}
);

/* Update details. */
add_action(
	'admin_post_ta_details',
	function () {
		$back = ta_url( 'account' );
		check_admin_referer( 'ta_details', '_ta' );
		$uid  = get_current_user_id();
		$name = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
		if ( $name ) {
			wp_update_user(
				array(
					'ID'           => $uid,
					'display_name' => $name,
				)
			);
		}
		update_user_meta( $uid, 'ta_company', sanitize_text_field( wp_unslash( $_POST['company'] ?? '' ) ) );
		$role = sanitize_key( $_POST['role'] ?? '' );
		if ( isset( ta_roles()[ $role ] ) ) {
			update_user_meta( $uid, 'ta_role', $role );
		}
		update_user_meta( $uid, 'ta_country', sanitize_text_field( wp_unslash( $_POST['country'] ?? '' ) ) );
		$pass = (string) wp_unslash( $_POST['password'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( '' !== $pass ) {
			if ( strlen( $pass ) < 10 ) {
				ta_redirect_with( $back, 'err', 'New passwords need at least 10 characters.', '#ta-details' );
			}
			wp_set_password( $pass, $uid );
			wp_set_auth_cookie( $uid, true );
		}
		ta_redirect_with( $back, 'ok', 'Your details are saved.', '#ta-details' );
	}
);

/* Delete my account: designs deleted, personal details removed from quote requests. */
add_action(
	'admin_post_ta_delete_account',
	function () {
		check_admin_referer( 'ta_delete_account', '_ta' );
		$uid = get_current_user_id();
		$u   = wp_get_current_user();
		if ( ! in_array( 'ta_customer', (array) $u->roles, true ) || ta_is_staff() ) {
			ta_redirect_with( ta_url( 'account' ), 'err', 'Staff accounts are removed by an administrator.' );
		}
		if ( empty( $_POST['confirm'] ) ) {
			ta_redirect_with( ta_url( 'account' ), 'err', 'Tick the box to confirm you want to delete your account.', '#ta-data' );
		}
		ta_erase_user_data( $uid );
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_logout();
		wp_delete_user( $uid );
		ta_redirect_with( ta_url( 'account' ), 'ok', 'Your account and saved designs have been deleted.' );
	}
);

function ta_erase_user_data( $uid ) {
	$u = get_userdata( $uid );
	if ( $u && function_exists( 'ta_sub_find' ) ) {
		$sub = ta_sub_find( $u->user_email );
		if ( $sub ) {
			wp_delete_post( $sub->ID, true );
		}
	}
	foreach ( get_posts( array( 'post_type' => 'ta_design', 'post_status' => 'any', 'author' => $uid, 'posts_per_page' => -1, 'fields' => 'ids' ) ) as $id ) {
		wp_delete_post( $id, true );
	}
	foreach ( get_posts( array( 'post_type' => 'ta_quote', 'post_status' => 'any', 'meta_key' => '_ta_user', 'meta_value' => (int) $uid, 'posts_per_page' => -1, 'fields' => 'ids' ) ) as $id ) {
		foreach ( array( '_ta_name', '_ta_email', '_ta_phone' ) as $k ) {
			update_post_meta( $id, $k, '[deleted at customer request]' );
		}
		update_post_meta( $id, '_ta_user', 0 );
	}
}

/* ---------- [ta_account] ---------- */

add_shortcode( 'ta_account', 'ta_account_shortcode' );
function ta_account_shortcode() {
	wp_enqueue_style( 'ta-site' );
	$out = ta_flash_html();
	if ( ! is_user_logged_in() ) {
		return $out . ta_signin_and_register_html();
	}
	$uid = get_current_user_id();
	if ( ! ta_is_approved( $uid ) ) {
		return $out . '<div class="ta-card"><h2>Your account is waiting for approval</h2><p>We will email you as soon as it is ready. <a href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">Sign out</a></p></div>';
	}
	wp_enqueue_script( 'ta-account', TA_URL . 'assets/js/account.js', array(), TA_VERSION, true );
	wp_localize_script(
		'ta-account',
		'TA',
		array(
			'rest'      => esc_url_raw( rest_url( 'ta/v1/' ) ),
			'nonce'     => wp_create_nonce( 'wp_rest' ),
			'designer'  => ta_url( 'designer' ),
		)
	);
	$u       = wp_get_current_user();
	$roles   = ta_roles();
	$role    = get_user_meta( $uid, 'ta_role', true );
	$company = get_user_meta( $uid, 'ta_company', true );
	ob_start();
	echo $out; // phpcs:ignore WordPress.Security.EscapeOutput
	?>
<div class="ta-account">
	<div class="ta-account-head">
		<div><p class="ta-muted">Signed in as <?php echo esc_html( $u->display_name ); ?><?php echo $role && isset( $roles[ $role ] ) ? ' · ' . esc_html( $roles[ $role ] ) : ''; ?><?php echo $company ? ' · ' . esc_html( $company ) : ''; ?> · <a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Sign out</a></p>
		<h1>My designs</h1></div>
		<a class="ta-btn" href="<?php echo esc_url( ta_url( 'designer' ) ); ?>">+ New design</a>
	</div>
	<div id="ta-designs" class="ta-table-wrap"><p class="ta-muted">Loading your designs…</p></div>

	<?php echo ta_my_quotes_html( $uid ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<div class="ta-grid-3">
		<form id="ta-details" class="ta-card ta-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<h2>Account details</h2>
			<input type="hidden" name="action" value="ta_details"><?php wp_nonce_field( 'ta_details', '_ta' ); ?>
			<label>Name <input name="name" value="<?php echo esc_attr( $u->display_name ); ?>" autocomplete="name"></label>
			<label>Company <input name="company" value="<?php echo esc_attr( $company ); ?>" autocomplete="organization"></label>
			<label>Your role <select name="role"><?php foreach ( $roles as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>"<?php selected( $role, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></label>
			<label>Country <input name="country" value="<?php echo esc_attr( get_user_meta( $uid, 'ta_country', true ) ); ?>" autocomplete="country-name"></label>
			<label>New password <span class="ta-muted">(leave empty to keep)</span> <input type="password" name="password" autocomplete="new-password" minlength="10"></label>
			<button class="ta-btn ta-btn-dark" type="submit">Save details</button>
		</form>
		<div class="ta-card">
			<h2>Downloads</h2>
			<p>Bracket data sheets and drawings, and design summaries.</p>
			<p><a href="<?php echo esc_url( ta_url( 'architects-engineers-contractors' ) ); ?>#downloads">Go to downloads →</a></p>
		</div>
		<form id="ta-data" class="ta-card ta-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<h2>Your data</h2>
			<p>Your account and designs are held by Alubend USA LLC in the United States. See the <a href="<?php echo esc_url( ta_url( 'privacy' ) ); ?>">privacy notice</a>.</p>
			<input type="hidden" name="action" value="ta_delete_account"><?php wp_nonce_field( 'ta_delete_account', '_ta' ); ?>
			<label class="ta-check"><input type="checkbox" name="confirm" value="1"> <span>Delete my account and all my saved designs. This cannot be undone.</span></label>
			<button class="ta-btn ta-btn-danger" type="submit">Delete my account</button>
		</form>
	</div>
</div>
	<?php
	return ob_get_clean();
}

function ta_my_quotes_html( $uid ) {
	$q = get_posts(
		array(
			'post_type'      => 'ta_quote',
			'post_status'    => 'any',
			'meta_key'       => '_ta_user',
			'meta_value'     => (int) $uid,
			'posts_per_page' => 50,
		)
	);
	if ( ! $q ) {
		return '';
	}
	$st  = ta_quote_statuses();
	$out = '<h2 class="ta-h2">My quote requests</h2><div class="ta-table-wrap"><table class="ta-table"><thead><tr><th scope="col" style="width:46%">Request</th><th scope="col" style="width:24%">Sent</th><th scope="col" style="width:30%">Status</th></tr></thead><tbody>';
	foreach ( $q as $p ) {
		$s    = get_post_meta( $p->ID, '_ta_status', true );
		$out .= '<tr><td><strong>' . esc_html( get_post_field( 'post_title', $p ) ) . '</strong></td><td>' . esc_html( get_the_date( '', $p ) ) . '</td><td><span class="ta-chip ta-chip-' . esc_attr( $s ? $s : 'received' ) . '">' . esc_html( $st[ $s ] ?? 'Received' ) . '</span></td></tr>';
	}
	return $out . '</tbody></table></div>';
}

function ta_signin_and_register_html() {
	$roles  = ta_roles();
	$action = esc_url( admin_url( 'admin-post.php' ) );
	$login  = wp_login_form(
		array(
			'echo'           => false,
			'redirect'       => ta_url( 'account' ),
			'label_username' => 'Email',
			'label_log_in'   => 'Sign in',
			'remember'       => true,
			'form_id'        => 'ta-login',
		)
	);
	ob_start();
	?>
<div class="ta-account">
	<h1>Your Twisted Aluminum account</h1>
	<p class="ta-lead">Save designs, share them with your team, request quotes and download bracket drawings and data sheets.</p>
	<div class="ta-two">
		<div class="ta-card ta-form ta-signin">
			<h2>Sign in</h2>
			<?php echo $login; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<div class="ta-or"><span>or</span></div>
			<form method="post" action="<?php echo $action; // phpcs:ignore ?>">
				<input type="hidden" name="action" value="ta_magic"><?php wp_nonce_field( 'ta_magic', '_ta' ); ?>
				<label>Email me a sign-in link <input type="email" name="email" required autocomplete="email" placeholder="you@company.com"></label>
				<button class="ta-btn ta-btn-outline" type="submit">Send sign-in link</button>
			</form>
			<p><a href="<?php echo esc_url( wp_lostpassword_url( ta_url( 'account' ) ) ); ?>">Forgotten your password?</a></p>
		</div>
		<form id="ta-register" class="ta-card ta-form" method="post" action="<?php echo $action; // phpcs:ignore ?>">
			<h2>Create an account</h2>
			<?php if ( ta_opt( 'require_approval' ) ) : ?><p class="ta-muted">New accounts are checked by our team, usually within one working day. We'll email you when yours is ready.</p><?php endif; ?>
			<input type="hidden" name="action" value="ta_register"><?php wp_nonce_field( 'ta_register', '_ta' ); ?>
			<div class="ta-fields">
				<label>Name <input name="name" required autocomplete="name"></label>
				<label>Company <input name="company" required autocomplete="organization"></label>
				<label>Work email <input type="email" name="email" required autocomplete="email"></label>
				<label>Your role <select name="role" required><?php foreach ( $roles as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></label>
				<label>Password <span class="ta-muted">(10+ characters)</span> <input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
				<label>Country <input name="country" autocomplete="country-name"></label>
			</div>
			<label class="ta-check"><input type="checkbox" name="newsletter" value="1"> <span>Also send me the monthly newsletter (optional – we'll email you once to confirm).</span></label>
			<label class="ta-check"><input type="checkbox" name="consent" value="1" required> <span>I agree to the <a href="<?php echo esc_url( ta_url( 'privacy' ) ); ?>" target="_blank">privacy notice</a>. My details are held by Alubend USA LLC in the United States.</span></label>
			<?php echo ta_form_guard_fields(); // phpcs:ignore ?>
			<button class="ta-btn" type="submit">Create account</button>
		</form>
	</div>
</div>
	<?php
	return ob_get_clean();
}

/* ---------- [ta_members] … [/ta_members] : content for signed-in, approved accounts ---------- */

add_shortcode(
	'ta_members',
	function ( $atts, $content = '' ) {
		if ( ta_is_approved() ) {
			return do_shortcode( $content );
		}
		$msg = is_user_logged_in() ? 'Downloads open as soon as your account is approved.' : 'Free downloads for signed-in customers.';
		return '<div class="ta-card ta-locked"><p>' . esc_html( $msg ) . '</p>' . ( is_user_logged_in() ? '' : '<p><a class="ta-btn" href="' . esc_url( ta_url( 'account' ) ) . '">Sign in or create an account</a></p>' ) . '</div>';
	}
);

/* Privacy tools: WordPress's own export/erase requests include our data. */
add_filter(
	'wp_privacy_personal_data_erasers',
	function ( $erasers ) {
		$erasers['twisted-aluminum'] = array(
			'eraser_friendly_name' => 'Twisted Aluminum designs and quotes',
			'callback'             => function ( $email ) {
				$u = get_user_by( 'email', $email );
				if ( $u ) {
					ta_erase_user_data( $u->ID );
				}
				return array(
					'items_removed'  => (bool) $u,
					'items_retained' => false,
					'messages'       => array(),
					'done'           => true,
				);
			},
		);
		return $erasers;
	}
);
