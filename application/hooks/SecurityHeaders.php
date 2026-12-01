<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Header keamanan HTTP untuk setiap respons. */
class SecurityHeaders
{
	public function send()
	{
		if (PHP_SAPI === 'cli') {
			return;
		}
		$https = (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off')
			|| (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
		if (function_exists('header_remove')) {
			@header_remove('X-Powered-By');
		}
		@ini_set('expose_php', '0');
		@ini_set('session.cookie_httponly', '1');
		@ini_set('session.cookie_samesite', 'Lax');
		@ini_set('session.use_strict_mode', '1');
		@ini_set('session.use_only_cookies', '1');
		header('X-Frame-Options: SAMEORIGIN');
		header('X-Content-Type-Options: nosniff');
		header('Referrer-Policy: strict-origin-when-cross-origin');
		header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
		header('Cross-Origin-Opener-Policy: same-origin');
		header('X-Permitted-Cross-Domain-Policies: none');
		header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; object-src 'none'; form-action 'self'; frame-ancestors 'self'; base-uri 'self'");
		if ($https) {
			header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
		}
		// Halaman berisi data pribadi: jangan disimpan di cache peramban/proxy.
		header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
		header('Pragma: no-cache');
	}
}
