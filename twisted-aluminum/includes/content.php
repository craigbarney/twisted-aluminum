<?php
/**
 * News (normal WordPress posts) and Projects (a gallery staff fill in with the normal editor).
 * Shortcodes: [ta_news count="3"] latest news cards · [ta_projects] project gallery.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Projects ---------- */

add_action(
	'init',
	function () {
		register_post_type(
			'ta_project',
			array(
				'labels'       => array(
					'name'               => 'Projects',
					'singular_name'      => 'Project',
					'add_new'            => 'Add project',
					'add_new_item'       => 'Add a project',
					'edit_item'          => 'Edit project',
					'featured_image'     => 'Main photo',
					'set_featured_image' => 'Set main photo',
					'not_found'          => 'No projects yet.',
				),
				'public'       => true,
				'show_in_rest' => true,
				'menu_icon'    => 'dashicons-format-gallery',
				'menu_position' => 27,
				'has_archive'  => false,
				'rewrite'      => array( 'slug' => 'project' ),
				'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
			)
		);
		add_theme_support( 'post-thumbnails' );
		add_image_size( 'ta-card', 900, 600, true );
		add_image_size( 'ta-wide', 1800, 1000, false );
	}
);

function ta_project_fields() {
	return array(
		'location'  => 'Location',
		'client'    => 'Client / building',
		'architect' => 'Architect',
		'profile'   => 'Profile',
		'finish'    => 'Finish',
		'fins'      => 'Number of fins',
		'year'      => 'Year',
	);
}

add_action(
	'add_meta_boxes_ta_project',
	function () {
		add_meta_box(
			'ta_project_facts',
			'Project facts (shown beside the photos)',
			function ( $post ) {
				wp_nonce_field( 'ta_project_' . $post->ID, '_ta_pj' );
				echo '<table class="form-table" role="presentation"><tbody>';
				foreach ( ta_project_fields() as $k => $l ) {
					echo '<tr><th scope="row"><label for="ta_pj_' . esc_attr( $k ) . '">' . esc_html( $l ) . '</label></th><td><input class="regular-text" id="ta_pj_' . esc_attr( $k ) . '" name="ta_pj[' . esc_attr( $k ) . ']" value="' . esc_attr( get_post_meta( $post->ID, '_ta_pj_' . $k, true ) ) . '"></td></tr>';
				}
				echo '</tbody></table><p class="description">Main photo: set it in “Main photo” on the right. More photos: add a Gallery block in the text above. Short summary for the cards: the Excerpt box. Only publish photos of projects the client has agreed can be shown.</p>';
			},
			'ta_project',
			'normal',
			'high'
		);
	}
);

