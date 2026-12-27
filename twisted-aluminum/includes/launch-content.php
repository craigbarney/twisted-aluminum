<?php
/**
 * Three launch news stories, created as DRAFTS (with featured images) when the site pages are
 * created. Staff check, edit and publish them in Posts.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ta_launch_stories() {
	return array(
		array(
			'key'     => 'launch-designer',
			'title'   => 'Design a twisted fin wall online – the Twisted Aluminum Wall Designer is live',
			'excerpt' => 'Lay out a wall of twisted aluminum fins, see it in 3D on your own building and send it to Alubend for a quote – free, in any browser.',
			'image'   => 'hero-lounge.jpg',
			'body'    => "Architects can now design twisted aluminum fin walls online and send them straight to Alubend to make.\n\nThe Wall Designer lets you choose a profile, set the number of fins, the spacing and the height, and then vary every twist – by pattern, by lines drawn across the wall, or one fin at a time. A 3D view shows the wall in front of a car park, an office or your own photo, scaled to the real building.\n\nEvery fin is checked against the same twisting limits we use on our production floor, so what you draw is what we can make.\n\nWhen the design is ready, press Request a quote. Our engineers review every design, and our target is a reply the same working day. With a free account you can also save designs, share them with your team and download bracket drawings.\n\n[Open the Wall Designer]({{url:designer}})",
		),
		array(
			'key'     => 'car-parks',
			'title'   => 'Twisted fins for open car parks',
			'excerpt' => 'Staggered twists screen a parking deck while keeping it open to the air – fixed at every slab edge.',
			'image'   => 'carpark-3d.jpg',
			'body'    => "Open car-park decks need screening that lets air through. Twisted fins do both: seen straight on, the turned blades close the view; walking past, the wall changes as the twists catch the light.\n\nIn the Wall Designer, choose the Car park – slab edges fixing and enter the floor-to-floor height of each deck. Brackets are placed at every slab edge, and twists are kept clear of the brackets automatically.\n\nA common choice is fins that start at 45° and twist through 90° to –45°: the classic car-park louvre. The Staggered 180° pattern gives a bolder look.\n\nTry it on the Car park background, then send us the design for a quote.\n\n[Design a car-park screen]({{url:designer}})",
		),
		array(
			'key'     => 'limits',
			'title'   => 'How tight can an aluminum fin be twisted?',
			'excerpt' => 'Twist difficulty depends on the fin width compared with the twist length – here is the rule we use.',
			'image'   => 'gradient-office.jpg',
			'body'    => "How hard a twist is depends on the width of the profile compared with the length of the twist – not on degrees per foot.\n\nWe rate every twist by one figure: k = twist length ÷ (width × angle ÷ 90°). Above 10 is easy, 4.5 to 10 is routine production, and the limit is k = 3 – for example a 200 mm (8 in) blade twisted 90° over 600 mm (24 in).\n\nBlades up to 420 mm (16.5 in) wide can be twisted anywhere along their length. Wider blades, up to 762 mm (30 in), are twisted end to end.\n\nThe Wall Designer applies these rules as you draw, and marks any fin that is very hard or beyond the limit.\n\n[Read the full twisting guide]({{url:what-twisting-can-do}})",
		),
	);
}

/** Create any launch story that does not exist yet, as a draft. Returns how many were made. */
function ta_create_launch_drafts() {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	$made = 0;
	foreach ( ta_launch_stories() as $s ) {
		$exists = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'any',
				'meta_key'       => '_ta_launch',
				'meta_value'     => $s['key'],
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		if ( $exists ) {
			continue;
		}
		$blocks = '';
		foreach ( explode( "\n\n", $s['body'] ) as $para ) {
			$para = esc_html( $para );
			$para = preg_replace( '/\[([^\]]+)\]\(([^)]+)\)/', '<a href="$2">$1</a>', $para );
			$blocks .= "<!-- wp:paragraph -->\n<p>" . $para . "</p>\n<!-- /wp:paragraph -->\n\n";
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'post',
				'post_status'  => 'draft',
				'post_title'   => $s['title'],
				'post_excerpt' => $s['excerpt'],
				'post_content' => $blocks,
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		update_post_meta( $id, '_ta_launch', $s['key'] );
		$tmp = wp_tempnam( $s['image'] );
		if ( $tmp && copy( TA_DIR . 'assets/img/' . $s['image'], $tmp ) ) {
			$att = media_handle_sideload( array( 'name' => $s['image'], 'tmp_name' => $tmp ), $id );
			if ( ! is_wp_error( $att ) ) {
				set_post_thumbnail( $id, $att );
			}
		}
		++$made;
	}
	return $made;
}
