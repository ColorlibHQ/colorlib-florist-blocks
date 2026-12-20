<?php
/** Editable sections. The front-end controls read the saved block text. */
defined( 'ABSPATH' ) || exit;

function colorlib_florist_interactions() {
	wp_enqueue_script( 'colorlib-florist-experience', get_parent_theme_file_uri( 'assets/experience.js' ), array(), COLORLIB_FLORIST_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_localize_script( 'colorlib-florist-experience', 'colorlibLabels', array(
		'size' => __( 'Tire size', 'colorlib-florist' ), 'ingredients' => __( 'Ingredients', 'colorlib-florist' ),
		'previous' => __( 'Previous photo', 'colorlib-florist' ), 'next' => __( 'Next photo', 'colorlib-florist' ),
		'more' => __( 'Next story', 'colorlib-florist' ), 'all' => __( 'All', 'colorlib-florist' ), 'max' => __( 'Maximum price', 'colorlib-florist' ),
		'filter' => __( 'Filter choices', 'colorlib-florist' ), 'find' => __( 'Search by name', 'colorlib-florist' ),
		'empty' => __( 'No matches. Change the price or filter.', 'colorlib-florist' ), 'reset' => __( 'Reset', 'colorlib-florist' ),
		'quantity' => __( 'Quantity', 'colorlib-florist' ), 'total' => __( 'Estimated total', 'colorlib-florist' ),
		'check' => __( 'Check quantities', 'colorlib-florist' ), 'print' => __( 'Print', 'colorlib-florist' ), 'vehicle' => __( 'Vehicle year, make and model', 'colorlib-florist' ),
		'first' => __( 'First laptop', 'colorlib-florist' ), 'second' => __( 'Second laptop', 'colorlib-florist' ), 'difference' => __( 'Price difference', 'colorlib-florist' ),
		'shopping' => __( 'Shopping list', 'colorlib-florist' ), 'servings' => __( 'Servings', 'colorlib-florist' ), 'add' => __( 'Add to plan', 'colorlib-florist' ),
		'choose' => __( 'Choose a dish to start your list.', 'colorlib-florist' ), 'done' => __( 'completed', 'colorlib-florist' ),
		'deliveries' => __( 'Deliveries per month', 'colorlib-florist' ), 'monthly' => __( 'Monthly estimate', 'colorlib-florist' ),
		'cost' => __( 'Example prices in USD. Confirm the final cost before ordering.', 'colorlib-florist' ),
		'preview' => __( 'Local preview. Nothing was sent.', 'colorlib-florist' ), 'close' => __( 'Close photo', 'colorlib-florist' ),
	) );
}
add_action( 'wp_enqueue_scripts', 'colorlib_florist_interactions' );

function colorlib_florist_notes( $site, $level ) {
	$lib = colorlib_florist_library()[ $site['key'] ];
	$parts = '';
	foreach ( $lib['notes'] as $i => $note ) {
		$pic = $lib['editorial'][ $i ];
		$parts .= colorlib_florist_starter_group( 'cx-note', colorlib_florist_starter_image( $pic ) .
			colorlib_florist_starter_text( $note[0], $level + 1 ) . colorlib_florist_starter_text( $note[1] ) );
	}
	return colorlib_florist_starter_group( 'cx-band cx-journal', colorlib_florist_starter_text( $lib['journal'], $level ) . colorlib_florist_starter_group( 'cx-trio', $parts ) );
}

function colorlib_florist_dishes( $site, $level ) {
	$results = '';
	foreach ( colorlib_florist_library()[ $site['key'] ]['records'] as $record ) {
		$lines = '';
		foreach ( $record[3] as $ingredient ) {
			$lines .= colorlib_florist_starter_text( $ingredient, 0, 'cx-ingredient' );
		}
		$steps = '';
		foreach ( $record[4] as $i => $step ) {
			$steps .= colorlib_florist_starter_text( ( $i + 1 ) . '. ' . $step );
		}
		$results .= colorlib_florist_starter_group( 'cx-dish', colorlib_florist_starter_image( $record[0] ) .
			colorlib_florist_starter_group( 'cx-method', colorlib_florist_starter_text( $record[1], $level ) .
			colorlib_florist_starter_text( $record[2], 0, 'cl-label' ) .
			colorlib_florist_starter_text( __( 'Ingredients for two', 'colorlib-florist' ), $level + 1 ) . $lines .
			colorlib_florist_starter_text( __( 'Method', 'colorlib-florist' ), $level + 1 ) . $steps ) );
	}
	return $results;
}

function colorlib_florist_tool_panel( $site, $level ) {
	$key = $site['key'];
	$lib = colorlib_florist_library()[ $key ];
	$mode = 'pick';
	if ( in_array( $key, array( 'florist', 'plants', 'books' ), true ) ) {
		$mode = 'filter';
	} elseif ( 'electronics' === $key ) {
		$mode = 'compare';
	} elseif ( 'kitchen' === $key ) {
		$mode = 'meal';
	} elseif ( 'weddings' === $key ) {
		$mode = 'estimate';
	}
	$rows = '';
	foreach ( $lib['records'] as $i => $r ) {
		$copy = colorlib_florist_starter_text( $r[1], $level + 1, 'cx-name' );
		$copy .= colorlib_florist_starter_text( $r[2], 0, 'cx-summary' );
		if ( 'meal' === $mode ) {
			foreach ( $r[3] as $ingredient ) {
				$copy .= colorlib_florist_starter_text( $ingredient, 0, 'cx-ingredient' );
			}
		} else {
			if ( isset( $r[4] ) && $r[4] !== $r[2] ) {
				$copy .= colorlib_florist_starter_text( $r[4], 0, 'cx-genre' );
			}
			$copy .= colorlib_florist_starter_text( $r[3], 0, 'cx-price' );
			if ( 'estimate' !== $mode ) {
				$copy .= colorlib_florist_starter_link( $site['cta'], '#cl-action' );
			}
		}
		$rows .= colorlib_florist_starter_group( 'cx-option', colorlib_florist_starter_image( $r[0] ) . colorlib_florist_starter_group( 'cx-spec', $copy ) );
	}
	$head = colorlib_florist_starter_text( $lib['label'], 0, 'cl-label' ) . colorlib_florist_starter_text( $lib['tool'], $level );
	if ( 'meal' === $mode ) {
		$head .= colorlib_florist_starter_text( __( 'Choose dishes and adjust the portions. Your shopping list stays in this browser.', 'colorlib-florist' ) );
	}
	$html = colorlib_florist_starter_group( 'cx-tool cx-' . $mode, $head . colorlib_florist_starter_group( 'cx-options', $rows ) .
		( 'estimate' === $mode ? colorlib_florist_starter_link( $site['cta'], '#cl-action' ) : '' ) );
	if ( 'florist' === $key ) {
		$list = '';
		foreach ( array( array( __( 'Bedside vase', 'colorlib-florist' ), '$28' ), array( __( 'Kitchen table', 'colorlib-florist' ), '$48' ), array( __( 'Reception desk', 'colorlib-florist' ), '$76' ) ) as $entry ) {
			$list .= colorlib_florist_starter_group( 'cl-line', colorlib_florist_starter_text( $entry[0], $level + 1 ) . colorlib_florist_starter_text( $entry[1], 0, 'cx-price' ) );
		}
		$html .= colorlib_florist_starter_group( 'cx-tool cx-repeat', colorlib_florist_starter_text( __( 'Regular deliveries', 'colorlib-florist' ), 2 ) . $list . colorlib_florist_starter_link( $site['cta'], '#cl-action' ) );
	}
	return $html;
}

function colorlib_florist_experience( $site, $role, $class, $button, $level ) {
	$key = $site['key'];
	$lib = colorlib_florist_library()[ $key ];
	$labels = colorlib_florist_starter_labels();
	$catalog = colorlib_florist_starter_link( $labels['catalog'], '#cl-catalog' );
	$tool = colorlib_florist_starter_link( $lib['tool'], '#cl-tool' );
	$guide = colorlib_florist_starter_link( $site['pages']['guide']['title'], '#cl-guide' );
	$story = colorlib_florist_starter_link( $labels['story'], '#cl-story' );
	$brand = colorlib_florist_starter_group( 'cl-brand', '<!-- wp:site-logo {"width":48,"shouldSyncIcon":false} /--><!-- wp:site-title {"level":0} /-->' );
	$call = '';
	if ( ! empty( $site['phone'] ) && preg_match( '/[0-9]/', $site['phone'] ) ) {
		$number = preg_replace( '/[^0-9+]/', '', $site['phone'] );
		$call = '<!-- wp:paragraph {"className":"cl-call"} --><p class="cl-call"><a href="tel:' . esc_attr( $number ) . '">' . esc_html( $site['phone'] ) . '</a></p><!-- /wp:paragraph -->';
	}
	$hours = empty( $site['hours'] ) ? '' : colorlib_florist_starter_text( $site['hours'] );
	if ( 'header' === $role ) {
		$small = $hours ?: colorlib_florist_starter_text( $lib['label'] );
		$top = colorlib_florist_starter_group( 'cx-utility', $small . ( $call ?: $guide ) );
		$bar = colorlib_florist_starter_group( 'cx-nav', $brand . '<!-- wp:navigation {"overlayMenu":"mobile"} /-->' . $button );
		return colorlib_florist_starter_group( $class, $top . $bar, '', true );
	}
	if ( 'footer' === $role ) {
		return colorlib_florist_starter_group( $class, colorlib_florist_starter_group( 'cx-foot-brand', $brand . colorlib_florist_starter_text( $lib['label'] ) ) .
			colorlib_florist_starter_group( 'cx-foot-links', $catalog . $story . $tool . $guide ) .
			colorlib_florist_starter_group( 'cx-foot-action', $hours . $button ), '', true );
	}
	if ( 'tool' === $role ) {
		return colorlib_florist_starter_group( $class, colorlib_florist_tool_panel( $site, $level ), 'cl-tool', true );
	}
	$images = '';
	foreach ( $lib['slides'] as $i => $img ) {
		$images .= colorlib_florist_starter_image( 0 === $i && ! in_array( $key, array( 'roofing', 'books' ), true ) ? $site['photos'][0] : $img );
	}
	$headline = colorlib_florist_starter_text( $site['headline'], 1 );
	foreach ( array( 'in bloom.', 'Dedicated advocacy.', 'for every day' ) as $phrase ) {
		$headline = str_replace( $phrase, '<em>' . $phrase . '</em>', $headline );
	}
	$copy = colorlib_florist_starter_text( $lib['label'], 0, 'cl-label' ) . $headline . colorlib_florist_starter_text( $site['summary'], 0, 'cx-lead' );
	$copy .= colorlib_florist_starter_group( 'cx-actions', $tool . $catalog );
	$hero = colorlib_florist_starter_group( 'cl-hero cx-hero', colorlib_florist_starter_group( 'cx-slides', $images ) .
		colorlib_florist_starter_group( 'cl-copy', $copy ) . ( isset( $lib['cover'] ) ? colorlib_florist_starter_group( 'cx-cover', colorlib_florist_starter_image( $lib['cover'] ) ) : '' ) );
	$benefits = '';
	foreach ( $lib['facts'] as $i => $fact ) {
		$benefits .= colorlib_florist_starter_group( 'cx-benefit', colorlib_florist_starter_text( $fact[0], 0, 'cx-fact' ) . colorlib_florist_starter_text( $fact[1] ) );
	}
	$benefits = colorlib_florist_starter_group( 'cx-benefits', $benefits );
	$quick = colorlib_florist_starter_group( 'cx-quick', $catalog . $guide . $button );
	if ( in_array( $key, array( 'garage','tires','detailing','locksmith' ), true ) ) {
		$quick = colorlib_florist_starter_group( 'cx-quick cx-book', colorlib_florist_starter_text( $lib['promo'] ) . $tool . $button );
	}
	$cards = colorlib_florist_starter_group( 'cl-panel cx-collection', colorlib_florist_starter_text( $lib['title'], 2 ) . colorlib_florist_starter_cards( $site, 3 ) . $catalog );
	$about = colorlib_florist_starter_group( 'cl-feature cx-about', colorlib_florist_starter_image( $site['photos'][4] ) . colorlib_florist_starter_group( 'cl-copy',
		colorlib_florist_starter_text( $labels['story'], 0, 'cl-label' ) . colorlib_florist_starter_text( $site['heading'], 2 ) . colorlib_florist_starter_text( $site['body'] ) . $story ) );
	$gallery = '';
	foreach ( $lib['gallery'] as $pic ) {
		$gallery .= colorlib_florist_starter_group( 'cx-tile', colorlib_florist_starter_image( $pic ) . ( $pic[1] ? colorlib_florist_starter_text( $pic[1] ) : '' ) );
	}
	$album_title = array( 'florist' => __( 'Studio gallery', 'colorlib-florist' ), 'plants' => __( 'Plant gallery', 'colorlib-florist' ), 'kitchen' => __( 'Recipe gallery', 'colorlib-florist' ), 'electronics' => __( 'Browse accessories', 'colorlib-florist' ), 'books' => __( 'Cover gallery', 'colorlib-florist' ) );
	$gallery = colorlib_florist_starter_group( 'cx-band cx-album', colorlib_florist_starter_text( $album_title[ $key ] ?? $lib['album'], 2 ) . colorlib_florist_starter_group( 'cx-pics', $gallery ) . $tool );
	$shelf = '';
	if ( in_array( $key, array( 'books', 'florist', 'plants', 'electronics', 'kitchen' ), true ) ) {
		$stock = '';
		foreach ( $lib['records'] as $i => $item ) {
			$tag = $item[4] ?? $item[2];
			$price = 'kitchen' === $key ? '' : colorlib_florist_starter_text( $item[3], 0, 'cx-price' );
			if ( in_array( $key, array( 'electronics', 'kitchen' ), true ) ) {
				$tag = $item[2];
			}
			$stock .= colorlib_florist_starter_group( 'cx-stock', colorlib_florist_starter_image( $item[0] ) .
				colorlib_florist_starter_text( $item[1], 3, 'cx-name' ) . colorlib_florist_starter_text( $tag, 0, 'cx-genre' ) . $price .
				colorlib_florist_starter_link( 'kitchen' === $key ? $labels['catalog'] : $lib['tool'], 'kitchen' === $key ? '#cl-catalog' : '#cl-tool' ) );
		}
		$shelf = colorlib_florist_starter_group( 'cx-band cx-shelf', colorlib_florist_starter_text( $lib['album'], 2 ) . colorlib_florist_starter_group( 'cx-goods', $stock ) );
	}
	$fees = '';
	if ( isset( $lib['packages'] ) ) {
		$plans = '';
		foreach ( $lib['packages'] as $plan ) {
			$plans .= colorlib_florist_starter_group( 'cx-plan', colorlib_florist_starter_text( $plan[0], 3, 'cx-name' ) . colorlib_florist_starter_text( $plan[1], 0, 'cx-count' ) . colorlib_florist_starter_text( $plan[2] ) . $button );
		}
		$fees = colorlib_florist_starter_group( 'cx-band cx-fees', colorlib_florist_starter_text( __( 'Sample pricing', 'colorlib-florist' ), 2 ) . colorlib_florist_starter_group( 'cx-plans', $plans ) );
	}
	$review = colorlib_florist_starter_group( 'cx-review', colorlib_florist_starter_text( __( 'Sample review', 'colorlib-florist' ), 0, 'cl-label' ) .
		colorlib_florist_starter_text( '“' . $lib['quote'] . '”', 0, 'cx-quote' ) . colorlib_florist_starter_text( $lib['by'] ) );
	$promo = colorlib_florist_starter_group( 'cx-promo', colorlib_florist_starter_image( $lib['feature'] ) . colorlib_florist_starter_group( 'cl-copy',
		colorlib_florist_starter_text( $lib['promo'], 2 ) . colorlib_florist_starter_text( $site['summary'] ) . $button ) );
	$stats = '';
	if ( isset( $lib['stats'] ) ) {
		foreach ( $lib['stats'] as $pair ) {
			$stats .= colorlib_florist_starter_group( 'cx-metric', colorlib_florist_starter_text( $pair[0], 0, 'cx-count' ) . colorlib_florist_starter_text( $pair[1] ) );
		}
		$stats = colorlib_florist_starter_group( 'cx-stats', colorlib_florist_starter_text( __( 'Sample figures', 'colorlib-florist' ), 0, 'cl-label' ) . $stats );
	}
	$notes = colorlib_florist_notes( $site, 2 );
	$brief = colorlib_florist_guides()[ $key ];
	$preview = '';
	foreach ( $brief['rows'] as $row ) {
		$preview .= colorlib_florist_starter_group( 'cx-brief', colorlib_florist_starter_text( $row[0], 3 ) . colorlib_florist_starter_text( $row[1] ) );
	}
	$preview = colorlib_florist_starter_group( 'cx-band cx-guide', colorlib_florist_starter_text( $brief['headline'], 2 ) . colorlib_florist_starter_group( 'cx-trio', $preview ) . $guide );
	if ( ! empty( $site['one_page'] ) ) {
		return colorlib_florist_starter_group( $class, $hero . $quick . $benefits . $gallery . $stats . $review, 'cl-front', true );
	}
	$intake = '';
	if ( in_array( $key, array( 'garage','tires','detailing','firm','roofing','locksmith','plumber' ), true ) ) {
		$intake = colorlib_florist_starter_group( 'cx-intake', colorlib_florist_starter_group( 'cl-copy', colorlib_florist_starter_text( $site['cta'], 2 ) .
			colorlib_florist_starter_text( $labels['notice'] ) . $button . ( in_array( $key, array( 'garage', 'locksmith', 'detailing' ), true ) ? colorlib_florist_starter_image( $lib['feature'] ) : '' ) ) . colorlib_florist_starter_group( 'cl-form', '<!-- wp:shortcode -->' . $labels['form'] . '<!-- /wp:shortcode -->' ) );
	}
	switch ( $key ) {
		case 'florist':
		case 'plants':
			$home = $benefits . $cards . $about . $shelf . $promo . $notes . $review . $preview . $gallery;
			break;
		case 'weddings':
			$home = $benefits . $gallery . $about . $cards . $preview . $review . $notes . $promo;
			break;
		case 'garage':
		case 'tires':
			$home = $quick . $cards . $about . $stats . $intake . $review . $notes . $preview . $gallery;
			break;
		case 'detailing':
			$home = $quick . $gallery . $cards . $benefits . $about . $preview . $review . $notes . $intake;
			break;
		case 'firm':
			$home = $about . $cards . $intake . $benefits . $gallery . $review . $notes . $preview . $promo;
			break;
		case 'locksmith':
			$home = $quick . $cards . $about . $stats . $gallery . $preview . $review . $notes . $intake;
			break;
		case 'plumber':
			$home = $about . $cards . $benefits . $stats . $gallery . $intake . $review . $notes . $preview;
			break;
		case 'roofing':
			$home = $quick . $intake . $stats . $cards . $gallery . $review . $notes . $fees . $about . $preview;
			break;
		case 'kitchen':
			$home = $quick . $promo . $shelf . $notes . $preview . $review . $about . $gallery;
			break;
		default:
			$home = $quick . $cards . $about . $shelf . $preview . $benefits . $notes . $review . $gallery;
	}
	return colorlib_florist_starter_group( $class, $hero . $home, 'cl-front', true );
}
