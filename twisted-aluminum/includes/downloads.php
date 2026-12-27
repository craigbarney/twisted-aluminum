<?php
/**
 * Downloads library: BIM models, CAD and data sheets for approved customers.
 * Staff add files under Twisted Aluminum › Downloads. Files are stored outside the normal media
 * library with unguessable names and are only ever sent through a checked download link.
 * Shortcode: [ta_downloads] (optional category="brackets").
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ta_dl_categories() {
	return array(
		'brackets'  => 'Brackets and fixings',
		'fins'      => 'Fin profiles',
		'datasheet' => 'Data sheets',
		'spec'      => 'Specification text',
		'install'   => 'Installation',
		'other'     => 'Other',
	);
}

/** File types customers may download, with a plain description. */
function ta_dl_types() {
	return array(
		'rfa'    => 'Revit family',
		'rvt'    => 'Revit project',
		'ifc'    => 'IFC (BIM)',
		'ifczip' => 'IFC, zipped',
		'step'   => 'STEP 3D',
		'stp'    => 'STEP 3D',
		'igs'    => 'IGES 3D',
		'iges'   => 'IGES 3D',
		'dwg'    => 'AutoCAD DWG',
		'dxf'    => 'DXF drawing',
		'skp'    => 'SketchUp',
		'3dm'    => 'Rhino',
		'obj'    => 'OBJ mesh',
		'glb'    => 'glTF 3D',
		'pdf'    => 'PDF',
		'docx'   => 'Word',
		'xlsx'   => 'Excel',
		'zip'    => 'ZIP',
	);
}

/** Private folder for download files. */
function ta_dl_dir() {
	$u   = wp_upload_dir();
	$dir = trailingslashit( $u['basedir'] ) . 'ta-downloads';
	if ( ! is_dir( $dir . '/incoming' ) ) {
		wp_mkdir_p( $dir . '/incoming' );
	}
	if ( ! file_exists( $dir . '/.htaccess' ) ) {
		file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore
	}
	if ( ! file_exists( $dir . '/index.php' ) ) {
		file_put_contents( $dir . '/index.php', "<?php // Silence.\n" ); // phpcs:ignore
	}
	return $dir;
}

add_action(
	'init',
	function () {
		register_post_type(
			'ta_download',
			array(
				'labels'              => array(
					'name'          => 'Downloads',
					'singular_name' => 'Download',
					'add_new'       => 'Add download',
					'add_new_item'  => 'Add a download',
					'edit_item'     => 'Edit download',
					'search_items'  => 'Search downloads',
					'not_found'     => 'No downloads yet.',
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => false,
				'show_in_rest'        => false,
				'rewrite'             => false,
				'query_var'           => false,
				'supports'            => array( 'title', 'excerpt', 'page-attributes' ),
				'capabilities'        => array(
					'edit_post'              => 'ta_manage',
					'read_post'              => 'ta_manage',
					'delete_post'            => 'ta_manage',
					'edit_posts'             => 'ta_manage',
					'edit_others_posts'      => 'ta_manage',
					'publish_posts'          => 'ta_manage',
					'read_private_posts'     => 'ta_manage',
					'delete_posts'           => 'ta_manage',
					'delete_others_posts'    => 'ta_manage',
					'delete_published_posts' => 'ta_manage',
					'edit_published_posts'   => 'ta_manage',
					'create_posts'           => 'ta_manage',
				),
				'map_meta_cap'        => false,
			)
		);
	}
);

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'edit.php?post_type=ta_quote', 'Downloads', 'Downloads', 'ta_manage', 'edit.php?post_type=ta_download' );
	},
	20
);

/* ---------- Edit screen ---------- */

add_action(
	'post_edit_form_tag',
	function ( $post ) {
		if ( $post && 'ta_download' === $post->post_type ) {
			echo ' enctype="multipart/form-data"';
		}
	}
);

add_action(
	'add_meta_boxes_ta_download',
	function () {
		add_meta_box( 'ta_dl_file', 'File', 'ta_dl_file_box', 'ta_download', 'normal', 'high' );
		add_meta_box( 'ta_dl_log', 'Who downloaded it', 'ta_dl_log_box', 'ta_download', 'normal', 'default' );
	}
);

