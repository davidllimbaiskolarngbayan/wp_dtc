<?php
/**
 * Restrict WordPress login and admin access to approved client IP addresses.
 */

function dtc_login_access_allowed_ips() {
	return array(
		'112.198.226.59',
		'112.206.71.165',
		'128.77.24.192',
		'167.232.235.15',
		'112.206.97.57',
		'152.32.98.144',
		'110.235.183.41',
		'136.226.235.16',
		'152.32.98.171',
	);
}

function dtc_login_access_normalize_ip( $value ) {
	$value = trim( (string) $value );

	if ( filter_var( $value, FILTER_VALIDATE_IP ) ) {
		return $value;
	}

	if ( preg_match( '/^\[([^\]]+)\](?::\d+)?$/', $value, $matches ) ) {
		return filter_var( $matches[1], FILTER_VALIDATE_IP ) ? $matches[1] : '';
	}

	if ( preg_match( '/^([0-9.]+):\d+$/', $value, $matches ) ) {
		return filter_var( $matches[1], FILTER_VALIDATE_IP ) ? $matches[1] : '';
	}

	return '';
}

function dtc_login_access_client_ip() {
	$forwarded_for = isset( $_SERVER['HTTP_X_FORWARDED_FOR'] )
		? trim( (string) $_SERVER['HTTP_X_FORWARDED_FOR'] )
		: '';

	if ( $forwarded_for !== '' ) {
		$forwarded_ips = explode( ',', $forwarded_for );
		return dtc_login_access_normalize_ip( end( $forwarded_ips ) );
	}

	$remote_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? trim( (string) $_SERVER['REMOTE_ADDR'] ) : '';
	return dtc_login_access_normalize_ip( $remote_ip );
}

function dtc_login_access_is_allowed() {
	return in_array( dtc_login_access_client_ip(), dtc_login_access_allowed_ips(), true );
}

function dtc_login_access_request_path() {
	$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
	$request_path = parse_url( $request_uri, PHP_URL_PATH );
	return is_string( $request_path ) ? $request_path : '/';
}

function dtc_login_access_hide_default_login() {
	$request_path = dtc_login_access_request_path();

	if ( $request_path === '/wp-login.php' ) {
		wp_die( 'Not found.', '', array( 'response' => 404 ) );
	}

	if ( $request_path === '/dtc_login_1223' && ! dtc_login_access_is_allowed() ) {
		status_header( 403 );
		nocache_headers();
		wp_die( 'Access to this page is not allowed from your IP address.', 'Forbidden', array( 'response' => 403 ) );
	}
}
add_action( 'muplugins_loaded', 'dtc_login_access_hide_default_login', 0 );

function dtc_login_access_require_allowed_ip() {
	$script = isset( $_SERVER['PHP_SELF'] ) ? basename( (string) $_SERVER['PHP_SELF'] ) : '';
	$is_public_endpoint = in_array( $script, array( 'admin-ajax.php', 'admin-post.php' ), true )
		&& ! is_user_logged_in();

	if ( $is_public_endpoint || dtc_login_access_is_allowed() ) {
		return;
	}

	status_header( 403 );
	nocache_headers();
	wp_die( 'Access to this page is not allowed from your IP address.', 'Forbidden', array( 'response' => 403 ) );
}
add_action( 'admin_init', 'dtc_login_access_require_allowed_ip', 1 );

function dtc_login_access_login_url( $login_url ) {
	return str_replace( '/wp-login.php', '/dtc_login_1223', $login_url );
}
add_filter( 'login_url', 'dtc_login_access_login_url', 10, 1 );

function dtc_login_access_site_url( $url, $path ) {
	if ( is_string( $path ) && preg_match( '~(?:^|/)wp-login\.php(?:[?]|$)~', $path ) ) {
		return str_replace( '/wp-login.php', '/dtc_login_1223', $url );
	}

	return $url;
}
add_filter( 'site_url', 'dtc_login_access_site_url', 10, 2 );
add_filter( 'network_site_url', 'dtc_login_access_site_url', 10, 2 );
