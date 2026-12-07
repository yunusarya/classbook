<?php
defined('BASEPATH') OR exit('No direct script access allowed');
// Pengaturan basis data dibaca dari application/config/local.php
$cb_local_file = APPPATH.'config/local.php';
$cb_local = is_file($cb_local_file) ? (array) include $cb_local_file : array();
$cb_db = isset($cb_local['db']) ? (array) $cb_local['db'] : array();

$active_group = 'default';
$query_builder = TRUE;

$db['default'] = array(
	'dsn'      => '',
	'hostname' => isset($cb_db['hostname']) ? $cb_db['hostname'] : 'localhost',
	'username' => isset($cb_db['username']) ? $cb_db['username'] : '',
	'password' => isset($cb_db['password']) ? $cb_db['password'] : '',
	'database' => isset($cb_db['database']) ? $cb_db['database'] : '',
	'port'     => isset($cb_db['port']) ? (int) $cb_db['port'] : 3306,
	'dbdriver' => 'mysqli',
	'dbprefix' => '',
	'pconnect' => FALSE,
	'db_debug' => FALSE, // kesalahan dicatat di log, tidak pernah ditampilkan ke pengunjung
	'cache_on' => FALSE,
	'cachedir' => '',
	'char_set' => 'utf8mb4',
	'dbcollat' => 'utf8mb4_unicode_ci',
	'swap_pre' => '',
	'encrypt'  => FALSE,
	'compress' => FALSE,
	'stricton' => TRUE,
	'failover' => array(),
	'save_queries' => FALSE
);
