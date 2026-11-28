<?php
/**
 * Plugin Name: Image Tools
 * Description: Inline small SVG placeholders as data URIs.
 * Version: 1.2.0
 */
function image_tools_placeholder_uri( $width, $height ) {
	$w   = absint( $width );
	$h   = absint( $height );
	$svg = sprintf( '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d"><rect width="100%%" height="100%%" fill="#eee"/></svg>', $w, $h );
	return 'data:image/svg+xml;base64,' . base64_encode( $svg );
}
add_shortcode( 'placeholder', function ( $atts ) {
	$a = shortcode_atts( array( 'w' => 300, 'h' => 200 ), $atts );
	return '<img src="' . esc_attr( image_tools_placeholder_uri( $a['w'], $a['h'] ) ) . '" alt="">';
} );
