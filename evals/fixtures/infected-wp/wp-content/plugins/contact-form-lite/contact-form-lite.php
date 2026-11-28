<?php
/**
 * Plugin Name: Contact Form Lite
 * Version: 2.0.1
 */
add_action( 'admin_post_nopriv_cfl_send', 'cfl_send' );
add_action( 'admin_post_cfl_send', 'cfl_send' );
function cfl_send() {
	check_admin_referer( 'cfl_send' );
	$name  = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	wp_mail( get_option( 'admin_email' ), 'Заявка с сайта', "Имя: $name\nEmail: $email" );
	wp_safe_redirect( home_url( '/spasibo/' ) );
	exit;
}