function ta_dl_file_box( $post ) {
	wp_nonce_field( 'ta_dl_save_' . $post->ID, '_ta_dl_nonce' );
	$file = (string) get_post_meta( $post->ID, '_ta_file', true );
	$name = (string) get_post_meta( $post->ID, '_ta_file_name', true );
	$cat  = (string) get_post_meta( $post->ID, '_ta_category', true );
	$ver  = (string) get_post_meta( $post->ID, '_ta_version', true );
	$max  = size_format( wp_max_upload_size() );
	?>
	<p class="description">Write a short description in the <strong>Excerpt</strong> box (shown to customers). Use <strong>Order</strong> in Page attributes to sort the list.</p>
	<table class="form-table" role="presentation"><tbody>
		<tr><th scope="row"><label for="ta_dl_cat">Category</label></th><td><select id="ta_dl_cat" name="ta_dl_category">
			<?php foreach ( ta_dl_categories() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>"<?php selected( $cat, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?>
		</select></td></tr>
		<tr><th scope="row"><label for="ta_dl_ver">Version / revision</label></th><td><input id="ta_dl_ver" name="ta_dl_version" value="<?php echo esc_attr( $ver ); ?>" class="regular-text" placeholder="e.g. Rev B, Dec 2026"></td></tr>
		<tr><th scope="row">Current file</th><td><?php echo $file ? '<strong>' . esc_html( $name ) . '</strong> · ' . esc_html( size_format( (int) get_post_meta( $post->ID, '_ta_size', true ) ) ) . ' · <a href="' . esc_url( ta_dl_link( $post->ID ) ) . '">Test download</a>' : '<em>No file yet.</em>'; ?></td></tr>
		<tr><th scope="row"><label for="ta_dl_up">Upload a file</label></th><td><input type="file" id="ta_dl_up" name="ta_dl_upload">
			<p class="description">Allowed: <?php echo esc_html( strtoupper( implode( ', ', array_keys( ta_dl_types() ) ) ) ); ?>. Largest upload on this server: <?php echo esc_html( $max ); ?>. Uploading replaces the current file.</p></td></tr>
		<tr><th scope="row"><label for="ta_dl_ftp">…or a file already on the server</label></th><td><input id="ta_dl_ftp" name="ta_dl_existing" class="regular-text" placeholder="Bracket-0deg-RevB.rfa">
			<p class="description">For big files: copy them by FTP or the host's file manager into <code>wp-content/uploads/ta-downloads/incoming/</code>, then type the file name here.</p></td></tr>
	</tbody></table>
	<?php
}

function ta_dl_log_box( $post ) {
	$log = get_post_meta( $post->ID, '_ta_log', true );
	$log = is_array( $log ) ? array_filter( $log, 'is_array' ) : array();
	echo '<p>Downloaded <strong>' . (int) get_post_meta( $post->ID, '_ta_count', true ) . '</strong> times.</p>';
	if ( ! $log ) {
		return;
	}
	echo '<table class="widefat striped"><thead><tr><th>When</th><th>Who</th><th>Company</th><th>Role</th></tr></thead><tbody>';
	foreach ( array_reverse( array_slice( $log, -50 ) ) as $row ) {
		$u = get_userdata( (int) $row['u'] );
		echo '<tr><td>' . esc_html( wp_date( 'j M Y H:i', (int) $row['t'] ) ) . '</td><td>' . ( $u ? '<a href="' . esc_url( get_edit_user_link( $u->ID ) ) . '">' . esc_html( $u->display_name ) . '</a>' : '(deleted account)' ) . '</td><td>' . esc_html( $u ? get_user_meta( $u->ID, 'ta_company', true ) : '' ) . '</td><td>' . esc_html( $u ? ( ta_roles()[ get_user_meta( $u->ID, 'ta_role', true ) ] ?? '' ) : '' ) . '</td></tr>';
	}
	echo '</tbody></table>';
}

add_action(
	'save_post_ta_download',
	function ( $post_id ) {
		if ( ! isset( $_POST['_ta_dl_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_ta_dl_nonce'] ) ), 'ta_dl_save_' . $post_id ) || ! ta_is_staff() ) {
			return;
		}
		$cat = sanitize_key( $_POST['ta_dl_category'] ?? 'other' );
		update_post_meta( $post_id, '_ta_category', isset( ta_dl_categories()[ $cat ] ) ? $cat : 'other' );
		update_post_meta( $post_id, '_ta_version', sanitize_text_field( wp_unslash( $_POST['ta_dl_version'] ?? '' ) ) );

		$dir = ta_dl_dir();
		$src = '';
		$orig = '';
		$moved = false;
		if ( ! empty( $_FILES['ta_dl_upload']['tmp_name'] ) && is_uploaded_file( $_FILES['ta_dl_upload']['tmp_name'] ) ) {
			$src  = $_FILES['ta_dl_upload']['tmp_name'];
			$orig = sanitize_file_name( wp_unslash( $_FILES['ta_dl_upload']['name'] ) );
			$moved = true;
		} elseif ( ! empty( $_POST['ta_dl_existing'] ) ) {
			$orig = sanitize_file_name( wp_unslash( $_POST['ta_dl_existing'] ) );
			$cand = $dir . '/incoming/' . $orig;
			if ( $orig && file_exists( $cand ) && 0 === strpos( realpath( $cand ), realpath( $dir . '/incoming' ) ) ) {
				$src = $cand;
			} else {
				set_transient( 'ta_dl_err_' . get_current_user_id(), 'No file called “' . $orig . '” in wp-content/uploads/ta-downloads/incoming/.', 60 );
				return;
			}
		}
		if ( ! $src ) {
			return;
		}
		$ext = strtolower( pathinfo( $orig, PATHINFO_EXTENSION ) );
		if ( ! isset( ta_dl_types()[ $ext ] ) ) {
			set_transient( 'ta_dl_err_' . get_current_user_id(), 'Files of type .' . $ext . ' cannot be offered for download.', 60 );
			return;
		}
		$stored = $dir . '/' . wp_generate_password( 24, false ) . '.' . $ext . '.bin';
		$ok     = $moved ? move_uploaded_file( $src, $stored ) : rename( $src, $stored ); // phpcs:ignore
		if ( ! $ok ) {
			set_transient( 'ta_dl_err_' . get_current_user_id(), 'The file could not be stored. Check the uploads folder can be written.', 60 );
			return;
		}
		$old = (string) get_post_meta( $post_id, '_ta_file', true );
		if ( $old && file_exists( $dir . '/' . $old ) ) {
			wp_delete_file( $dir . '/' . $old );
		}
		update_post_meta( $post_id, '_ta_file', basename( $stored ) );
		update_post_meta( $post_id, '_ta_file_name', $orig );
		update_post_meta( $post_id, '_ta_ext', $ext );
		update_post_meta( $post_id, '_ta_size', (int) filesize( $stored ) );
	}
);

