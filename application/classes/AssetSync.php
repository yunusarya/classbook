<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Sinkronisasi SATU ARAH dari database program aset lama (hanya dibaca) ke ClassBook.
 * Portal aset adalah sumber: barang yang tertaut (source_id > 0) mengikuti portal;
 * barang yang diinput manual di ClassBook (source_id NULL) tidak pernah disentuh.
 */
class AssetSync extends AppModel
{
    const LOCK = 'classbook_asset_sync';

    public static function configured(): bool
    {
        return true; // tanpa asset_db, tabel tbl_aset_* dibaca dari database yang sama (database portal)
    }

    private static function hasExternal(): bool
    {
        $c = (array) get_instance()->config->item('asset_db');
        return ! empty($c['hostname']) && ! empty($c['database']) && ! empty($c['username']);
    }

    /** Sambungan baca ke portal aset; null bila gagal. */
    public static function connect()
    {
        if (! self::hasExternal()) {
            $db = get_instance()->db; // database portal yang sama dengan ClassBook
            return ($db && $db->conn_id) ? $db : null;
        }
        $c = (array) get_instance()->config->item('asset_db');
        try {
            $db = get_instance()->load->database([
                'dsn' => '', 'hostname' => $c['hostname'], 'username' => $c['username'], 'password' => isset($c['password']) ? $c['password'] : '',
                'database' => $c['database'], 'port' => isset($c['port']) ? (int) $c['port'] : 3306, 'dbdriver' => 'mysqli', 'dbprefix' => '',
                'pconnect' => false, 'db_debug' => false, 'cache_on' => false, 'cachedir' => '', 'char_set' => 'utf8mb4', 'dbcollat' => 'utf8mb4_unicode_ci',
                'swap_pre' => '', 'encrypt' => false, 'compress' => false, 'stricton' => false, 'failover' => [], 'save_queries' => false,
            ], true);
        } catch (Throwable $e) {
            log_message('error', 'Sinkron aset: gagal menyambung ke portal aset.');
            return null;
        }
        return ($db && $db->conn_id) ? $db : null;
    }

    /** Jumlah baris portal untuk ditampilkan di halaman status. */
    public static function portalCounts($src): ?array
    {
        try {
            $o = [];
            foreach (['gedung' => 'tbl_aset_gedung', 'ruang' => 'tbl_aset_ruang', 'barang' => 'tbl_aset_barang', 'inventaris' => 'tbl_aset_inventaris'] as $k => $t) {
                $r = $src->query("SELECT COUNT(*) AS n FROM `$t`");
                if ($r === false) {
                    return null;
                }
                $o[$k] = (int) $r->row()->n;
            }
            return $o;
        } catch (Throwable $e) {
            return null;
        }
    }

    private static function clean($x): string
    {
        return trim(preg_replace('/\s+/', ' ', (string) $x));
    }

    private static function title(string $x): string
    {
        return implode(' ', array_map(static function ($w) {
            return mb_convert_case($w, MB_CASE_TITLE, 'UTF-8');
        }, explode(' ', self::clean($x))));
    }

    private function fetch($src, string $sql): array
    {
        $r = $src->query($sql);
        if ($r === false) {
            throw new RuntimeException('Gagal membaca tabel portal aset (periksa hak SELECT dan nama tabel).');
        }
        return $r->result_array();
    }

    /** Jalankan sinkronisasi; mengembalikan ringkasan. */
    public function run(): array
    {
        @set_time_limit(180);
        $src = self::connect();
        if (! $src) {
            throw new RuntimeException('Tidak dapat terhubung ke database portal aset. Periksa pengaturan asset_db pada local.php.');
        }
        if (! $this->val('SELECT GET_LOCK(?, 0)', [self::LOCK])) {
            throw new RuntimeException('Sinkronisasi lain sedang berjalan. Coba lagi sebentar lagi.');
        }
        try {
            $gd = $this->fetch($src, 'SELECT id_gedung, nama_gedung FROM tbl_aset_gedung ORDER BY id_gedung');
            $rm = $this->fetch($src, 'SELECT kd_ruang, kode_ruangan, nama_ruang, id_gedung FROM tbl_aset_ruang ORDER BY kd_ruang');
            $br = $this->fetch($src, 'SELECT kd_barang, nama_barang, tipe FROM tbl_aset_barang ORDER BY kd_barang');
            $iv = $this->fetch($src, 'SELECT kd_inventaris, kd_ruang, kd_barang, merk, qty, status, keterangan, tahun_beli FROM tbl_aset_inventaris ORDER BY kd_inventaris');
            if (! $rm || ! $br || ! $iv) {
                throw new RuntimeException('Tabel portal aset kosong; sinkronisasi dibatalkan agar data ClassBook tidak terhapus.');
            }
            $this->db->trans_begin();
            $sum = $this->apply($gd, $rm, $br, $iv);
            if ($this->db->trans_status() === false) {
                $this->db->trans_rollback();
                throw new RuntimeException('Sinkronisasi gagal disimpan (dibatalkan, tidak ada data yang berubah).');
            }
            $this->db->trans_commit();
        } catch (Throwable $e) {
            if ($this->db->trans_depth ?? 0) {
                $this->db->trans_rollback();
            }
            $this->q('SELECT RELEASE_LOCK(?)', [self::LOCK]);
            throw ($e instanceof RuntimeException ? $e : new RuntimeException('Sinkronisasi gagal: ' . $e->getMessage()));
        }
        $this->q('SELECT RELEASE_LOCK(?)', [self::LOCK]);
        $sm = new SettingModel();
        $sm->put('asset_sync_at', now_dt());
        $sm->put('asset_sync_summary', json_encode($sum));
        return $sum;
    }

