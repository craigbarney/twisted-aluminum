<?php
/**
 * Marketing: social links, share links, social-media previews (Open Graph), search-engine
 * company details (JSON-LD), and Google Analytics 4 that loads only after the visitor agrees.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Networks we offer, in display order. */
function ta_social_networks() {
	return array(
		'linkedin'  => 'LinkedIn',
		'instagram' => 'Instagram',
		'pinterest' => 'Pinterest',
		'youtube'   => 'YouTube',
		'tiktok'    => 'TikTok',
		'facebook'  => 'Facebook',
		'houzz'     => 'Houzz',
		'x'         => 'X',
	);
}

/** The social links that are filled in. */
function ta_social_links() {
	$s   = (array) ta_opt( 'social' );
	$out = array();
	foreach ( ta_social_networks() as $k => $label ) {
		if ( ! empty( $s[ $k ] ) && 0 === strpos( $s[ $k ], 'https://' ) && filter_var( $s[ $k ], FILTER_VALIDATE_URL ) ) {
			$out[ $k ] = array( 'label' => $label, 'url' => $s[ $k ] );
		}
	}
	return $out;
}

/** "Follow us" row (text links, no third-party scripts or trackers). */
function ta_follow_html( $class = 'ta-follow' ) {
	$links = ta_social_links();
	if ( ! $links ) {
		return '';
	}
	$out = '<div class="' . esc_attr( $class ) . '"><span>Follow Twisted Aluminum</span>';
	foreach ( $links as $k => $l ) {
		$out .= '<a href="' . esc_url( $l['url'] ) . '" rel="noopener me" target="_blank">' . esc_html( $l['label'] ) . '</a>';
	}
	return $out . '</div>';
}

/** Share links for a news post or project: plain links, so nothing tracks visitors. */
function ta_share_html() {
	$url   = rawurlencode( get_permalink() );
	$title = rawurlencode( get_the_title() );
	$img   = has_post_thumbnail() ? rawurlencode( (string) get_the_post_thumbnail_url( null, 'ta-wide' ) ) : '';
	$links = array(
		'LinkedIn'  => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $url,
		'Pinterest' => 'https://www.pinterest.com/pin/create/button/?url=' . $url . '&description=' . $title . ( $img ? '&media=' . $img : '' ),
		'Facebook'  => 'https://www.facebook.com/sharer/sharer.php?u=' . $url,
		'X'         => 'https://x.com/intent/post?url=' . $url . '&text=' . $title,
		'Email'     => 'mailto:?subject=' . $title . '&body=' . $url,
	);
	$out = '<div class="ta-share"><span>Share</span>';
	foreach ( $links as $label => $href ) {
		$out .= '<a href="' . esc_url( $href ) . '" target="_blank" rel="noopener">' . esc_html( $label ) . '</a>';
	}
	return $out . '<button type="button" class="ta-link" data-ta-copy="' . esc_attr( get_permalink() ) . '">Copy link</button></div>';
}

/* ---------- Social previews and search-engine details ---------- */

