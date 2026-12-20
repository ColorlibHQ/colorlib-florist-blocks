<?php
/** Appearance > Starter Sites. */
defined( 'ABSPATH' ) || exit;

function colorlib_florist_starter_screen_url( $key = '' ) {
	$url = admin_url( 'themes.php?page=colorlib-florist-starter-sites' );
	return $key ? add_query_arg( 'starter', $key, $url ) : $url;
}

function colorlib_florist_starter_admin_assets( $hook ) {
	if ( 'appearance_page_colorlib-florist-starter-sites' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'colorlib-florist-setup', get_parent_theme_file_uri( 'assets/starter-admin.css' ), array(), COLORLIB_FLORIST_VERSION );
	wp_enqueue_script( 'colorlib-florist-setup', get_parent_theme_file_uri( 'assets/starter-admin.js' ), array( 'media-editor' ), COLORLIB_FLORIST_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'colorlib_florist_starter_admin_assets' );

function colorlib_florist_starter_shortcut( $links ) {
	if ( colorlib_florist_can_build() ) {
		$links[] = '<a href="' . esc_url( colorlib_florist_starter_screen_url() ) . '">' . esc_html__( 'Starter Sites', 'colorlib-florist' ) . '</a>';
	}
	return $links;
}
add_filter( 'theme_action_links_' . get_template(), 'colorlib_florist_starter_shortcut' );

function colorlib_florist_starter_welcome() {
	$screen = get_current_screen();
	if ( ! $screen || 'themes' !== $screen->id || ! colorlib_florist_can_build() || get_option( COLORLIB_FLORIST_STARTER_OPTION ) ) {
		return;
	}
	echo '<div class="notice notice-info"><p><a href="' . esc_url( colorlib_florist_starter_screen_url() ) . '">' .
		esc_html__( 'Explore starter sites and preview your design', 'colorlib-florist' ) . '</a></p></div>';
}
add_action( 'admin_notices', 'colorlib_florist_starter_welcome' );

function colorlib_florist_starter_check_access() {
	if ( ! colorlib_florist_can_build() ) {
		wp_die( esc_html__( 'You cannot change this site’s design.', 'colorlib-florist' ), 403 );
	}
}

function colorlib_florist_starter_post() {
	colorlib_florist_starter_check_access();
	check_admin_referer( 'colorlib_florist_starter' );
	$input = wp_unslash( $_POST );
	$key   = sanitize_key( colorlib_florist_starter_field( $input, 'starter' ) );
	$mode  = colorlib_florist_starter_field( $input, 'mode' );
	$sites = colorlib_florist_get_starter_sites();
	if ( 'undo' === $mode ) {
		$result = colorlib_florist_undo_starter_site( colorlib_florist_starter_field( $input, 'record' ) );
	} elseif ( isset( $sites[ $key ] ) && in_array( $mode, array( 'preview', 'apply' ), true ) ) {
		$brand = array();
		foreach ( array( 'title', 'headline', 'summary', 'layout', 'cta', 'url', 'colors', 'type', 'item0', 'item1', 'item2', 'detail0', 'detail1', 'detail2', 'phone', 'hours' ) as $field ) {
			$brand[ $field ] = colorlib_florist_starter_field( $input, $field );
		}
		$brand['logo'] = absint( colorlib_florist_starter_field( $input, 'logo' ) );
		if ( $brand['logo'] && ( ! wp_attachment_is_image( $brand['logo'] ) || ! current_user_can( 'edit_post', $brand['logo'] ) ) ) {
			wp_die( esc_html__( 'Choose a permitted logo.', 'colorlib-florist' ), 403 );
		}
		$brand['include_samples'] = ! empty( $input['samples'] );
		if ( 'preview' === $mode ) {
			colorlib_florist_preview_starter_screen( $sites[ $key ], $brand, colorlib_florist_starter_field( $input, 'view' ) );
			exit;
		}
		if ( empty( $input['confirm'] ) ) {
			wp_die( esc_html__( 'Confirm the design change before applying.', 'colorlib-florist' ), 400 );
		}
		$request = colorlib_florist_starter_field( $input, 'request' );
		if ( ! wp_is_uuid( $request ) ) {
			wp_die( esc_html__( 'Reload the starter and try again.', 'colorlib-florist' ), 400 );
		}
		$result = colorlib_florist_apply_starter_site( $key, $brand, $request );
	} else {
		wp_die( esc_html__( 'Choose a starter to continue.', 'colorlib-florist' ), 400 );
	}
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ), '', array( 'back_link' => true ) );
	}
	wp_safe_redirect( add_query_arg( 'result', $mode, colorlib_florist_starter_screen_url() ) );
	exit;
}
add_action( 'admin_post_colorlib_florist_starter', 'colorlib_florist_starter_post' );