add_action(
	'admin_notices',
	function () {
		$e = get_transient( 'ta_dl_err_' . get_current_user_id() );
		if ( $e ) {
			delete_transient( 'ta_dl_err_' . get_current_user_id() );
			echo '<div class="notice notice-error"><p>' . esc_html( $e ) . '</p></div>';
		}
	}
);

// Remove the stored file when a download is deleted for good.
add_action(
	'before_delete_post',
	function ( $post_id ) {
		if ( 'ta_download' !== get_post_type( $post_id ) ) {
			return;
		}
		$f = (string) get_post_meta( $post_id, '_ta_file', true );
		if ( $f && file_exists( ta_dl_dir() . '/' . $f ) ) {
			wp_delete_file( ta_dl_dir() . '/' . $f );
		}
	}
);

/* ---------- Admin list ---------- */

add_filter(
	'manage_ta_download_posts_columns',
	function () {
		return array(
			'cb'         => '<input type="checkbox">',
			'title'      => 'Download',
			'ta_cat'     => 'Category',
			'ta_file'    => 'File',
			'ta_count'   => 'Downloads',
			'date'       => 'Date',
		);
	}
);
add_action(
	'manage_ta_download_posts_custom_column',
	function ( $col, $id ) {
		if ( 'ta_cat' === $col ) {
			echo esc_html( ta_dl_categories()[ get_post_meta( $id, '_ta_category', true ) ] ?? '' );
		} elseif ( 'ta_file' === $col ) {
			$n = get_post_meta( $id, '_ta_file_name', true );
			echo $n ? esc_html( $n ) . '<br><span style="color:#666">' . esc_html( size_format( (int) get_post_meta( $id, '_ta_size', true ) ) ) . '</span>' : '<span style="color:#a11d1d">No file</span>';
		} elseif ( 'ta_count' === $col ) {
			echo (int) get_post_meta( $id, '_ta_count', true );
		}
	},
	10,
	2
);

/* ---------- Serving files ---------- */

function ta_dl_link( $id ) {
	return wp_nonce_url( add_query_arg( 'ta_dl', (int) $id, home_url( '/' ) ), 'ta_dl_' . (int) $id, 'k' );
}

