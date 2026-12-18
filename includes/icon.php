<?php
/**
 * The round button's icon: the built-in figure, or a site's own SVG uploaded
 * under Settings > Accessibility Options > Look.
 *
 * An uploaded SVG is never printed as uploaded. cltv_a11y_options_clean_icon()
 * reads it and keeps only shapes (from an allowlist of elements and
 * attributes) and stores those; cltv_a11y_options_icon_svg() then writes new
 * markup from them, escaping every value. Colors become currentColor, so the
 * icon takes the button's color like the built-in one. Nothing goes to the
 * Media Library, and WordPress's block on SVG uploads stays in place.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Largest SVG file accepted, in bytes. */
const CLTV_A11Y_OPTIONS_ICON_MAX_BYTES = 51200;

/**
 * The built-in figure, in the same stored form as a cleaned upload.
 *
 * @return array{viewBox: string, shapes: array}
 */
function cltv_a11y_options_default_icon() {
	return array(
		'viewBox' => '3.5 3.1 17 17',
		'shapes'  => array(
			array( 'circle', array( 'cx' => '12', 'cy' => '6.4', 'r' => '1.75', 'fill' => 'currentColor' ), array() ),
			array( 'path', array( 'd' => 'M6.3 9.3c1.9.55 3.8.85 5.7.85s3.8-.3 5.7-.85', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.7', 'stroke-linecap' => 'round' ), array() ),
			array( 'path', array( 'd' => 'M12 10.3v3.9M12 14.2l-2.5 4.4M12 14.2l2.5 4.4', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.8', 'stroke-linecap' => 'round', 'stroke-linejoin' => 'round' ), array() ),
		),
	);
}

/**
 * Elements kept from an uploaded SVG: shapes and groups only.
 */
function cltv_a11y_options_icon_elements() {
	return array( 'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon' );
}

/**
 * Attributes kept from an uploaded SVG: geometry and painting only. No ids,
 * classes, links, styles or event handlers.
 */
function cltv_a11y_options_icon_attributes() {
	return array(
		'd', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'width', 'height', 'x1', 'y1', 'x2', 'y2', 'points', 'transform',
		'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray',
		'fill-rule', 'clip-rule', 'opacity', 'fill-opacity', 'stroke-opacity',
	);
}

/**
 * One attribute value, made safe: colors become currentColor ("none" stays),
 * everything else keeps only the characters geometry needs.
 *
 * @param string $name  Attribute name.
 * @param string $value Attribute value.
 * @return string|null Null to drop the attribute.
 */
function cltv_a11y_options_icon_value( $name, $value ) {
	$value = trim( (string) $value );

	if ( '' === $value ) {
		return null;
	}

	if ( 'fill' === $name || 'stroke' === $name ) {
		return 'none' === strtolower( $value ) ? 'none' : 'currentColor';
	}

	if ( in_array( $name, array( 'stroke-linecap', 'stroke-linejoin', 'fill-rule', 'clip-rule' ), true ) ) {
		return preg_match( '/^[a-z-]{1,20}$/i', $value ) ? strtolower( $value ) : null;
	}

	if ( 'transform' === $name ) {
		return preg_match( '/^[a-zA-Z0-9.,()\s+\-eE]{1,300}$/', $value ) ? $value : null;
	}

	if ( 'd' === $name ) {
		return preg_match( '/^[MmZzLlHhVvCcSsQqTtAaEe0-9.,\s+\-]{1,20000}$/', $value ) ? $value : null;
	}

	// Numbers and lists of numbers (points, dasharray, lengths, opacity).
	return preg_match( '/^[0-9.,\s+\-eE%pxPX]{1,2000}$/', $value ) ? $value : null;
}

/**
 * Presentation properties written in a style attribute (as many design tools
 * export them), turned into plain attributes. Anything else in it is dropped.
 *
 * @param string $style The style attribute.
 * @return array Attribute name => value.
 */
function cltv_a11y_options_icon_style( $style ) {
	$found = array();

	foreach ( explode( ';', (string) $style ) as $declaration ) {
		$parts = explode( ':', $declaration, 2 );

		if ( 2 !== count( $parts ) ) {
			continue;
		}

		$name = strtolower( trim( $parts[0] ) );

		if ( in_array( $name, cltv_a11y_options_icon_attributes(), true ) ) {
			$found[ $name ] = trim( $parts[1] );
		}
	}

	return $found;
}

/**
 * The shapes under a node, cleaned. Unknown elements are dropped with
 * everything inside them.
 *
 * @param DOMNode $node  The parent.
 * @param int     $depth Nesting so far.
 * @param int     $count Shapes kept so far (shared).
 * @return array List of [element, attributes, children].
 */
function cltv_a11y_options_icon_shapes( $node, $depth, &$count ) {
	$shapes = array();

	if ( $depth > 8 ) {
		return $shapes;
	}

	foreach ( $node->childNodes as $child ) {
		if ( ! ( $child instanceof DOMElement ) || $count >= 300 ) {
			continue;
		}

		$tag = strtolower( $child->localName );

		if ( ! in_array( $tag, cltv_a11y_options_icon_elements(), true ) ) {
			continue;
		}

		// Attributes, then the style attribute's properties, which win as in CSS.
		$raw = array();

		foreach ( $child->attributes as $attribute ) {
			$raw[ strtolower( $attribute->localName ) ] = $attribute->value;
		}

		$raw = array_merge( $raw, cltv_a11y_options_icon_style( $child->getAttribute( 'style' ) ) );

		$attributes = array();

		foreach ( $raw as $name => $value ) {
			if ( ! in_array( $name, cltv_a11y_options_icon_attributes(), true ) ) {
				continue;
			}

			$clean = cltv_a11y_options_icon_value( $name, $value );

			if ( null !== $clean ) {
				$attributes[ $name ] = $clean;
			}
		}

		$children = 'g' === $tag ? cltv_a11y_options_icon_shapes( $child, $depth + 1, $count ) : array();

		if ( 'g' === $tag && ! $children ) {
			continue;
		}

		++$count;
		$shapes[] = array( $tag, $attributes, $children );
	}

	return $shapes;
}

/**
 * Reads an uploaded SVG and keeps only its shapes.
 *
 * @param string $svg The file's contents.
 * @return array|WP_Error The stored form (viewBox and shapes), or why it can't be used.
 */
function cltv_a11y_options_clean_icon( $svg ) {
	$svg = (string) $svg;

	if ( '' === trim( $svg ) || strlen( $svg ) > CLTV_A11Y_OPTIONS_ICON_MAX_BYTES ) {
		return new WP_Error( 'cltv_a11y_icon_size', 'The icon must be an SVG file of 50 KB or less.' );
	}

	// No DOCTYPE or entities: they can pull in other files.
	if ( preg_match( '/<!DOCTYPE|<!ENTITY/i', $svg ) ) {
		return new WP_Error( 'cltv_a11y_icon_doctype', 'That SVG has a DOCTYPE or entities, which aren\'t allowed. Export it again as plain SVG.' );
	}

	if ( ! class_exists( 'DOMDocument' ) ) {
		return new WP_Error( 'cltv_a11y_icon_dom', 'This server can\'t read SVG files (PHP\'s DOM extension is missing).' );
	}

	$previous = libxml_use_internal_errors( true );
	$document = new DOMDocument();
	$loaded   = $document->loadXML( $svg, LIBXML_NONET | LIBXML_COMPACT );
	libxml_clear_errors();
	libxml_use_internal_errors( $previous );

	$root = $loaded ? $document->documentElement : null;

	if ( ! $root || 'svg' !== strtolower( $root->localName ) ) {
		return new WP_Error( 'cltv_a11y_icon_type', 'That file isn\'t an SVG. Choose an .svg file.' );
	}

	// The drawing area: viewBox, else width and height.
	$view_box = trim( preg_replace( '/[\s,]+/', ' ', $root->getAttribute( 'viewBox' ) ) );

	if ( ! preg_match( '/^-?[\d.]+ -?[\d.]+ [\d.]+ [\d.]+$/', $view_box ) ) {
		$width    = (float) $root->getAttribute( 'width' );
		$height   = (float) $root->getAttribute( 'height' );
		$view_box = $width > 0 && $height > 0 ? '0 0 ' . $width . ' ' . $height : '';
	}

	if ( '' === $view_box ) {
		return new WP_Error( 'cltv_a11y_icon_viewbox', 'That SVG has no size (no viewBox, width or height). Export it again with a viewBox.' );
	}

	$count  = 0;
	$shapes = cltv_a11y_options_icon_shapes( $root, 0, $count );

	if ( ! $shapes ) {
		return new WP_Error( 'cltv_a11y_icon_empty', 'No shapes were found in that SVG (pictures, text and embedded images can\'t be used). Convert any text to outlines, and export it again.' );
	}

	return array(
		'viewBox' => $view_box,
		'shapes'  => $shapes,
	);
}

/**
 * The stored icon: the site's own, or the built-in figure.
 *
 * @return array{viewBox: string, shapes: array}
 */
function cltv_a11y_options_icon() {
	$icon = cltv_a11y_options_get()['icon'] ?? '';

	return is_array( $icon ) && ! empty( $icon['shapes'] ) && ! empty( $icon['viewBox'] ) ? $icon : cltv_a11y_options_default_icon();
}

/**
 * Whether the site uses its own icon.
 *
 * @return bool
 */
function cltv_a11y_options_has_custom_icon() {
	$icon = cltv_a11y_options_get()['icon'] ?? '';

	return is_array( $icon ) && ! empty( $icon['shapes'] );
}

/**
 * Markup for stored shapes, written fresh with every value escaped.
 *
 * @param array $shapes Stored shapes.
 * @return string
 */
function cltv_a11y_options_icon_markup( $shapes ) {
	$html = '';

	foreach ( (array) $shapes as $shape ) {
		if ( ! is_array( $shape ) || ! in_array( $shape[0] ?? '', cltv_a11y_options_icon_elements(), true ) ) {
			continue;
		}

		$html .= '<' . $shape[0];

		foreach ( (array) ( $shape[1] ?? array() ) as $name => $value ) {
			if ( in_array( $name, cltv_a11y_options_icon_attributes(), true ) ) {
				$html .= ' ' . $name . '="' . esc_attr( $value ) . '"';
			}
		}

		$html .= 'g' === $shape[0] ? '>' . cltv_a11y_options_icon_markup( $shape[2] ?? array() ) . '</g>' : '/>';
	}

	return $html;
}

/**
 * The icon as inline SVG, for the round button and the settings preview.
 * Decorative: the button carries its own label.
 *
 * @param int        $size Width and height in px.
 * @param array|null $icon A stored icon; the site's by default.
 * @return string
 */
function cltv_a11y_options_icon_svg( $size = 34, $icon = null ) {
	$icon = is_array( $icon ) ? $icon : cltv_a11y_options_icon();

	return sprintf(
		'<svg width="%1$d" height="%1$d" viewBox="%2$s" fill="currentColor" aria-hidden="true" focusable="false">%3$s</svg>',
		absint( $size ),
		esc_attr( $icon['viewBox'] ),
		cltv_a11y_options_icon_markup( $icon['shapes'] )
	);
}

/**
 * Handles an icon sent with the settings form, from cltv_a11y_options_sanitize().
 *
 * @param array $input    Submitted settings.
 * @param mixed $previous The icon saved before.
 * @return mixed The icon to save ('' for the built-in one).
 */
function cltv_a11y_options_sanitize_icon( $input, $previous ) {
	if ( ! empty( $input['icon_default'] ) ) {
		return '';
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- options.php has checked the settings nonce.
	$file = isset( $_FILES['cltv_a11y_icon'] ) && is_array( $_FILES['cltv_a11y_icon'] ) ? $_FILES['cltv_a11y_icon'] : null;

	if ( ! $file || UPLOAD_ERR_NO_FILE === (int) $file['error'] ) {
		return $previous;
	}

	$name = isset( $file['name'] ) ? sanitize_file_name( (string) $file['name'] ) : '';

	if ( UPLOAD_ERR_OK !== (int) $file['error'] || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
		$error = new WP_Error( 'cltv_a11y_icon_upload', 'The icon didn\'t upload. Try again with an SVG file of 50 KB or less.' );
	} elseif ( ! preg_match( '/\.svg$/i', $name ) ) {
		$error = new WP_Error( 'cltv_a11y_icon_type', 'The icon must be an .svg file.' );
	} elseif ( (int) $file['size'] > CLTV_A11Y_OPTIONS_ICON_MAX_BYTES ) {
		$error = new WP_Error( 'cltv_a11y_icon_size', 'The icon must be an SVG file of 50 KB or less.' );
	} else {
		$icon  = cltv_a11y_options_clean_icon( (string) file_get_contents( $file['tmp_name'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$error = is_wp_error( $icon ) ? $icon : null;

		if ( ! $error ) {
			return $icon;
		}
	}

	add_settings_error( CLTV_A11Y_OPTIONS_OPTION, $error->get_error_code(), $error->get_error_message() . ' The previous icon was kept.' );

	return $previous;
}
