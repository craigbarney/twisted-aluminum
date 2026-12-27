<?php
/**
 * Quote requests. Shortcode: [ta_quote_form]
 * A request stores the contact details and a copy of the design, e-mails sales (with the
 * .alubend file attached for the internal quote tool) and posts a card to Teams.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'ta_quote_form', 'ta_quote_form_shortcode' );
function ta_quote_form_shortcode() {
	wp_enqueue_style( 'ta-site' );
	wp_enqueue_script( 'ta-quote', TA_URL . 'assets/js/quote.js', array(), TA_VERSION, true );
	$out = ta_flash_html();

	if ( ! empty( $_GET['sent'] ) ) {
		return $out . '<div class="ta-card ta-sent"><h2>Thank you – your request is with us</h2><p>Our engineers review every design. Our target is to reply the same working day.</p>'
			. ( ta_is_approved() ? '<p><a href="' . esc_url( ta_url( 'account' ) ) . '">Follow it in My account →</a></p>' : '' ) . '</div>';
	}
	$logged = ta_is_approved();
	if ( ! $logged && ! ta_opt( 'guest_quotes' ) ) {
		return $out . '<div class="ta-card"><p>Please sign in to request a quote.</p><p><a class="ta-btn" href="' . esc_url( ta_url( 'account' ) ) . '">Sign in or create an account</a></p></div>';
	}
	$u        = $logged ? wp_get_current_user() : null;
	$designs  = $logged ? get_posts(
		array(
			'post_type'      => 'ta_design',
			'post_status'    => 'private',
			'author'         => $u->ID,
			'posts_per_page' => 200,
			'orderby'        => 'modified',
			'order'          => 'DESC',
		)
	) : array();
	$selected = isset( $_GET['design'] ) ? (int) $_GET['design'] : 0;
	$roles    = ta_roles();
	$urole    = $logged ? get_user_meta( $u->ID, 'ta_role', true ) : '';

	ob_start();
	echo $out; // phpcs:ignore
	?>
<form class="ta-card ta-form ta-quote" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="ta_quote"><?php wp_nonce_field( 'ta_quote', '_ta' ); ?>
	<?php if ( $designs ) : ?>
		<label>Your saved design
			<select name="design_id" id="ta-design-pick">
				<option value="0">– Attach a file or paste a code instead –</option>
				<?php foreach ( $designs as $d ) : ?>
					<option value="<?php echo (int) $d->ID; ?>"<?php selected( $selected, $d->ID ); ?>><?php echo esc_html( $d->post_title . ' · ' . (int) get_post_meta( $d->ID, '_ta_fins', true ) . ' fins' ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
	<?php endif; ?>
	<div class="ta-attach" id="ta-attach">
		<label class="ta-drop">Drop your design file here <span>.alubend file from “Download design file” in the Wall Designer – or click to choose</span>
			<input type="file" name="design_file" accept=".alubend,.json,application/json">
		</label>
		<label>…or paste the design code <textarea name="design_code" id="ta-design-code" rows="3" placeholder="Paste design code"></textarea></label>
	</div>
	<div class="ta-fields">
		<label>Name <input name="name" required autocomplete="name" value="<?php echo $u ? esc_attr( $u->display_name ) : ''; ?>"></label>
		<label>Company <input name="company" required autocomplete="organization" value="<?php echo $u ? esc_attr( get_user_meta( $u->ID, 'ta_company', true ) ) : ''; ?>"></label>
		<label>Email <input type="email" name="email" required autocomplete="email" value="<?php echo $u ? esc_attr( $u->user_email ) : ''; ?>"></label>
		<label>Phone <input type="tel" name="phone" autocomplete="tel"></label>
		<label>Your role <select name="role"><?php foreach ( $roles as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>"<?php selected( $urole, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></label>
		<label>Project location <input name="location" placeholder="City, state / country"></label>
	</div>
	<label>Finish, quantities, timing – anything else <textarea name="message" rows="4"></textarea></label>
	<label class="ta-check"><input type="checkbox" name="consent" value="1" required> <span>I agree to Alubend USA LLC storing these details in the United States to prepare my quote (see the <a href="<?php echo esc_url( ta_url( 'privacy' ) ); ?>" target="_blank">privacy notice</a>).</span></label>
	<?php echo ta_form_guard_fields(); // phpcs:ignore ?>
	<button class="ta-btn" type="submit">Send for quotation</button>
	<p class="ta-muted">Designs and prices are indicative and subject to Alubend review.</p>
</form>
	<?php
	return ob_get_clean();
}

add_action( 'admin_post_nopriv_ta_quote', 'ta_handle_quote' );
add_action( 'admin_post_ta_quote', 'ta_handle_quote' );
function ta_handle_quote() {
	$back = ta_url( 'request-a-quote' );
	if ( ! isset( $_POST['_ta'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_ta'] ) ), 'ta_quote' ) ) {
		ta_redirect_with( $back, 'err', 'Your session expired. Please send the form again.' );
	}
	$logged = ta_is_approved();
	if ( ! $logged && ! ta_opt( 'guest_quotes' ) ) {
		ta_redirect_with( ta_url( 'account' ), 'err', 'Please sign in to request a quote.' );
	}
	foreach ( array( ta_form_guard_check(), ta_rate_limit( 'quote', $logged ? 30 : 8, HOUR_IN_SECONDS ) ) as $chk ) {
		if ( is_wp_error( $chk ) ) {
			ta_redirect_with( $back, 'err', $chk->get_error_message() );
		}
	}
	$f = array(
		'name'     => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
		'company'  => sanitize_text_field( wp_unslash( $_POST['company'] ?? '' ) ),
		'email'    => sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ),
		'phone'    => sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ),
		'role'     => sanitize_key( $_POST['role'] ?? '' ),
		'location' => sanitize_text_field( wp_unslash( $_POST['location'] ?? '' ) ),
		'message'  => sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) ),
	);
	if ( '' === $f['name'] || '' === $f['company'] || ! is_email( $f['email'] ) ) {
		ta_redirect_with( $back, 'err', 'Please give your name, company and a valid email.' );
	}
	if ( empty( $_POST['consent'] ) ) {
		ta_redirect_with( $back, 'err', 'Please tick the box to agree to the privacy notice.' );
	}

	// Find the design: saved design, uploaded file or pasted code.
	$json      = '';
	$design_id = isset( $_POST['design_id'] ) ? (int) $_POST['design_id'] : 0;
	if ( $design_id && $logged && ta_can_access_design( $design_id ) ) {
		$json = ta_design_json( $design_id );
	} elseif ( ! empty( $_FILES['design_file']['tmp_name'] ) && is_uploaded_file( $_FILES['design_file']['tmp_name'] ) ) {
		if ( (int) $_FILES['design_file']['size'] > 8 * MB_IN_BYTES ) {
			ta_redirect_with( $back, 'err', 'That file is too large (over 8 MB).' );
		}
		$json = (string) file_get_contents( $_FILES['design_file']['tmp_name'] ); // phpcs:ignore
		$design_id = 0;
	} elseif ( ! empty( $_POST['design_code'] ) ) {
		$json      = (string) wp_unslash( $_POST['design_code'] ); // phpcs:ignore -- validated as JSON below, never output as HTML.
		$design_id = 0;
	} else {
		$design_id = 0;
	}
	$d = null;
	if ( '' !== $json ) {
		$d = ta_parse_design( $json );
		if ( is_wp_error( $d ) ) {
			ta_redirect_with( $back, 'err', $d->get_error_message() );
		}
	} elseif ( '' === $f['message'] ) {
		ta_redirect_with( $back, 'err', 'Please attach a design, or tell us about your project in the message box.' );
	}

	$s      = ta_design_summary( $d );
	$title  = ( $design_id ? get_post_field( 'post_title', $design_id ) : ( $s['project'] ? $s['project'] : ( $d ? 'Untitled design' : 'Enquiry' ) ) ) . ' – ' . $f['company'];
	$qid    = wp_insert_post(
		array(
			'post_type'   => 'ta_quote',
			'post_status' => 'private',
			'post_title'  => mb_substr( $title, 0, 160 ),
			'post_author' => $logged ? get_current_user_id() : 0,
		),
		true
	);
	if ( is_wp_error( $qid ) ) {
		ta_redirect_with( $back, 'err', 'Your request could not be saved. Please email us instead.' );
	}
	foreach ( $f as $k => $v ) {
		update_post_meta( $qid, '_ta_' . $k, $v );
	}
	update_post_meta( $qid, '_ta_status', 'received' );
	update_post_meta( $qid, '_ta_user', $logged ? get_current_user_id() : 0 );
	update_post_meta( $qid, '_ta_design_id', $design_id );
	update_post_meta( $qid, '_ta_consent', gmdate( 'c' ) . ' privacy-v1' );
	if ( '' !== $json ) {
		ta_set_design_json( $qid, $json );
	}

	ta_notify_quote( $qid );
	wp_safe_redirect( add_query_arg( 'sent', 1, $back ) );
	exit;
}

/** E-mail sales (with the design attached), post to Teams, confirm to the customer. */
function ta_notify_quote( $qid ) {
	$m     = function ( $k ) use ( $qid ) {
		return (string) get_post_meta( $qid, '_ta_' . $k, true );
	};
	$roles = ta_roles();
	$json  = ta_design_json( $qid );
	$s     = ta_design_summary( $json ? json_decode( $json, true ) : null );
	$admin = admin_url( 'post.php?post=' . $qid . '&action=edit' );
	$lines = array(
		'Name'     => $m( 'name' ),
		'Company'  => $m( 'company' ),
		'Role'     => $roles[ $m( 'role' ) ] ?? '',
		'Email'    => $m( 'email' ),
		'Phone'    => $m( 'phone' ),
		'Location' => $m( 'location' ),
		'Design'   => $json ? sprintf( '%s · %d fins · %d fin types · %s', $s['project'] ? $s['project'] : 'untitled', $s['fins'], $s['types'], $s['profile'] ) : 'No design attached',
	);
	$rows = '';
	foreach ( $lines as $k => $v ) {
		$rows .= '<tr><td style="padding:4px 12px 4px 0;color:#777">' . esc_html( $k ) . '</td><td style="padding:4px 0">' . esc_html( $v ) . '</td></tr>';
	}
	$msg = $m( 'message' ) ? '<p style="white-space:pre-line;background:#f4f3f1;padding:10px">' . esc_html( $m( 'message' ) ) . '</p>' : '';

	$attach = array();
	$tmp    = '';
	if ( $json ) {
		$dir = trailingslashit( get_temp_dir() ) . 'ta-' . wp_generate_password( 10, false );
		wp_mkdir_p( $dir );
		$tmp = $dir . '/' . ta_design_filename( get_post_field( 'post_title', $qid ) );
		file_put_contents( $tmp, $json ); // phpcs:ignore
		$attach[] = $tmp;
	}
	ta_mail(
		ta_sales_emails(),
		'Quote request: ' . get_post_field( 'post_title', $qid ),
		'<p><strong>New quote request</strong></p><table>' . $rows . '</table>' . $msg
		. '<p><a href="' . esc_url( $admin ) . '">Open the request</a>' . ( $json ? ' – the design file is attached: drop it on <em>Import a wall design</em> in the internal quote tool.' : '' ) . '</p>',
		$attach,
		$m( 'email' )
	);
	if ( $tmp ) {
		wp_delete_file( $tmp );
		@rmdir( dirname( $tmp ) ); // phpcs:ignore
	}

	$hook = ta_opt( 'teams_webhook' );
	if ( $hook && wp_http_validate_url( $hook ) ) {
		$facts = array();
		foreach ( $lines as $k => $v ) {
			if ( '' !== $v && 'Email' !== $k && 'Phone' !== $k ) {
				$facts[] = array( 'title' => $k, 'value' => $v );
			}
		}
		$card = array(
			'type'        => 'message',
			'attachments' => array(
				array(
					'contentType' => 'application/vnd.microsoft.card.adaptive',
					'content'     => array(
						'$schema' => 'http://adaptivecards.io/schemas/adaptive-card.json',
						'type'    => 'AdaptiveCard',
						'version' => '1.4',
						'body'    => array(
							array( 'type' => 'TextBlock', 'size' => 'Medium', 'weight' => 'Bolder', 'text' => 'Twisted Aluminum quote request' ),
							array( 'type' => 'FactSet', 'facts' => $facts ),
						),
						'actions' => array(
							array( 'type' => 'Action.OpenUrl', 'title' => 'Open the request', 'url' => $admin ),
						),
					),
				),
			),
		);
		wp_remote_post(
			$hook,
			array(
				'timeout'  => 8,
				'blocking' => false,
				'headers'  => array( 'Content-Type' => 'application/json' ),
				'body'     => wp_json_encode( $card ),
			)
		);
	}

	ta_mail(
		$m( 'email' ),
		'We have your quote request – Twisted Aluminum',
		'<p>Hello ' . esc_html( strtok( $m( 'name' ), ' ' ) ) . ',</p><p>Thank you for your request <strong>' . esc_html( get_post_field( 'post_title', $qid ) ) . '</strong>. Our engineers review every design and our target is to reply the same working day.</p><p>Designs and prices are indicative and subject to Alubend review.</p>'
	);
}
