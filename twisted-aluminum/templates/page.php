<?php
/**
 * Twisted Aluminum site template: pages, news, projects, archives, search and 404.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class( 'ta-body' ); ?>>
<?php wp_body_open(); ?>
<a class="ta-skip" href="#ta-main">Skip to content</a>
<?php echo ta_header_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
<main id="ta-main" class="ta-main">
<?php
if ( is_singular( 'page' ) ) {
	while ( have_posts() ) {
		the_post();
		if ( TA_TEMPLATE !== get_page_template_slug() ) {
			// A page made later in the normal editor: give it a title and a readable column.
			echo '<div class="ta-article"><h1>' . esc_html( get_the_title() ) . '</h1><div class="ta-prose">';
			the_content();
			echo '</div></div>';
		} else {
			the_content();
		}
	}
} elseif ( is_singular( 'post' ) ) {
	while ( have_posts() ) {
		the_post();
		echo ta_news_single_html(); // phpcs:ignore
	}
} elseif ( is_singular( 'ta_project' ) ) {
	while ( have_posts() ) {
		the_post();
		echo ta_project_single_html(); // phpcs:ignore
	}
} elseif ( is_home() || is_archive() || is_search() ) {
	echo ta_news_archive_html(); // phpcs:ignore
} else {
	echo '<div class="ta-article"><h1>Page not found</h1><p>Sorry, that page isn\'t here. Try the <a href="' . esc_url( home_url( '/' ) ) . '">home page</a> or the <a href="' . esc_url( ta_url( 'designer' ) ) . '">Wall Designer</a>.</p></div>';
}
?>
</main>
<?php echo ta_footer_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
<?php wp_footer(); ?>
</body>
</html>
