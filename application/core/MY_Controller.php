<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Dasar semua controller: tampilan, pembatasan laju, dan pemeriksaan asal permintaan. */
class MY_Controller extends CI_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->same_origin_or_die();
	}

	/** Render view (setiap view memilih layout lewat $this->extend). */
	protected function page($view, array $data = array())
	{
		$this->load->view($view, $data);
	}

	/** Tolak POST lintas-situs: bila header Origin ada, host-nya harus sama dengan host situs ini. */
	private function same_origin_or_die()
	{
		if ($this->input->method(TRUE) !== 'POST') {
			return;
		}
		$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
		if ($origin === '' || $origin === 'null') {
			return;
		}
		$oh = parse_url($origin, PHP_URL_HOST);
		$oport = parse_url($origin, PHP_URL_PORT);
		$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
		$ohost = strtolower((string) $oh) . ($oport ? ':' . $oport : '');
		if (strtolower($host) !== $ohost) {
			show_error('Permintaan ditolak.', 403);
		}
	}

	/** Pembatas laju per-IP (anti brute-force/bot) untuk POST: maks. $limit permintaan per menit. */
	protected function throttle($limit = 20)
	{
		if ($this->input->method(TRUE) !== 'POST') {
			return;
		}
		if (!Throttle::allow($this->input->ip_address() . '|' . uri_string(), max(1, (int) $limit))) {
			$this->output->set_status_header(429)->set_header('Retry-After: 60')
				->set_content_type('text/plain', 'UTF-8')
				->set_output('Terlalu banyak permintaan. Silakan tunggu satu menit lalu coba lagi.');
			$this->output->_display();
			exit;
		}
	}
}

/** Hanya taruna yang sudah login. */
class Taruna_Controller extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		if (!CbAuth::taruna()) {
			$next = '';
			if ($this->input->method(TRUE) === 'GET') {
				$qs = isset($_SERVER['QUERY_STRING']) ? $_SERVER['QUERY_STRING'] : '';
				$next = safe_next(uri_string() . ($qs !== '' ? '?' . $qs : ''));
			}
			go('login' . ($next !== '' ? '?next=' . urlencode($next) : ''));
		}
	}
}

/** Hanya dosen yang sudah login. */
class Dosen_Controller extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		if (!CbAuth::dosen()) {
			go('dosen/login');
		}
	}
}

/** Hanya admin yang sudah login. */
class Admin_Controller extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		if (!CbAuth::admin()) {
			go(PortalSso::enabled() ? PortalSso::loginUrl() : 'admin/login');
		}
		$role = Roles::of(CbAuth::admin());
		if ($role !== Roles::ADMIN) { // akun lihat-saja: hanya GET pada halaman yang diizinkan
			$class = $this->router->class;
			$method = $this->router->method;
			if (! Roles::permit(CbAuth::admin(), $class, $method, $this->input->method(TRUE) === 'GET')) {
				if (strtolower($class) === 'dashboard' && Roles::landing($role) !== 'admin') {
					go(Roles::landing($role));
				}
				show_error('Akses ditolak. Akun Anda tidak memiliki hak akses untuk halaman atau tindakan ini.', 403);
			}
		}
	}
}
