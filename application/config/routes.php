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
$route['lupa-password']['get']  = 'auth/forgot';
$route['lupa-password']['post'] = 'auth/forgot';
$route['reset-password/([a-f0-9]{64})']['get']  = 'auth/reset/$1';
$route['reset-password/([a-f0-9]{64})']['post'] = 'auth/reset/$1';

// Taruna
$route['taruna']['get']        = 'taruna/search/index';
$route['taruna/book']['get']   = 'taruna/book/form';
$route['taruna/book']['post']  = 'taruna/book/form';
$route['taruna/lecturers']['get'] = 'taruna/lecturers/search';
$route['taruna/my']['get']     = 'taruna/my/index';
$route['taruna/my']['post']    = 'taruna/my/index';
$route['taruna/detail']['get'] = 'taruna/detail/index';
$route['dosen/detail']['get']  = 'dosen/detail/index';
$route['taruna/loan']['get']  = 'taruna/loan/index';
$route['taruna/loan']['post'] = 'taruna/loan/index';
$route['taruna/room']['get']  = 'taruna/room/index';
$route['taruna/room']['post'] = 'taruna/room/index';
$route['taruna/attendance']['get']  = 'taruna/attendance/index';
$route['taruna/attendance']['post'] = 'taruna/attendance/index';
$route['taruna/schedule']['get'] = 'taruna/schedule/index';
$route['taruna/ticket/([a-zA-Z0-9]+)']['get'] = 'taruna/ticket/show/$1';
$route['taruna/report']['get']  = 'taruna/report/index';
$route['taruna/report']['post'] = 'taruna/report/index';
$route['taruna/profile']['get']  = 'taruna/profile/index';
$route['taruna/profile']['post'] = 'taruna/profile/index';

// Dosen (akses lihat-saja + profil sendiri)
$route['dosen/login']['get']      = 'dosen/auth/login';
$route['dosen/login']['post']     = 'dosen/auth/login';
$route['dosen/logout']['post']    = 'dosen/auth/logout';
$route['dosen']['get']            = 'dosen/dashboard/index';
$route['dosen/schedule']['get']   = 'dosen/schedule/index';
$route['dosen/teaching']['get']   = 'dosen/teaching/index';
$route['dosen/history']['get']    = 'dosen/history/index';
$route['dosen/profile']['get']    = 'dosen/profile/index';
$route['dosen/profile']['post']   = 'dosen/profile/index';

// Admin
$route['admin/login']['get']   = 'admin/auth/login';
$route['admin/login']['post']  = 'admin/auth/login';
$route['admin/lookup/taruna']['get']    = 'admin/lookup/taruna';
$route['admin/lookup/lecturers']['get'] = 'admin/lookup/lecturers';
$route['admin/wa']['get']      = 'admin/wa/index';
$route['admin/wa']['post']     = 'admin/wa/index';
$route['admin/staf']['get']    = 'admin/auth/staf';
$route['admin/staf']['post']   = 'admin/auth/staf';
$route['admin/logout']['post'] = 'admin/auth/logout';
$route['sso']['get'] = 'sso/admin';
$route['exit-admin']['post'] = 'auth/exit_impersonation';
$route['admin']['get'] = 'admin/dashboard/index';
foreach (array(
	'bookings'     => 'bookings/index',
	'booking_form' => 'bookings/form',
	'booking_room' => 'bookings/room',
	'booking_detail' => 'bookings/detail',
	'rooms'        => 'rooms/index',
	'room_assets'  => 'room_assets/index',
	'damage_reports' => 'damage/index',
	'loans'        => 'loans/index',
	'damage_dashboard' => 'damage/dash',
	'loan_dashboard' => 'loans/dash',
	'exams'        => 'exams/index',
	'exam_form'    => 'exams/form',
	'exam_report'  => 'exams/report',
	'exam_dashboard' => 'exams/dash',
	'meetings'     => 'meetings/index',
	'meeting_form' => 'meetings/form',
	'meeting_detail' => 'meetings/detail',
	'loan_items'   => 'loans/items',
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
