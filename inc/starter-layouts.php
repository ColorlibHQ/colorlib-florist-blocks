<?php
/** Build editable core blocks for previews, pages and template parts. */
defined( 'ABSPATH' ) || exit;

function colorlib_florist_get_starter_sites() {
	$sites  = colorlib_florist_starter_briefs();
	$labels = colorlib_florist_starter_labels();
	foreach ( $sites as $key => &$site ) {
		$labels['tool'] = colorlib_florist_library()[ $key ]['tool'];
		$labels['guide'] = colorlib_florist_guides()[ $key ]['title'];
		$base = 'colorlib-florist/collection-' . $key . '-';
		$site['home']   = $base . 'home';
		$site['header'] = $base . 'header';
		$site['footer'] = $base . 'footer';
		foreach ( array( 'catalog', 'story', 'tool', 'guide', 'contact' ) as $role ) {
			$site['pages'][ $role ] = array( 'title' => $labels[ $role ], 'pattern' => $base . $role );
		}
	}
	return $sites;
}

function colorlib_florist_starter_group( $class, $inside, $anchor = '', $wide = false ) {
	$attrs = array( 'className' => $class, 'layout' => array( 'type' => 'default' ) );
	if ( $wide ) {
		$attrs['align'] = 'full';
	}
	if ( $anchor ) {
		$attrs['anchor'] = $anchor;
	}
	return '<!-- wp:group ' . serialize_block_attributes( $attrs ) . ' --><div class="wp-block-group ' .
		( $wide ? 'alignfull ' : '' ) . esc_attr( $class ) . '"' . ( $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '' ) .
		'>' . $inside . '</div><!-- /wp:group -->';
}

function colorlib_florist_starter_text( $value, $level = 0, $class = '' ) {
	$tag   = $level ? 'h' . $level : 'p';
	$block = $level ? 'heading' : 'paragraph';
	$attrs = array();
	if ( $level && 2 !== $level ) {
		$attrs['level'] = $level;
	}
	if ( $class ) {
		$attrs['className'] = $class;
	}
	$classes = trim( ( $level ? 'wp-block-heading ' : '' ) . $class );
	$text = str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), esc_html( $value ) );
	return '<!-- wp:' . $block . ( $attrs ? ' ' . serialize_block_attributes( $attrs ) : '' ) . ' --><' . $tag .
		( $classes ? ' class="' . esc_attr( $classes ) . '"' : '' ) . '>' . $text . '</' . $tag . '><!-- /wp:' . $block . ' -->';
}

function colorlib_florist_starter_image( $photo ) {
	$url = get_parent_theme_file_uri( 'assets/images/' . $photo[0] );
	return '<!-- wp:image {"sizeSlug":"large","linkDestination":"none"} --><figure class="wp-block-image size-large"><img src="' .
		esc_url( $url ) . '" alt="' . esc_attr( $photo[1] ) . '"/></figure><!-- /wp:image -->';
}

function colorlib_florist_starter_link( $label, $target ) {
	return '<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' .
		esc_url( $target ) . '">' . str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), esc_html( $label ) ) .
		'</a></div><!-- /wp:button --></div><!-- /wp:buttons -->';
}