add_action(
	'wp_head',
	function () {
		if ( ! ta_is_ta_page() ) {
			return;
		}
		// Leave previews to a dedicated SEO plugin if one is installed.
		if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || class_exists( 'All_in_One_SEO_Pack' ) || defined( 'AIOSEO_VERSION' ) ) {
			return;
		}
		$title = wp_get_document_title();
		$desc  = 'Design twisted aluminum fin walls online, see them on your building and send them to Alubend to make.';
		$img   = TA_URL . 'assets/img/alaska-lounge-hero.jpg';
		$type  = 'website';
		if ( is_singular() ) {
			$p = get_queried_object();
			if ( $p instanceof WP_Post ) {
				if ( has_excerpt( $p ) || 'page' !== $p->post_type ) {
					$ex = wp_strip_all_tags( get_the_excerpt( $p ) );
					if ( $ex ) {
						$desc = $ex;
					}
				}
				if ( has_post_thumbnail( $p ) ) {
					$img = (string) get_the_post_thumbnail_url( $p, 'ta-wide' );
				}
				if ( 'post' === $p->post_type ) {
					$type = 'article';
				}
			}
		}
		$desc = wp_trim_words( $desc, 30, '…' );
		$url  = is_singular() ? get_permalink() : home_url( add_query_arg( array() ) );
		$tags = array(
			'og:site_name'   => 'Twisted Aluminum',
			'og:title'       => $title,
			'og:description' => $desc,
			'og:url'         => $url,
			'og:type'        => $type,
			'og:image'       => $img,
		);
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
		foreach ( $tags as $k => $v ) {
			echo '<meta property="' . esc_attr( $k ) . '" content="' . esc_attr( $v ) . '">' . "\n";
		}
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
		$verify = array(
			'verify_google'    => 'google-site-verification',
			'verify_bing'      => 'msvalidate.01',
			'verify_pinterest' => 'p:domain_verify',
			'verify_facebook'  => 'facebook-domain-verification',
		);
		foreach ( $verify as $k => $name ) {
			if ( ta_opt( $k ) ) {
				echo '<meta name="' . esc_attr( $name ) . '" content="' . esc_attr( ta_opt( $k ) ) . '">' . "\n";
			}
		}

		if ( is_front_page() ) {
			$org = array(
				'@context' => 'https://schema.org',
				'@type'    => 'Organization',
				'name'     => 'Twisted Aluminum',
				'legalName' => 'Alubend USA LLC',
				'url'      => home_url( '/' ),
				'logo'     => TA_URL . 'assets/img/twisted-aluminum-icon.png',
				'address'  => array(
					'@type'           => 'PostalAddress',
					'streetAddress'   => '1220 Claussen Drive',
					'addressLocality' => 'Woodstock',
					'addressRegion'   => 'IL',
					'postalCode'      => '60098',
					'addressCountry'  => 'US',
				),
				'parentOrganization' => array( '@type' => 'Organization', 'name' => 'Alubend', 'url' => 'https://www.alubend.com/' ),
				'sameAs'   => array_values( wp_list_pluck( ta_social_links(), 'url' ) ),
			);
			if ( ta_opt( 'main_phone' ) ) {
				$org['telephone'] = ta_opt( 'main_phone' );
			}
			echo '<script type="application/ld+json">' . wp_json_encode( $org, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
		}
	},
	5
);

/* ---------- Google Analytics 4, only with consent ---------- */

add_action(
	'wp_footer',
	function () {
		if ( ! ta_is_ta_page() ) {
			return;
		}
		$id = preg_replace( '/[^A-Z0-9\-]/', '', strtoupper( (string) ta_opt( 'ga4_id' ) ) );
		?>
<script>
(function(){
  /* Copy-link buttons */
  document.addEventListener('click',function(e){var b=e.target.closest('[data-ta-copy]');if(!b)return;
    navigator.clipboard&&navigator.clipboard.writeText(b.getAttribute('data-ta-copy')).then(function(){b.textContent='Link copied';});});
})();
</script>
		<?php
		if ( ! $id ) {
			return;
		}
		?>
<div class="ta-consent" id="ta-consent" role="region" aria-label="Cookie choice" hidden>
	<p>We'd like to use Google Analytics cookies to see which pages and patterns people use, so we can improve the site. Nothing is set unless you agree. <a href="<?php echo esc_url( ta_url( 'privacy' ) ); ?>">Privacy notice</a></p>
	<div><button type="button" class="ta-btn ta-btn-sm" data-ta-consent="yes">Accept analytics</button> <button type="button" class="ta-btn ta-btn-sm ta-btn-outline" data-ta-consent="no">No thanks</button></div>
</div>
<script>
(function(){
  var ID=<?php echo wp_json_encode( $id ); ?>, KEY='ta_consent';
  function load(){ if(window.gtag)return; var s=document.createElement('script'); s.async=true; s.src='https://www.googletagmanager.com/gtag/js?id='+ID; document.head.appendChild(s);
    window.dataLayer=window.dataLayer||[]; window.gtag=function(){dataLayer.push(arguments);}; gtag('js',new Date()); gtag('config',ID,{anonymize_ip:true}); }
  var c=null; try{c=localStorage.getItem(KEY);}catch(e){}
  var box=document.getElementById('ta-consent');
  if(c==='yes') load(); else if(c!=='no') box.hidden=false;
  box.addEventListener('click',function(e){var v=e.target.getAttribute('data-ta-consent'); if(!v)return;
    try{localStorage.setItem(KEY,v);}catch(err){} box.hidden=true; if(v==='yes') load();});
  window.taCookieSettings=function(){box.hidden=false;};
})();
</script>
		<?php
	},
	50
);
