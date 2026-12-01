<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Penghitung permintaan per jendela 60 detik (berbasis berkas di writable/cache). */
class Throttle
{
	public static function allow($key, $limit)
	{
		$dir = rtrim(WRITEPATH, '/\\') . '/cache/';
		$file = $dir . 'thr_' . md5($key) . '.json';
		$now = time();
		$d = array('t' => $now, 'n' => 0);
		if (is_file($file)) {
			$j = json_decode((string) @file_get_contents($file), true);
			if (is_array($j) && isset($j['t'], $j['n']) && $now - (int) $j['t'] < 60) {
				$d = array('t' => (int) $j['t'], 'n' => (int) $j['n']);
			}
		}
		$d['n']++;
		@file_put_contents($file, json_encode($d), LOCK_EX);
		if (mt_rand(1, 200) === 1) {
			foreach ((array) glob($dir . 'thr_*.json') as $f) {
				if ($now - (int) @filemtime($f) > 120) {
					@unlink($f);
				}
			}
		}
		return $d['n'] <= $limit;
	}
}
