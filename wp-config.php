<?php
// Behind a TLS-terminating proxy (Azure App Service) PHP sees plain HTTP; trust the forwarded
// scheme so is_ssl() is true and WordPress does not redirect-loop to WP_HOME.
if ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && 'https' === strtolower( explode( ',', $_SERVER['HTTP_X_FORWARDED_PROTO'] )[0] ) ) {
	$_SERVER['HTTPS'] = 'on';
}

require_once __DIR__ . '/wp-config.common.php';

$env = dtc_get_optional_env( 'APP_ENV' );

if ( null === $env ) {
	$env = file_exists( __DIR__ . '/wp-config.local.php' ) ? 'local' : 'production';
}

if ( ! in_array( $env, array( 'production', 'local' ), true ) ) {
	throw new RuntimeException( sprintf( 'Invalid APP_ENV "%s". Expected "production" or "local".', $env ) );
}

require_once __DIR__ . "/wp-config.{$env}.php";

/** Disable the theme and plugin editor in the WordPress admin. */
define( 'DISALLOW_FILE_EDIT', true );

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