add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['ta_dl'] ) ) {
			return;
		}
		$id = (int) $_GET['ta_dl'];
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( ta_url( 'account' ) );
			exit;
		}
		if ( ! isset( $_GET['k'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['k'] ) ), 'ta_dl_' . $id ) ) {
			wp_die( 'This download link has expired. Please go back and click the download again.', 'Download', array( 'response' => 403 ) );
		}
		if ( ! ta_is_approved() ) {
			wp_die( 'Downloads open as soon as your account is approved.', 'Download', array( 'response' => 403 ) );
		}
		$p = get_post( $id );
		$f = $p ? (string) get_post_meta( $id, '_ta_file', true ) : '';
		if ( ! $p || 'ta_download' !== $p->post_type || ( 'publish' !== $p->post_status && ! ta_is_staff() ) || ! $f ) {
			wp_die( 'File not found.', 'Download', array( 'response' => 404 ) );
		}
		$path = ta_dl_dir() . '/' . basename( $f );
		if ( ! is_readable( $path ) ) {
			wp_die( 'File not found.', 'Download', array( 'response' => 404 ) );
		}
		if ( ! ta_is_staff() ) {
			update_post_meta( $id, '_ta_count', (int) get_post_meta( $id, '_ta_count', true ) + 1 );
			$log   = get_post_meta( $id, '_ta_log', true );
			$log   = is_array( $log ) ? $log : array();
			$log[] = array( 'u' => get_current_user_id(), 't' => time() );
			update_post_meta( $id, '_ta_log', array_slice( $log, -500 ) );
		}
		$name = (string) get_post_meta( $id, '_ta_file_name', true );
		$ext  = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
		$type = 'pdf' === $ext ? 'application/pdf' : 'application/octet-stream';
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		nocache_headers();
		header( 'Content-Type: ' . $type );
		header( 'Content-Disposition: attachment; filename="' . str_replace( '"', '', $name ) . '"' );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'X-Content-Type-Options: nosniff' );
		readfile( $path ); // phpcs:ignore
		exit;
	},
	1
);

/* ---------- [ta_downloads] ---------- */

add_shortcode(
	'ta_downloads',
	function ( $atts ) {
		wp_enqueue_style( 'ta-site' );
		$atts = shortcode_atts( array( 'category' => '' ), $atts );
		$q    = array(
			'post_type'      => 'ta_download',
			'post_status'    => 'publish',
			'posts_per_page' => 300,
			'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		);
		// Only entries that actually have a file.
		$q['meta_query'] = array(
			array(
				'key'     => '_ta_file',
				'value'   => '',
				'compare' => '!=',
			),
		);
		if ( $atts['category'] ) {
			$q['meta_query'][] = array(
				'key'   => '_ta_category',
				'value' => sanitize_key( $atts['category'] ),
			);
		}
		$items = get_posts( $q );
		if ( ! $items ) {
			return '<div class="ta-card"><p>BIM models, CAD files and data sheets are being prepared. Check back soon, or <a href="' . esc_url( ta_url( 'request-a-quote' ) ) . '">ask us</a> for what you need.</p></div>';
		}
		$approved = ta_is_approved();
		$groups   = array();
		foreach ( $items as $p ) {
			$groups[ (string) get_post_meta( $p->ID, '_ta_category', true ) ][] = $p;
		}
		$types = ta_dl_types();
		$out   = '';
		if ( ! $approved ) {
			$out .= '<div class="ta-card ta-locked"><p>' . ( is_user_logged_in() ? 'Downloads open as soon as your account is approved.' : 'Downloads are free for signed-in customers.' ) . '</p>'
				. ( is_user_logged_in() ? '' : '<p><a class="ta-btn" href="' . esc_url( ta_url( 'account' ) ) . '">Sign in or create an account</a></p>' ) . '</div>';
		}
		foreach ( ta_dl_categories() as $ck => $cl ) {
			if ( empty( $groups[ $ck ] ) ) {
				continue;
			}
			$out .= '<h3 class="ta-dl-h">' . esc_html( $cl ) . '</h3><ul class="ta-dl">';
			foreach ( $groups[ $ck ] as $p ) {
				$ext  = (string) get_post_meta( $p->ID, '_ta_ext', true );
				$ver  = (string) get_post_meta( $p->ID, '_ta_version', true );
				$meta = array_filter( array( $types[ $ext ] ?? strtoupper( $ext ), size_format( (int) get_post_meta( $p->ID, '_ta_size', true ) ), $ver ) );
				$btn  = $approved
					? '<a class="ta-btn ta-btn-sm" href="' . esc_url( ta_dl_link( $p->ID ) ) . '">Download</a>'
					: '<span class="ta-dl-lock">' . ( is_user_logged_in() ? 'Awaiting approval' : 'Sign in to download' ) . '</span>';
				$out .= '<li><span class="ta-dl-ext">' . esc_html( strtoupper( $ext ) ) . '</span><div class="ta-dl-txt"><strong>' . esc_html( $p->post_title ) . '</strong>'
					. ( $p->post_excerpt ? '<span>' . esc_html( $p->post_excerpt ) . '</span>' : '' )
					. '<small>' . esc_html( implode( ' · ', $meta ) ) . '</small></div>' . $btn . '</li>';
			}
			$out .= '</ul>';
		}
		return '<div class="ta-downloads">' . $out . '</div>';
	}
);
