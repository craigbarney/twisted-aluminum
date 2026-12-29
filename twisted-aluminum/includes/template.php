<?php
/**
 * "Twisted Aluminum – full width" page template: our own header, footer and styles,
 * whatever theme is installed.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TA_TEMPLATE', 'ta-full-width' );

add_filter(
	'theme_page_templates',
	function ( $templates ) {
		$templates[ TA_TEMPLATE ] = 'Twisted Aluminum – full width';
		return $templates;
	}
);

/**
 * Is the current request shown in the Twisted Aluminum look?
 * Our page template always; with "whole site" on (default), every public view: news, projects,
 * archives, search and 404 – so the theme never shows through.
 */
function ta_is_ta_page() {
	if ( is_admin() || is_feed() || is_embed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return false;
	}
	if ( is_singular( 'page' ) && TA_TEMPLATE === get_page_template_slug( get_queried_object_id() ) ) {
		return true;
	}
	return (bool) ta_opt( 'whole_site' );
}

add_filter(
	'template_include',
	function ( $template ) {
		return ta_is_ta_page() ? TA_DIR . 'templates/page.php' : $template;
	},
	99
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_register_style( 'ta-site', TA_URL . 'assets/css/ta.css', array(), TA_VERSION );
		wp_register_script( 'ta-site', TA_URL . 'assets/js/ta.js', array(), TA_VERSION, true );
		if ( ! ta_is_ta_page() ) {
			return;
		}
		wp_enqueue_style( 'ta-site' );
		wp_enqueue_script( 'ta-site' );
	}
);

// On our pages, drop the theme's own styles so they can't fight with ours.
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! ta_is_ta_page() ) {
			return;
		}
		global $wp_styles;
		$theme_uris = array( get_template_directory_uri(), get_stylesheet_directory_uri() );
		foreach ( (array) $wp_styles->queue as $handle ) {
			$src = isset( $wp_styles->registered[ $handle ] ) ? (string) $wp_styles->registered[ $handle ]->src : '';
			foreach ( $theme_uris as $u ) {
				if ( $src && 0 === strpos( $src, $u ) ) {
					wp_dequeue_style( $handle );
				}
			}
		}
		foreach ( array( 'global-styles', 'wp-block-library', 'wp-block-library-theme', 'classic-theme-styles' ) as $h ) {
			wp_dequeue_style( $h );
		}
	},
	999
);

// Customers never see the WordPress admin bar.
add_filter(
	'show_admin_bar',
	function ( $show ) {
		return ( is_user_logged_in() && ! current_user_can( 'edit_posts' ) && ! ta_is_staff() ) ? false : $show;
	}
);

/** Header navigation. */
function ta_nav_items() {
	return array(
		'what-twisting-can-do'             => 'Twisting',
		'designer'                         => 'Wall Designer',
		'projects'                         => 'Projects',
		'technical'                        => 'Technical',
		'architects-engineers-contractors' => 'Resources',
		'news'                             => 'News',
	);
}

function ta_header_html() {
	$current = is_singular( 'page' ) ? get_post_field( 'post_name', get_queried_object_id() ) : '';
	if ( is_home() || is_singular( 'post' ) || is_category() || is_tag() || is_date() ) {
		$current = 'news';
	} elseif ( is_singular( 'ta_project' ) ) {
		$current = 'projects';
	} elseif ( is_singular( 'page' ) && wp_get_post_parent_id( get_queried_object_id() ) ) {
		$parent = get_post_field( 'post_name', wp_get_post_parent_id( get_queried_object_id() ) );
		if ( 'technical' === $parent ) {
			$current = 'technical';
		}
	}
	ob_start();
	?>
<header class="ta-header">
	<a class="ta-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( TA_URL . 'assets/img/twisted-aluminum-logo.svg' ); ?>" alt="Twisted Aluminum" width="331" height="24"><span>by Alubend</span></a>
	<details class="ta-menu">
		<summary aria-label="Menu"><span></span><span></span><span></span></summary>
		<nav class="ta-nav" aria-label="Main">
			<?php foreach ( ta_nav_items() as $slug => $label ) : ?>
				<a href="<?php echo esc_url( ta_url( $slug ) ); ?>"<?php echo $current === $slug ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
			<?php if ( is_user_logged_in() ) : ?>
				<a href="<?php echo esc_url( ta_url( 'account' ) ); ?>"<?php echo 'account' === $current ? ' aria-current="page"' : ''; ?>>My account</a>
			<?php else : ?>
				<a href="<?php echo esc_url( ta_url( 'account' ) ); ?>"<?php echo 'account' === $current ? ' aria-current="page"' : ''; ?>>Sign in</a>
			<?php endif; ?>
			<a class="ta-btn ta-btn-sm" href="<?php echo esc_url( ta_url( 'request-a-quote' ) ); ?>">Request a quote</a>
		</nav>
	</details>
</header>
	<?php
	return ob_get_clean();
}