function colorlib_florist_preview_starter_screen( $site, $brand, $view ) {
	$draft = colorlib_florist_prepare_starter_choices( $site, $brand );
	if ( is_wp_error( $draft ) ) {
		wp_die( esc_html( $draft->get_error_message() ) );
	}
	$site   = $draft['site'];
	$header = colorlib_florist_starter_preview_menu( colorlib_florist_starter_section( $site, 'header' ), colorlib_florist_starter_menu_items( $site, array() ) );
	$markup = $header . ( $draft['pages'][ $view ] ?? $draft['pages']['home'] ) . colorlib_florist_starter_section( $site, 'footer' );
	add_filter( 'pre_option_' . COLORLIB_FLORIST_STARTER_OPTION, static function () use ( $site ) {
		return array( 'slug' => $site['key'], 'items' => $site['items'], 'preview' => true );
	} );
	// Expand only our own form before the preview disables interactions.
	add_filter( 'render_block_core/shortcode', static function ( $html, $block ) {
		if ( trim( $block['innerHTML'] ) === colorlib_florist_starter_labels()['form'] ) {
			return colorlib_florist_form( array( 'type' => 'quote', 'layout' => 'stacked' ) );
		}
		return $html;
	}, 10, 2 );
	// admin-post uses admin hooks, while the isolated document prints the front-end head.
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_head', 'wp_admin_bar_header' );
	colorlib_florist_starter_assets();
	nocache_headers();
	colorlib_florist_render_starter_preview_document( array(
		'personalized' => true,
		'brand'        => $brand + array( 'tagline' => get_option( 'blogdescription' ) ),
		'markup'       => colorlib_florist_starter_resolve( $markup, $site, array() ),
		'variation'    => colorlib_florist_starter_variation( $site ),
		'title'        => $site['title'],
		'action'       => array( 'label' => $site['cta'], 'url' => $site['url'] ),
	) );
}

function colorlib_florist_render_starter_screen() {
	colorlib_florist_starter_check_access();
	$sites = colorlib_florist_get_starter_sites();
	$key   = sanitize_key( colorlib_florist_starter_field( wp_unslash( $_GET ), 'starter' ) );
	echo '<div class="wrap cl-setup"><h1>' . esc_html__( 'Starter Sites', 'colorlib-florist' ) . '</h1>';
	if ( 'undo' === colorlib_florist_starter_field( wp_unslash( $_GET ), 'result' ) ) {
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Your previous design and homepage have been restored.', 'colorlib-florist' ) . '</p></div>';
	}
	if ( isset( $sites[ $key ] ) ) {
		colorlib_florist_starter_form( $sites[ $key ] );
		echo '</div>';
		return;
	}
	$active = get_option( COLORLIB_FLORIST_STARTER_OPTION );
	$record = get_option( COLORLIB_FLORIST_STARTER_UNDO_OPTION );
	if ( ! empty( $active['pages'] ) ) {
		echo '<section class="cl-box"><h2>' . esc_html__( 'Finish your website', 'colorlib-florist' ) . '</h2><p>' .
			esc_html__( 'Edit your copy and replace photos in each page. Review the navigation and test the main action before sharing.', 'colorlib-florist' ) . '</p>';
		foreach ( $active['pages'] as $id ) {
			if ( get_edit_post_link( $id ) ) {
				echo '<a class="button" href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a> ';
			}
		}
		echo '<a class="button" href="' . esc_url( admin_url( 'site-editor.php' ) ) . '">' . esc_html__( 'Edit design', 'colorlib-florist' ) . '</a> ';
		echo '<a class="button button-primary" href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'View website', 'colorlib-florist' ) . '</a>';
		if ( ! empty( $record['id'] ) ) {
			$undo = colorlib_florist_starter_can_undo();
			if ( is_wp_error( $undo ) ) {
				echo '<p>' . esc_html( $undo->get_error_message() ) . '</p>';
			} else {
				?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'colorlib_florist_starter' ); ?>
					<input type="hidden" name="action" value="colorlib_florist_starter">
					<input type="hidden" name="record" value="<?php echo esc_attr( $record['id'] ); ?>">
					<p><?php esc_html_e( 'Undo restores your previous design and homepage. New pages and samples move to Trash or drafts.', 'colorlib-florist' ); ?></p>
					<button class="button" name="mode" value="undo"><?php esc_html_e( 'Undo last setup', 'colorlib-florist' ); ?></button>
				</form>
				<?php
			}
		}
		echo '</section>';
	}
	?>
	<p><?php esc_html_e( 'Choose a starting point. Customize the text, photos and design in WordPress.', 'colorlib-florist' ); ?></p>
	<div class="cl-grid">
	<?php foreach ( $sites as $site ) : ?>
		<article class="cl-box">
			<img src="<?php echo esc_url( get_parent_theme_file_uri( 'assets/images/' . $site['photos'][0][0] ) ); ?>" alt="">
			<h2><?php echo esc_html( $site['title'] ); ?></h2>
			<p><?php echo esc_html( $site['summary'] ); ?></p>
			<a class="button" href="<?php echo esc_url( colorlib_florist_starter_screen_url( $site['key'] ) ); ?>"><?php esc_html_e( 'Personalize and preview', 'colorlib-florist' ); ?></a>
		</article>
	<?php endforeach; ?>
	</div></div>
	<?php
}

