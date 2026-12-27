<?php
/**
 * The Wall Designer. Shortcode: [alubend_fin_designer]
 * Runs the architect version of the designer (no prices) in a same-site frame, sized to its
 * content, with a toolbar to save to the account, reopen and request a quote.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'alubend_fin_designer', 'ta_designer_shortcode' );
function ta_designer_shortcode() {
	wp_enqueue_style( 'ta-site' );
	wp_enqueue_script( 'ta-designer', TA_URL . 'assets/js/designer-bridge.js', array(), TA_VERSION, true );
	$approved = ta_is_approved();
	wp_localize_script(
		'ta-designer',
		'TA_D',
		array(
			'rest'     => esc_url_raw( rest_url( 'ta/v1/' ) ),
			'nonce'    => $approved ? wp_create_nonce( 'wp_rest' ) : '',
			'approved' => $approved ? 1 : 0,
			'loggedIn' => is_user_logged_in() ? 1 : 0,
			'account'  => ta_url( 'account' ),
			'quote'    => ta_url( 'request-a-quote' ),
			'design'   => isset( $_GET['design'] ) ? (int) $_GET['design'] : 0,
		)
	);
	$src = add_query_arg( 'v', TA_VERSION, TA_URL . 'assets/designer/twist-designer.html' );
	ob_start();
	?>
<div class="ta-designer">
	<div class="ta-dbar" role="toolbar" aria-label="Design actions">
		<span class="ta-dbar-title" id="ta-dtitle">New design</span>
		<?php if ( $approved ) : ?>
			<button type="button" class="ta-btn ta-btn-sm" id="ta-save">Save to my account</button>
			<button type="button" class="ta-btn ta-btn-sm ta-btn-ghost" id="ta-saveas">Save as new</button>
			<a class="ta-btn ta-btn-sm ta-btn-ghost" href="<?php echo esc_url( ta_url( 'account' ) ); ?>">My designs</a>
		<?php elseif ( is_user_logged_in() ) : ?>
			<span class="ta-dbar-note">Saving opens when your account is approved.</span>
		<?php else : ?>
			<a class="ta-btn ta-btn-sm ta-btn-ghost" href="<?php echo esc_url( ta_url( 'account' ) ); ?>">Sign in to save designs</a>
		<?php endif; ?>
		<button type="button" class="ta-btn ta-btn-sm ta-btn-accent" id="ta-quote">Request a quote for this design</button>
		<span class="ta-dbar-msg" id="ta-dmsg" role="status" aria-live="polite"></span>
	</div>
	<iframe id="ta-frame" class="ta-frame" src="<?php echo esc_url( $src ); ?>" title="Twisted Fin Wall Designer" loading="eager"></iframe>
	<noscript><p>The Wall Designer needs JavaScript.</p></noscript>
</div>
	<?php
	return ob_get_clean();
}
