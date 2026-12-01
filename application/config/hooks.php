<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Header keamanan dikirim sedini mungkin, sehingga berlaku juga untuk halaman error/404.
$hook['pre_system'][] = array(
	'class'    => 'SecurityHeaders',
	'function' => 'send',
	'filename' => 'SecurityHeaders.php',
	'filepath' => 'hooks',
);