    private function apply(array $gd, array $rm, array $br, array $iv): array
    {
        $s = ['gedung_baru' => 0, 'barang_baru' => 0, 'barang_diubah' => 0, 'ruang_baru' => 0, 'ruang_tertaut' => 0, 'ruang_diubah' => 0,
              'isi_baru' => 0, 'isi_diubah' => 0, 'isi_dihapus' => 0, 'isi_diadopsi' => 0, 'isi_dilewati' => 0, 'isi_manual_dipertahankan' => 0, 'ruang_hilang_di_portal' => 0];

        // ---- Gedung
        $bySrc = [];
        $byName = [];
        foreach ($this->rows('SELECT id, name, source_id FROM cb_buildings') as $b) {
            if ($b['source_id'] !== null) {
                $bySrc[(int) $b['source_id']] = (int) $b['id'];
            }
            $byName[strtolower($b['name'])] = $b;
        }
        $bmap = [];
        foreach ($gd as $g) {
            $sid = (int) $g['id_gedung'];
            $name = mb_substr(self::title($g['nama_gedung']), 0, 100);
            if ($name === '') {
                continue;
            }
            if (isset($bySrc[$sid])) {
                $bmap[$sid] = $bySrc[$sid];
            } elseif (isset($byName[strtolower($name)])) {
                $bid = (int) $byName[strtolower($name)]['id'];
                $this->exec('UPDATE cb_buildings SET source_id = ? WHERE id = ?', [$sid, $bid]);
                $bmap[$sid] = $bid;
            } else {
                $this->exec('INSERT INTO cb_buildings (name, campus, source_id) VALUES (?, NULL, ?)', [$name, $sid]);
                $bmap[$sid] = (int) $this->db->insert_id();
                $byName[strtolower($name)] = ['id' => $bmap[$sid], 'name' => $name, 'source_id' => $sid];
                $s['gedung_baru']++;
            }
        }
        $sabangId = isset($byName['sabang']) ? (int) $byName['sabang']['id'] : null;

        // ---- Katalog barang
        $cSrc = [];
        $cName = [];
        foreach ($this->rows('SELECT id, name, type, source_id FROM cb_asset_catalog') as $c) {
            if ($c['source_id'] !== null) {
                $cSrc[(int) $c['source_id']] = $c;
            }
            $cName[strtolower($c['name'])] = $c;
        }
        $cmap = [];
        foreach ($br as $b) {
            $kd = (int) $b['kd_barang'];
            $name = mb_substr(self::clean($b['nama_barang']), 0, 100);
            $type = self::clean($b['tipe']);
            $type = ($type === '0') ? '' : mb_substr($type, 0, 30);
            if ($name === '') {
                continue;
            }
            if (isset($cSrc[$kd])) {
                $row = $cSrc[$kd];
                if ($type !== '' && $row['type'] !== $type) {
                    $this->exec('UPDATE cb_asset_catalog SET type = ? WHERE id = ?', [$type, $row['id']]);
                    $s['barang_diubah']++;
                }
                $cmap[$kd] = (int) $row['id'];
            } elseif (isset($cName[strtolower($name)])) {
                $row = $cName[strtolower($name)];
                if ($row['source_id'] === null) {
                    $this->exec('UPDATE cb_asset_catalog SET source_id = ?, type = IF(? <> \'\', ?, type) WHERE id = ?', [$kd, $type, $type, $row['id']]);
                    $cName[strtolower($name)]['source_id'] = $kd;
                }
                $cmap[$kd] = (int) $row['id'];
            } else {
                $this->exec('INSERT INTO cb_asset_catalog (name, type, source_id) VALUES (?, ?, ?)', [$name, $type, $kd]);
                $id = (int) $this->db->insert_id();
                $cName[strtolower($name)] = ['id' => $id, 'name' => $name, 'type' => $type, 'source_id' => $kd];
                $cmap[$kd] = $id;
                $s['barang_baru']++;
            }
        }

        // ---- Ruang
        $byRef = [];
        $rName = [];
        foreach ($this->rows('SELECT id, name, code, building_id, asset_ref FROM cb_rooms') as $r) {
            if ($r['asset_ref'] !== null) {
                $byRef[(int) $r['asset_ref']] = $r;
            }
            $rName[strtolower($r['name'])] = $r;
        }
        $names = [];
        foreach ($rm as $r) {
            $n = strtolower(self::clean($r['nama_ruang']));
            $names[$n] = ($names[$n] ?? 0) + 1;
        }
        $rmap = [];
        foreach ($rm as $r) {
            $kd = (int) $r['kd_ruang'];
            $nama = mb_substr(self::clean($r['nama_ruang']), 0, 100);
            $kode = self::clean($r['kode_ruangan']);
            $kode = ($kode === '0') ? '' : mb_substr($kode, 0, 30);
            $bid = isset($bmap[(int) $r['id_gedung']]) ? $bmap[(int) $r['id_gedung']] : null;
            $cbName = null;
            if (preg_match('/^S([1-4])(\d{2})$/', $kode, $m)) {
                $bid = $sabangId ?: $bid;
                $cbName = 'Sabang ' . $m[1] . $m[2];
            }
            if (isset($byRef[$kd])) {
                $row = $byRef[$kd];
                $newB = $bid !== null ? $bid : ($row['building_id'] !== null ? (int) $row['building_id'] : null);
                if ((string) $row['code'] !== $kode || (int) $row['building_id'] !== (int) $newB) {
                    $this->exec('UPDATE cb_rooms SET code = ?, building_id = ? WHERE id = ?', [$kode !== '' ? $kode : null, $newB, $row['id']]);
                    $s['ruang_diubah']++;
                }
                $rmap[$kd] = (int) $row['id'];
            } elseif ($cbName !== null && isset($rName[strtolower($cbName)]) && $rName[strtolower($cbName)]['asset_ref'] === null) {
                $row = $rName[strtolower($cbName)];
                $this->exec('UPDATE cb_rooms SET asset_ref = ?, code = ?, building_id = ? WHERE id = ?', [$kd, $kode, $bid, $row['id']]);
                $rName[strtolower($cbName)]['asset_ref'] = $kd;
                $rmap[$kd] = (int) $row['id'];
                $s['ruang_tertaut']++;
            } else {
                $nm = $cbName ?: $nama;
                if ($nm === '') {
                    continue;
                }
                if ((($names[strtolower($nama)] ?? 0) > 1 && $cbName === null) || isset($rName[strtolower($nm)])) {
                    $nm = mb_substr($nama, 0, 90) . ' [#' . $kd . ']';
                }
                $this->exec(
                    'INSERT INTO cb_rooms (name, floor, capacity, facilities, campus, is_active, created_at, code, building_id, asset_ref) VALUES (?, NULL, 0, NULL, NULL, 0, ?, ?, ?, ?)',
                    [$nm, now_dt(), $kode !== '' ? $kode : null, $bid, $kd]
                );
                $id = (int) $this->db->insert_id();
                $rName[strtolower($nm)] = ['id' => $id, 'name' => $nm, 'asset_ref' => $kd];
                $rmap[$kd] = $id;
                $s['ruang_baru']++;
            }
        }
        foreach ($byRef as $kd => $row) {
            if (! isset($rmap[$kd])) {
                $s['ruang_hilang_di_portal']++;
            }
        }

        // ---- Isi ruang (inventaris)
        $roomIds = array_values($rmap);
        $existing = [];
        if ($roomIds) {
            $in = implode(',', array_fill(0, count($roomIds), '?'));
            $existing = $this->rows("SELECT id, room_id, catalog_id, brand, qty, condition_status, note, year_bought, source_id FROM cb_room_assets WHERE room_id IN ($in)", $roomIds);
        }
        $bySid = [];
        $legacy = [];
        foreach ($existing as $e) {
            if ($e['source_id'] !== null && (int) $e['source_id'] > 0) {
                $bySid[(int) $e['source_id']] = $e;
            } elseif ($e['source_id'] !== null && (int) $e['source_id'] === 0) {
                $legacy[$e['room_id'] . '|' . $e['catalog_id'] . '|' . strtolower((string) $e['brand']) . '|' . $e['qty'] . '|' . strtolower((string) $e['note']) . '|' . $e['year_bought']][] = $e;
            }
        }
        $openReports = [];
        foreach ($this->rows("SELECT DISTINCT asset_id FROM cb_damage_reports WHERE asset_id IS NOT NULL AND status <> 'selesai'") as $r) {
            $openReports[(int) $r['asset_id']] = true;
        }
        $seen = [];
        $inserts = [];
        foreach ($iv as $i) {
            $sid = (int) $i['kd_inventaris'];
            $kdR = (int) $i['kd_ruang'];
            $kdB = (int) $i['kd_barang'];
            if (! isset($rmap[$kdR]) || ! isset($cmap[$kdB])) {
                $s['isi_dilewati']++;
                continue;
            }
            $brand = self::clean($i['merk']);
            $brand = in_array($brand, ['', '-', '0'], true) ? null : mb_substr($brand, 0, 60);
            $cond = self::clean($i['status']);
            $cond = in_array($cond, ['', '0'], true) ? 'Terpakai' : mb_substr($cond, 0, 20);
            $note = self::clean($i['keterangan']);
            $note = ($note === '' || $note === '-') ? null : mb_substr($note, 0, 160);
            $qty = max(1, (int) $i['qty']);
            $yr = (int) $i['tahun_beli'];
            $yr = ($yr >= 1950 && $yr <= 2100) ? $yr : null;
            $roomId = $rmap[$kdR];
            $catId = $cmap[$kdB];
            $seen[$sid] = true;

            $row = null;
            if (isset($bySid[$sid])) {
                $row = $bySid[$sid];
            } else {
                $key = $roomId . '|' . $catId . '|' . strtolower((string) $brand) . '|' . $qty . '|' . strtolower((string) $note) . '|' . $yr;
                if (! empty($legacy[$key])) {
                    $row = array_shift($legacy[$key]);
                    $this->exec('UPDATE cb_room_assets SET source_id = ? WHERE id = ?', [$sid, $row['id']]);
                    $row['source_id'] = $sid;
                    $s['isi_diadopsi']++;
                }
            }
            if ($row) {
                if ($row['condition_status'] === 'Rusak' && $cond !== 'Rusak' && isset($openReports[(int) $row['id']])) {
                    $cond = 'Rusak'; // tanda Rusak dari laporan taruna dipertahankan sampai laporan Selesai
                }
                if ((int) $row['room_id'] !== $roomId || (int) $row['catalog_id'] !== $catId || (string) $row['brand'] !== (string) $brand
                    || (int) $row['qty'] !== $qty || $row['condition_status'] !== $cond || (string) $row['note'] !== (string) $note || (string) $row['year_bought'] !== (string) $yr) {
                    $this->exec('UPDATE cb_room_assets SET room_id = ?, catalog_id = ?, brand = ?, qty = ?, condition_status = ?, note = ?, year_bought = ? WHERE id = ?', [$roomId, $catId, $brand, $qty, $cond, $note, $yr, $row['id']]);
                    $s['isi_diubah']++;
                }
            } else {
                $inserts[] = [$roomId, $catId, $brand, $qty, $cond, $note, $yr, $sid];
            }
        }
        foreach (array_chunk($inserts, 200) as $chunk) {
            $ph = implode(',', array_fill(0, count($chunk), '(?, ?, ?, ?, ?, ?, ?, ?)'));
            $flat = [];
            foreach ($chunk as $c) {
                foreach ($c as $v) {
                    $flat[] = $v;
                }
            }
            $this->exec("INSERT INTO cb_room_assets (room_id, catalog_id, brand, qty, condition_status, note, year_bought, source_id) VALUES $ph", $flat);
            $s['isi_baru'] += count($chunk);
        }
        // Barang tertaut yang sudah tidak ada di portal -> dihapus
        $gone = [];
        foreach ($bySid as $sid => $e) {
            if (! isset($seen[$sid])) {
                $gone[] = (int) $e['id'];
            }
        }
        foreach (array_chunk($gone, 200) as $chunk) {
            $in = implode(',', array_fill(0, count($chunk), '?'));
            $this->exec("UPDATE cb_damage_reports SET asset_id = NULL WHERE asset_id IN ($in)", $chunk);
            $this->exec("DELETE FROM cb_room_assets WHERE id IN ($in)", $chunk);
            $s['isi_dihapus'] += count($chunk);
        }
        // Sisa baris lama yang tidak ditemukan di portal: dipertahankan sebagai data manual
        foreach ($legacy as $list) {
            foreach ($list as $e) {
                $this->exec('UPDATE cb_room_assets SET source_id = NULL WHERE id = ?', [$e['id']]);
                $s['isi_manual_dipertahankan']++;
            }
        }
        // Kapasitas: bila masih 0 dan ada kursi kuliah, isi dari jumlah kursi kuliah
        $this->exec(
            "UPDATE cb_rooms r SET r.capacity = (SELECT COALESCE(SUM(a.qty),0) FROM cb_room_assets a JOIN cb_asset_catalog c ON c.id = a.catalog_id WHERE a.room_id = r.id AND c.name = 'Kursi' AND LOWER(COALESCE(a.note,'')) LIKE '%kuliah%')
             WHERE r.capacity = 0 AND r.asset_ref IS NOT NULL"
        );
        return $s;
    }
}
