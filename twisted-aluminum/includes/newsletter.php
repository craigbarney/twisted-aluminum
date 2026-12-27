<?php
/**
 * Monthly newsletter sign-up with e-mailed confirmation (double opt-in), one-click unsubscribe
 * and a CSV export for Mailchimp or Microsoft 365. Shortcode: [ta_newsletter]
 * Account sign-up also offers a "send me the newsletter" box.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'init',
	function () {
		register_post_type(
			'ta_subscriber',
			array(
				'labels'       => array( 'name' => 'Newsletter subscribers', 'singular_name' => 'Subscriber', 'not_found' => 'No subscribers yet.' ),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => false,
				'show_in_rest' => false,
				'rewrite'      => false,
				'supports'     => array( 'title' ),
				'capabilities' => array(
					'edit_post'          => 'ta_manage',
					'read_post'          => 'ta_manage',
					'delete_post'        => 'ta_manage',
					'edit_posts'         => 'ta_manage',
					'edit_others_posts'  => 'ta_manage',
					'publish_posts'      => 'ta_manage',
					'read_private_posts' => 'ta_manage',
					'delete_posts'       => 'ta_manage',
					'create_posts'       => 'do_not_allow',
				),
				'map_meta_cap' => false,
			)
		);
	}
);

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'edit.php?post_type=ta_quote', 'Newsletter', 'Newsletter', 'ta_manage', 'edit.php?post_type=ta_subscriber' );
	},
	21
);

function ta_sub_find( $email ) {
	$q = get_posts(
		array(
			'post_type'      => 'ta_subscriber',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'title'          => strtolower( $email ),
		)
	);
	return $q ? $q[0] : null;
}

/** Add (or re-confirm) a subscriber and send the confirmation e-mail. */
function ta_sub_add( $email, $name = '', $role = '', $source = 'form' ) {
	$email = strtolower( sanitize_email( $email ) );
	if ( ! is_email( $email ) ) {
		return new WP_Error( 'ta_email', 'Please enter a valid email address.' );
	}
	$p = ta_sub_find( $email );
	if ( $p && 'confirmed' === get_post_meta( $p->ID, '_ta_sub_status', true ) ) {
		return true;
	}
	$id = $p ? $p->ID : wp_insert_post(
		array(
			'post_type'   => 'ta_subscriber',
			'post_status' => 'private',
			'post_title'  => $email,
		)
	);
	if ( is_wp_error( $id ) || ! $id ) {
		return new WP_Error( 'ta_save', 'Sorry, that did not work. Please try again.' );
	}
	$token = wp_generate_password( 32, false );
	update_post_meta( $id, '_ta_sub_name', sanitize_text_field( $name ) );
	update_post_meta( $id, '_ta_sub_role', sanitize_key( $role ) );
	update_post_meta( $id, '_ta_sub_source', sanitize_key( $source ) );
	update_post_meta( $id, '_ta_sub_status', 'pending' );
	update_post_meta( $id, '_ta_sub_token', wp_hash( $token ) );
	update_post_meta( $id, '_ta_sub_asked', time() );
	$link = add_query_arg( array( 'ta_sub' => 'confirm', 'id' => $id, 't' => $token ), home_url( '/' ) );
	ta_mail( $email, 'Please confirm your Twisted Aluminum newsletter', '<p>Please confirm you would like our monthly email: a new pattern, a project and a design tip. One click to stop at any time.</p><p><a href="' . esc_url( $link ) . '">Yes, send me the newsletter</a></p><p>If you did not ask for this, ignore this email and nothing will be sent.</p>' );
	return true;
}

/** Unsubscribe link for the footer of each newsletter (used by the export). */
function ta_sub_unsub_link( $id ) {
	return add_query_arg( array( 'ta_sub' => 'stop', 'id' => (int) $id, 't' => substr( wp_hash( 'unsub' . (int) $id ), 0, 20 ) ), home_url( '/' ) );
}

add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['ta_sub'] ) || empty( $_GET['id'] ) ) {
			return;
		}
		$id  = (int) $_GET['id'];
		$t   = sanitize_text_field( wp_unslash( $_GET['t'] ?? '' ) );
		$act = sanitize_key( $_GET['ta_sub'] );
		if ( 'ta_subscriber' !== get_post_type( $id ) ) {
			ta_redirect_with( home_url( '/' ), 'err', 'That link is not valid.' );
		}
		if ( 'confirm' === $act && hash_equals( (string) get_post_meta( $id, '_ta_sub_token', true ), wp_hash( $t ) ) ) {
			update_post_meta( $id, '_ta_sub_status', 'confirmed' );
			update_post_meta( $id, '_ta_sub_confirmed', gmdate( 'c' ) );
			delete_post_meta( $id, '_ta_sub_token' );
			ta_redirect_with( ta_url( 'news' ), 'ok', 'Thank you – you are signed up for the Twisted Aluminum newsletter.' );
		}
		if ( 'stop' === $act && hash_equals( substr( wp_hash( 'unsub' . $id ), 0, 20 ), $t ) ) {
			wp_delete_post( $id, true );
			ta_redirect_with( home_url( '/' ), 'ok', 'You are unsubscribed. We will not email you again.' );
		}
		ta_redirect_with( home_url( '/' ), 'err', 'That link has expired or was already used.' );
	}
);

