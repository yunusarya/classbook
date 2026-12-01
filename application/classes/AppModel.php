<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Dasar semua Model ClassBook. Seluruh query memakai parameter terikat (binding) -
 * tidak ada nilai input yang disambung langsung ke SQL.
 */
abstract class AppModel
{
	protected $db;

	public function __construct()
	{
		$this->db = get_instance()->db;
	}

	protected function q($sql, array $binds = array())
	{
		try {
			$r = $this->db->query($sql, $binds);
		} catch (Throwable $e) {
			throw new RuntimeException('DB: ' . $e->getMessage());
		}
		if ($r === false) {
			$err = $this->db->error();
			throw new RuntimeException('DB: ' . (isset($err['message']) ? $err['message'] : 'query gagal'));
		}
		return $r;
	}

	protected function rows($sql, array $binds = array())
	{
		return $this->q($sql, $binds)->result_array();
	}

	protected function row($sql, array $binds = array())
	{
		$r = $this->q($sql, $binds)->row_array();
		return $r ? $r : null;
	}

	protected function val($sql, array $binds = array())
	{
		$r = $this->q($sql, $binds)->row_array();
		return $r ? reset($r) : null;
	}

	protected function exec($sql, array $binds = array())
	{
		$this->q($sql, $binds);
		return (int) $this->db->affected_rows();
	}
}