function colorlib_florist_starter_section( $site, $role ) {
	$labels = colorlib_florist_starter_labels();
	$photos = $site['photos'];
	$class  = 'cl-site cl-' . $site['design'] . ' cl-' . $role . ' cl-site-' . $site['key'];
	$button = colorlib_florist_starter_link( $site['cta'], '#cl-action' );
	$label  = colorlib_florist_starter_text( $site['title'], 0, 'cl-label' );
	$front  = ! empty( $site['one_page'] );
	$level  = $front ? 2 : 1;

	if ( in_array( $role, array( 'header', 'footer', 'home', 'tool' ), true ) ) {
		return colorlib_florist_experience( $site, $role, $class, $button, $level );
	}

	if ( 'guide' === $role ) {
		$guide = colorlib_florist_guides()[ $site['key'] ];
		$lib = colorlib_florist_library()[ $site['key'] ];
		$content = colorlib_florist_starter_group( 'cx-banner', colorlib_florist_starter_group( 'cl-copy',
			colorlib_florist_starter_text( $guide['headline'], $level ) . colorlib_florist_starter_text( $guide['intro'] ) ) .
			colorlib_florist_starter_image( $lib['banner'] ) );
		foreach ( $guide['rows'] as $row ) {
			$content .= colorlib_florist_starter_group( 'cl-line', colorlib_florist_starter_text( $row[0], $level + 1 ) . colorlib_florist_starter_text( $row[1] ) );
		}
		$content = colorlib_florist_starter_group( 'cl-guide-body', $content . $button );
		foreach ( $lib['resources'] as $entry ) {
			$rows = '';
			foreach ( $entry[2] as $line ) {
				$rows .= colorlib_florist_starter_group( 'cx-resource-line', colorlib_florist_starter_text( $line[0], $level + 2 ) . colorlib_florist_starter_text( $line[1] ) );
			}
			$content .= colorlib_florist_starter_group( 'cx-resource', colorlib_florist_starter_image( $entry[0] ) . colorlib_florist_starter_group( 'cl-copy',
				colorlib_florist_starter_text( $entry[1], $level + 1 ) . $rows . colorlib_florist_starter_link( $lib['tool'], '#cl-tool' ) ) );
		}
	} elseif ( 'catalog' === $role ) {
		$content = colorlib_florist_starter_group( 'cx-banner cx-compact', colorlib_florist_starter_text( $labels['catalog'], $level ) . colorlib_florist_starter_image( $photos[0] ) ) . colorlib_florist_starter_cards( $site, $level + 1 );
		$content = apply_filters( 'colorlib_florist_starter_catalog', $content, $site );
		$content .= colorlib_florist_starter_link( colorlib_florist_library()[ $site['key'] ]['tool'], '#cl-tool' ) . $button;
		if ( 'kitchen' === $site['key'] ) {
			$content .= colorlib_florist_dishes( $site, $level + 1 );
		}
	} elseif ( 'story' === $role ) {
		$copy = colorlib_florist_starter_text( $site['heading'], $level ) . colorlib_florist_starter_text( $site['body'] ) . $button;
		$content = colorlib_florist_starter_group( 'cl-feature', colorlib_florist_starter_image( $photos[4] ) . colorlib_florist_starter_group( 'cl-copy', $copy ) );
		$content .= colorlib_florist_notes( $site, $level + 1 );
		$content .= colorlib_florist_starter_group( 'cl-strip', colorlib_florist_starter_image( $photos[5] ) . colorlib_florist_starter_image( $photos[0] ) );
	} else {
		$copy = colorlib_florist_starter_text( $site['cta'], $level ) . colorlib_florist_starter_text( $labels['notice'] );
		$form = '<!-- wp:shortcode -->' . $labels['form'] . '<!-- /wp:shortcode -->';
		$content = colorlib_florist_starter_group( 'cl-feature', colorlib_florist_starter_group( 'cl-copy', $copy . colorlib_florist_starter_image( $photos[5] ) ) .
			colorlib_florist_starter_group( 'cl-form', $form ) );
	}
	return colorlib_florist_starter_group( $class, $content, 'cl-' . $role, true );
}

function colorlib_florist_starter_cards( $site, $level ) {
	$cards = '';
	foreach ( $site['items'] as $index => $item ) {
		$cards .= colorlib_florist_starter_group( 'cl-card', colorlib_florist_starter_image( $site['photos'][ $index + 1 ] ) .
			colorlib_florist_starter_text( $item[0], $level, 'cl-item' ) . colorlib_florist_starter_text( $item[1] ) );
	}
	return colorlib_florist_starter_group( 'cl-cards', $cards );
}

function colorlib_florist_register_starter_sections() {
	static $registered = false;
	if ( $registered ) {
		return;
	}
	$registered = true;
	foreach ( colorlib_florist_get_starter_sites() as $site ) {
		foreach ( array( 'header', 'footer', 'home', 'catalog', 'story', 'tool', 'guide', 'contact' ) as $role ) {
			$pattern = $site[ $role ] ?? $site['pages'][ $role ]['pattern'];
			register_block_pattern( $pattern, array(
				'title'    => $site['title'] . ' / ' . ( $site['pages'][ $role ]['title'] ?? $role ),
				'inserter' => false,
				'content'  => colorlib_florist_starter_section( $site, $role ),
			) );
		}
	}
}