function colorlib_florist_starter_input( $label, $name, $value, $type = 'text' ) {
	echo '<label>' . esc_html( $label ) . '<input class="widefat" type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"></label>';
}

function colorlib_florist_starter_form( $site ) {
	$labels = colorlib_florist_starter_labels();
	?>
	<p><a href="<?php echo esc_url( colorlib_florist_starter_screen_url() ); ?>"><?php esc_html_e( 'All starter sites', 'colorlib-florist' ); ?></a></p>
	<div class="cl-editor">
	<form class="cl-box" id="cl-options" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
		<?php wp_nonce_field( 'colorlib_florist_starter' ); ?>
		<input type="hidden" name="action" value="colorlib_florist_starter">
		<input type="hidden" name="starter" value="<?php echo esc_attr( $site['key'] ); ?>">
		<input type="hidden" name="request" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>">
		<h2><?php echo esc_html( $site['title'] ); ?></h2>
		<label><?php esc_html_e( 'Layout', 'colorlib-florist' ); ?>
			<select class="widefat" name="layout">
				<option value="full"><?php esc_html_e( 'Full website', 'colorlib-florist' ); ?></option>
				<option value="one"><?php esc_html_e( 'One page', 'colorlib-florist' ); ?></option>
			</select>
		</label>
		<?php colorlib_florist_starter_input( __( 'Site title', 'colorlib-florist' ), 'title', get_option( 'blogname' ) ); ?>
		<input type="hidden" name="logo" value="0">
		<button class="button" id="cl-logo" type="button" hidden><?php esc_html_e( 'Choose logo', 'colorlib-florist' ); ?></button>
		<?php colorlib_florist_starter_input( __( 'Headline', 'colorlib-florist' ), 'headline', $site['headline'] ); ?>
		<?php colorlib_florist_starter_input( __( 'Public phone (optional)', 'colorlib-florist' ), 'phone', '' ); ?>
		<?php colorlib_florist_starter_input( __( 'Hours (optional)', 'colorlib-florist' ), 'hours', '' ); ?>
		<label><?php esc_html_e( 'Introduction', 'colorlib-florist' ); ?><textarea class="widefat" rows="3" name="summary"><?php echo esc_textarea( $site['summary'] ); ?></textarea></label>
		<details><summary><?php echo esc_html( $labels['catalog'] ); ?></summary>
		<?php foreach ( $site['items'] as $i => $item ) : ?>
			<?php colorlib_florist_starter_input( $labels['item'] . ' ' . ( $i + 1 ), 'item' . $i, $item[0] ); ?>
			<?php colorlib_florist_starter_input( __( 'Details', 'colorlib-florist' ), 'detail' . $i, $item[1] ); ?>
		<?php endforeach; ?>
		</details>
		<details><summary><?php esc_html_e( 'Design and main action', 'colorlib-florist' ); ?></summary>
		<?php foreach ( array( 'colors' => __( 'Palette', 'colorlib-florist' ), 'type' => __( 'Typography', 'colorlib-florist' ) ) as $part => $title ) : ?>
			<label><?php echo esc_html( $title ); ?><select class="widefat" name="<?php echo esc_attr( $part ); ?>">
				<?php foreach ( colorlib_florist_starter_styles( $part ) as $value => $name ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $site[ $part ], $value ); ?>><?php echo esc_html( $name ); ?></option>
				<?php endforeach; ?>
			</select></label>
		<?php endforeach; ?>
		<?php colorlib_florist_starter_input( __( 'Button label', 'colorlib-florist' ), 'cta', $site['cta'] ); ?>
		<?php colorlib_florist_starter_input( __( 'External action URL (optional)', 'colorlib-florist' ), 'url', '', 'url' ); ?>
		</details>
		<?php do_action( 'colorlib_florist_starter_sample_field' ); ?>
		<label><?php esc_html_e( 'Preview page', 'colorlib-florist' ); ?><select name="view" class="widefat">
			<option value="home"><?php esc_html_e( 'Home', 'colorlib-florist' ); ?></option>
			<?php foreach ( $site['pages'] as $role => $page ) : ?>
				<option value="<?php echo esc_attr( $role ); ?>"><?php echo esc_html( $page['title'] ); ?></option>
			<?php endforeach; ?>
		</select></label>
		<button class="button" type="submit" name="mode" value="preview" formtarget="cl-preview"><?php esc_html_e( 'Refresh preview', 'colorlib-florist' ); ?></button>
		<label><input type="checkbox" name="confirm" value="1"> <?php esc_html_e( 'Publish new pages and apply the site title, logo, front page, navigation, header, footer and global styles. Existing pages stay available. Only the latest setup can be undone.', 'colorlib-florist' ); ?></label>
		<button class="button button-primary" type="submit" name="mode" value="apply"><?php esc_html_e( 'Apply starter', 'colorlib-florist' ); ?></button>
	</form>
	<iframe name="cl-preview" title="<?php esc_attr_e( 'Starter preview', 'colorlib-florist' ); ?>"></iframe>
	</div>
	<?php
}