add_action( 'admin_post_nopriv_ta_newsletter', 'ta_handle_newsletter' );
add_action( 'admin_post_ta_newsletter', 'ta_handle_newsletter' );
function ta_handle_newsletter() {
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	$back = remove_query_arg( 'ta_msg', $back );
	if ( ! isset( $_POST['_ta'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_ta'] ) ), 'ta_newsletter' ) ) {
		ta_redirect_with( $back, 'err', 'Your session expired. Please try again.', '#ta-newsletter' );
	}
	foreach ( array( ta_form_guard_check(), ta_rate_limit( 'news', 6, HOUR_IN_SECONDS ) ) as $chk ) {
		if ( is_wp_error( $chk ) ) {
			ta_redirect_with( $back, 'err', $chk->get_error_message(), '#ta-newsletter' );
		}
	}
	if ( empty( $_POST['consent'] ) ) {
		ta_redirect_with( $back, 'err', 'Please tick the box to agree.', '#ta-newsletter' );
	}
	$r = ta_sub_add( wp_unslash( $_POST['email'] ?? '' ), wp_unslash( $_POST['name'] ?? '' ), wp_unslash( $_POST['role'] ?? '' ) ); // phpcs:ignore
	if ( is_wp_error( $r ) ) {
		ta_redirect_with( $back, 'err', $r->get_error_message(), '#ta-newsletter' );
	}
	ta_redirect_with( $back, 'ok', 'Nearly done – please click the link in the email we just sent you.', '#ta-newsletter' );
}

add_shortcode(
	'ta_newsletter',
	function () {
		wp_enqueue_style( 'ta-site' );
		$msg = ( isset( $_GET['ta_msg'] ) ) ? ta_flash_html() : '';
		ob_start();
		?>
<section class="ta-news-signup" id="ta-newsletter">
	<div class="ta-news-in">
		<div><h2>The Twisted Aluminum newsletter</h2><p>Once a month: a new pattern, a finished project and a design tip. No spam, one click to stop.</p></div>
		<form class="ta-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php echo $msg; // phpcs:ignore ?>
			<input type="hidden" name="action" value="ta_newsletter"><?php wp_nonce_field( 'ta_newsletter', '_ta' ); ?>
			<div class="ta-fields">
				<label>Email <input type="email" name="email" required autocomplete="email"></label>
				<label>Name <span class="ta-muted">(optional)</span> <input name="name" autocomplete="name"></label>
			</div>
			<label class="ta-check"><input type="checkbox" name="consent" value="1" required> <span>Send me the monthly newsletter. I can unsubscribe at any time (see the <a href="<?php echo esc_url( ta_url( 'privacy' ) ); ?>">privacy notice</a>).</span></label>
			<?php echo ta_form_guard_fields(); // phpcs:ignore ?>
			<button class="ta-btn" type="submit">Sign up</button>
		</form>
	</div>
</section>
		<?php
		return ob_get_clean();
	}
);

/* ---------- Admin list + CSV export ---------- */

add_filter(
	'manage_ta_subscriber_posts_columns',
	function () {
		return array(
			'cb'        => '<input type="checkbox">',
			'title'     => 'Email',
			'ta_name'   => 'Name',
			'ta_status' => 'Status',
			'ta_source' => 'Signed up from',
			'date'      => 'Date',
		);
	}
);
add_action(
	'manage_ta_subscriber_posts_custom_column',
	function ( $col, $id ) {
		$map = array( 'ta_name' => '_ta_sub_name', 'ta_status' => '_ta_sub_status', 'ta_source' => '_ta_sub_source' );
		if ( isset( $map[ $col ] ) ) {
			echo esc_html( ucfirst( (string) get_post_meta( $id, $map[ $col ], true ) ) );
		}
	},
	10,
	2
);
add_action(
	'manage_posts_extra_tablenav',
	function ( $which ) {
		global $typenow;
		if ( 'ta_subscriber' === $typenow && 'top' === $which ) {
			echo '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ta_sub_export' ), 'ta_sub_export' ) ) . '">Export confirmed subscribers (CSV)</a>';
		}
	}
);
add_action(
	'admin_post_ta_sub_export',
	function () {
		check_admin_referer( 'ta_sub_export' );
		if ( ! ta_is_staff() ) {
			wp_die( 'Not allowed.' );
		}
		$rows = get_posts(
			array(
				'post_type'      => 'ta_subscriber',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'meta_key'       => '_ta_sub_status',
				'meta_value'     => 'confirmed',
			)
		);
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="twisted-aluminum-newsletter-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'Email', 'Name', 'Role', 'Confirmed', 'Unsubscribe link' ) );
		foreach ( $rows as $p ) {
			$name = (string) get_post_meta( $p->ID, '_ta_sub_name', true );
			// Stop spreadsheet formulas sneaking in through a name.
			if ( preg_match( '/^[=+\-@]/', $name ) ) {
				$name = "'" . $name;
			}
			fputcsv( $out, array( $p->post_title, $name, get_post_meta( $p->ID, '_ta_sub_role', true ), get_post_meta( $p->ID, '_ta_sub_confirmed', true ), ta_sub_unsub_link( $p->ID ) ) );
		}
		fclose( $out ); // phpcs:ignore
		exit;
	}
);

// Unconfirmed sign-ups are removed after 30 days.
add_action(
	'ta_daily',
	function () {
		foreach ( get_posts( array( 'post_type' => 'ta_subscriber', 'post_status' => 'any', 'posts_per_page' => 200, 'meta_key' => '_ta_sub_status', 'meta_value' => 'pending', 'date_query' => array( array( 'before' => '30 days ago' ) ), 'fields' => 'ids' ) ) as $id ) {
			wp_delete_post( $id, true );
		}
	}
);
