<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
 * Semua rute ditulis eksplisit dan dibatasi metode HTTP-nya.
 * Metode lain (PUT/DELETE/PATCH/dst.) otomatis menghasilkan 404.
 */
$route['default_controller'] = 'home';
$route['404_override'] = '';
$route['translate_uri_dashes'] = FALSE;

// Pemasangan awal: rute hanya ada selama writable/install.lock belum dibuat
if (!is_file(WRITEPATH . 'install.lock')) {
	$route['install']['get']  = 'install/index';
	$route['install']['post'] = 'install/index';
}

$route['login']['get']    = 'auth/login';
$route['login']['post']   = 'auth/login';
$route['register']['get']  = 'auth/register';
$route['register']['post'] = 'auth/register';
$route['logout']['post']  = 'auth/logout';

// Taruna
$route['taruna']['get']        = 'taruna/search/index';
$route['taruna/book']['get']   = 'taruna/book/form';
$route['taruna/book']['post']  = 'taruna/book/form';
$route['taruna/lecturers']['get'] = 'taruna/lecturers/search';
$route['taruna/my']['get']     = 'taruna/my/index';
$route['taruna/my']['post']    = 'taruna/my/index';
$route['taruna/attendance']['get']  = 'taruna/attendance/index';
$route['taruna/attendance']['post'] = 'taruna/attendance/index';
$route['taruna/schedule']['get'] = 'taruna/schedule/index';
$route['taruna/ticket/([a-zA-Z0-9]+)']['get'] = 'taruna/ticket/show/$1';
$route['taruna/report']['get']  = 'taruna/report/index';
$route['taruna/report']['post'] = 'taruna/report/index';
$route['taruna/profile']['get']  = 'taruna/profile/index';
$route['taruna/profile']['post'] = 'taruna/profile/index';

// Admin
$route['admin/login']['get']   = 'admin/auth/login';
$route['admin/login']['post']  = 'admin/auth/login';
$route['admin/logout']['post'] = 'admin/auth/logout';
$route['sso']['get'] = 'sso/admin';
$route['admin']['get'] = 'admin/dashboard/index';
foreach (array(
	'bookings'     => 'bookings/index',
	'booking_form' => 'bookings/form',
	'rooms'        => 'rooms/index',
	'room_assets'  => 'room_assets/index',
	'damage_reports' => 'damage/index',
	'asset_sync'   => 'asset_sync/index',
	'buildings'    => 'buildings/index',
	'lecturers'    => 'lecturers/index',
	'attendance'   => 'attendance/index',
	'taruna'       => 'taruna/index',
	'taruna_form'  => 'taruna/form',
	'programs'     => 'programs/index',
	'fields'       => 'fields/index',
	'settings'     => 'settings/index',
	'admins'       => 'admins/index',
	'dashboard'    => 'dashboard/index',
) as $uri => $target) {
	$route['admin/' . $uri]['get']  = 'admin/' . $target;
	$route['admin/' . $uri]['post'] = 'admin/' . $target;
}
$route['admin/schedule']['get'] = 'admin/schedule/index';
$route['admin/reports']['get']  = 'admin/reports/index';
$route['admin/attendance_recap']['get'] = 'admin/attendance/recap';
$route['admin/attendance_print']['get'] = 'admin/attendance/recap_print';
$route['admin/reports/print']['get'] = 'admin/reports/print_report';