add_action(
	'save_post_ta_project',
	function ( $post_id ) {
		if ( ! isset( $_POST['_ta_pj'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_ta_pj'] ) ), 'ta_project_' . $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in = isset( $_POST['ta_pj'] ) && is_array( $_POST['ta_pj'] ) ? wp_unslash( $_POST['ta_pj'] ) : array(); // phpcs:ignore
		foreach ( ta_project_fields() as $k => $l ) {
			update_post_meta( $post_id, '_ta_pj_' . $k, sanitize_text_field( $in[ $k ] ?? '' ) );
		}
	}
);

add_shortcode(
	'ta_projects',
	function ( $atts ) {
		$atts = shortcode_atts( array( 'count' => 60, 'title' => '' ), $atts );
		$q    = get_posts(
			array(
				'post_type'      => 'ta_project',
				'post_status'    => 'publish',
				'posts_per_page' => (int) $atts['count'],
				'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
			)
		);
		if ( ! $q ) {
			return '';
		}
		$out = '<div class="ta-cards">';
		foreach ( $q as $p ) {
			$loc  = get_post_meta( $p->ID, '_ta_pj_location', true );
			$out .= '<a class="ta-cardlink" href="' . esc_url( get_permalink( $p ) ) . '">'
				. ( has_post_thumbnail( $p ) ? get_the_post_thumbnail( $p, 'ta-card', array( 'loading' => 'lazy' ) ) : '<span class="ta-noimg"></span>' )
				. '<strong>' . esc_html( get_the_title( $p ) ) . '</strong>'
				. ( $loc ? '<span>' . esc_html( $loc ) . '</span>' : '' ) . '</a>';
		}
		$out .= '</div>';
		return $atts['title'] ? '<section class="ta-sec"><div class="ta-wrap"><h2 class="ta-h2">' . esc_html( $atts['title'] ) . '</h2>' . $out . '</div></section>' : $out;
	}
);

function ta_project_single_html() {
	$id    = get_the_ID();
	$facts = '';
	foreach ( ta_project_fields() as $k => $l ) {
		$v = get_post_meta( $id, '_ta_pj_' . $k, true );
		if ( '' !== (string) $v ) {
			$facts .= '<div><dt>' . esc_html( $l ) . '</dt><dd>' . esc_html( $v ) . '</dd></div>';
		}
	}
	ob_start();
	?>
<article class="ta-article ta-wide">
	<p class="ta-eyebrow"><a href="<?php echo esc_url( ta_url( 'projects' ) ); ?>">Projects</a></p>
	<h1><?php the_title(); ?></h1>
	<?php if ( has_post_thumbnail() ) : ?><figure class="ta-hero-img"><?php the_post_thumbnail( 'ta-wide' ); ?></figure><?php endif; ?>
	<div class="ta-two-col">
		<div class="ta-prose"><?php the_content(); ?></div>
		<?php if ( $facts ) : ?><dl class="ta-facts"><?php echo $facts; // phpcs:ignore ?></dl><?php endif; ?>
	</div>
	<?php echo ta_share_html(); // phpcs:ignore ?>
	<p><a class="ta-btn" href="<?php echo esc_url( ta_url( 'designer' ) ); ?>">Design your own in the Wall Designer</a></p>
</article>
	<?php
	return ob_get_clean();
}

/* ---------- News ---------- */

function ta_news_card( $p ) {
	return '<a class="ta-cardlink" href="' . esc_url( get_permalink( $p ) ) . '">'
		. ( has_post_thumbnail( $p ) ? get_the_post_thumbnail( $p, 'ta-card', array( 'loading' => 'lazy' ) ) : '<span class="ta-noimg"></span>' )
		. '<small>' . esc_html( get_the_date( '', $p ) ) . '</small>'
		. '<strong>' . esc_html( get_the_title( $p ) ) . '</strong>'
		. '<span>' . esc_html( wp_trim_words( get_the_excerpt( $p ), 22 ) ) . '</span></a>';
}

add_shortcode(
	'ta_news',
	function ( $atts ) {
		$atts = shortcode_atts( array( 'count' => 3, 'title' => '' ), $atts );
		$q    = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => (int) $atts['count'],
			)
		);
		if ( ! $q ) {
			return '';
		}
		$cards = '<div class="ta-cards">' . implode( '', array_map( 'ta_news_card', $q ) ) . '</div>';
		if ( ! $atts['title'] ) {
			return $cards;
		}
		return '<section class="ta-sec"><div class="ta-wrap"><div class="ta-sec-head"><h2 class="ta-h2">' . esc_html( $atts['title'] ) . '</h2><a href="' . esc_url( ta_url( 'news' ) ) . '">All news →</a></div>' . $cards . '</div></section>';
	}
);

function ta_news_archive_html() {
	if ( is_search() ) {
		$title = 'Search: ' . get_search_query();
	} elseif ( is_category() || is_tag() ) {
		$title = single_term_title( '', false );
	} elseif ( is_singular( 'page' ) || is_home() ) {
		$title = 'News';
	} else {
		$title = get_the_archive_title();
	}
	$cards = '';
	while ( have_posts() ) {
		the_post();
		$cards .= ta_news_card( get_post() );
	}
	$cats = wp_list_categories(
		array(
			'echo'       => false,
			'title_li'   => '',
			'style'      => 'none',
			'separator'  => '',
			'hide_empty' => true,
			'exclude'    => (int) get_option( 'default_category' ),
		)
	);
	ob_start();
	?>
<section class="ta-article ta-wide">
	<h1><?php echo esc_html( $title ); ?></h1>
	<p class="ta-lead">Projects, new patterns, Wall Designer updates and twisting know-how from Alubend.</p>
	<?php if ( $cats && false === strpos( $cats, 'No categories' ) ) : ?><nav class="ta-chips" aria-label="Topics"><?php echo $cats; // phpcs:ignore ?></nav><?php endif; ?>
	<?php echo $cards ? '<div class="ta-cards">' . $cards . '</div>' : '<p>No news yet.</p>'; // phpcs:ignore ?>
	<div class="ta-pager"><?php echo paginate_links( array( 'prev_text' => '← Newer', 'next_text' => 'Older →' ) ); // phpcs:ignore ?></div>
	<?php echo ta_follow_html(); // phpcs:ignore ?>
</section>
<?php echo do_shortcode( '[ta_newsletter]' ); // phpcs:ignore ?>
	<?php
	return ob_get_clean();
}

function ta_news_single_html() {
	if ( false !== strpos( (string) get_post_field( 'post_content', get_the_ID() ), 'class="ts"' ) ) {
		return ta_story_single_html();
	}
	ob_start();
	?>
<article class="ta-article">
	<p class="ta-eyebrow"><a href="<?php echo esc_url( ta_url( 'news' ) ); ?>">News</a> · <?php echo esc_html( get_the_date() ); ?></p>
	<h1><?php the_title(); ?></h1>
	<?php if ( has_post_thumbnail() ) : ?><figure class="ta-hero-img"><?php the_post_thumbnail( 'ta-wide' ); ?></figure><?php endif; ?>
	<div class="ta-prose"><?php the_content(); ?></div>
	<?php echo ta_share_html(); // phpcs:ignore ?>
	<div class="ta-card ta-cta"><div><strong>Have a wall in mind?</strong><br>Lay it out in the Wall Designer and send it to us for a quote.</div><a class="ta-btn" href="<?php echo esc_url( ta_url( 'designer' ) ); ?>">Open the Wall Designer</a></div>
	<?php
	$more = get_posts( array( 'post_type' => 'post', 'posts_per_page' => 3, 'post__not_in' => array( get_the_ID() ) ) );
	if ( $more ) {
		echo '<h2 class="ta-h2">More news</h2><div class="ta-cards">' . implode( '', array_map( 'ta_news_card', $more ) ) . '</div>'; // phpcs:ignore
	}
	?>
</article>
	<?php
	echo do_shortcode( '[ta_newsletter]' ); // phpcs:ignore
	return ob_get_clean();
}


/** Feature articles written with the .ts story blocks run full width, with their own hero. */
function ta_story_single_html() {
	ob_start();
	the_content();
	echo '<div class="ts-after">';
	echo ta_share_html(); // phpcs:ignore
	$more = get_posts( array( 'post_type' => 'post', 'posts_per_page' => 3, 'post__not_in' => array( get_the_ID() ) ) );
	if ( $more ) {
		echo '<h2 class="ta-h2">More news</h2><div class="ta-cards">' . implode( '', array_map( 'ta_news_card', $more ) ) . '</div>'; // phpcs:ignore
	}
	echo '</div>';
	echo do_shortcode( '[ta_newsletter]' ); // phpcs:ignore
	return ob_get_clean();
}