function ta_footer_html() {
	$logo  = TA_URL . 'assets/img/alubend-logo-white.png';
	$phone = ta_opt( 'main_phone' );
	ob_start();
	?>
<footer class="ta-footer">
	<div class="ta-footer-in">
		<div><img src="<?php echo esc_url( $logo ); ?>" alt="Alubend" width="157" height="24"><p>Twisted Aluminum is the twisted-fin service of Alubend – aluminum bending, twisting and fabrication in the USA, UK and Vietnam.</p></div>
		<div><strong>Alubend USA LLC</strong><br>1220 Claussen Drive<br>Woodstock, IL 60098<?php echo $phone ? '<br><a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a>' : ''; ?></div>
		<div class="ta-footer-links"><strong>Twisted Aluminum</strong>
			<a href="<?php echo esc_url( ta_url( 'what-twisting-can-do' ) ); ?>">What twisting can do</a>
			<a href="<?php echo esc_url( ta_url( 'designer' ) ); ?>">Wall Designer</a>
			<a href="<?php echo esc_url( ta_url( 'technical' ) ); ?>">Technical guide</a>
			<a href="<?php echo esc_url( ta_url( 'architects-engineers-contractors' ) ); ?>#downloads">Downloads &amp; BIM</a>
			<a href="<?php echo esc_url( ta_url( 'news' ) ); ?>">News</a>
			<a href="<?php echo esc_url( ta_url( 'request-a-quote' ) ); ?>">Request a quote</a></div>
		<div class="ta-footer-links"><strong>Alubend</strong>
			<a href="https://www.alubend.com/">alubend.com</a>
			<a href="<?php echo esc_url( ta_url( 'privacy' ) ); ?>">Privacy notice</a>
			<a href="<?php echo esc_url( ta_url( 'terms' ) ); ?>">Terms of use</a></div>
	</div>
	<?php echo ta_follow_html( 'ta-follow ta-follow-dark' ); // phpcs:ignore ?>
	<p class="ta-footer-note"><?php echo esc_html( ta_opt( 'company_line' ) ); ?>. Designs and prices are indicative and subject to Alubend review.<?php if ( ta_opt( 'ga4_id' ) ) : ?> · <a href="#" onclick="window.taCookieSettings&&taCookieSettings();return false;">Cookie settings</a><?php endif; ?></p>
</footer>
	<?php
	return ob_get_clean();
}

/** Swap {{url:slug}}, {{img}} and {{designer_file}} placeholders in page HTML. */
function ta_fill_placeholders( $html ) {
	$html = str_replace( '{{img}}', TA_URL . 'assets/img', $html );
	$html = str_replace( '{{designer_file}}', TA_URL . 'assets/designer/twist-designer.html', $html );
	$html = str_replace( '{{privacy_email}}', esc_html( ta_privacy_email() ), $html );
	return preg_replace_callback(
		'/\{\{url:([a-z0-9\-]+)(#[a-z0-9\-]+)?\}\}/',
		function ( $m ) {
			return esc_url( ta_url( $m[1] ) ) . ( isset( $m[2] ) ? $m[2] : '' );
		},
		$html
	);
}
// Pages keep placeholders, so links survive a change of permalinks.
add_filter( 'the_content', 'ta_fill_placeholders', 20 );

// Site icon (browser tab) on our pages, unless one is set in Appearance › Customize.
add_action(
	'wp_head',
	function () {
		if ( ta_is_ta_page() && ! has_site_icon() ) {
			echo '<link rel="icon" href="' . esc_url( TA_URL . 'assets/img/twisted-aluminum-icon.png' ) . '" sizes="512x512">' . "\n";
			echo '<link rel="apple-touch-icon" href="' . esc_url( TA_URL . 'assets/img/twisted-aluminum-icon-180.png' ) . '">' . "\n";
		}
	}
);
