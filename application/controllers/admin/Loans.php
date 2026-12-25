<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Barang pinjaman (PUSTIK / Rumah Tangga): persetujuan, pengembalian, dan daftar aset pinjaman. */
class Loans extends Admin_Controller
{
    private function owners(): array
    {
        return Roles::loanOwners(CbAuth::admin());
    }

    public function index()
    {
        $lm = new LoanModel();
        $owners = $this->owners();
        $admin = CbAuth::admin();
        if (is_post()) {
            $l = $lm->byId((int) post('id'));
            $a = post('action');
            if (! $l || ! in_array($l['owner'], $owners, true)) {
                flash('error', 'Data pinjaman tidak ditemukan.');
            } elseif ($a === 'approve' && $l['status'] === 'pending') {
                $lm->setStatus((int) $l['id'], 'approved', (string) ($admin['username'] ?? ''));
                flash('success', 'Pinjaman ' . $l['code'] . ' disetujui. Barang boleh dibawa.');
            } elseif ($a === 'reject' && $l['status'] === 'pending') {
                $lm->setStatus((int) $l['id'], 'rejected');
                flash('success', 'Pinjaman ' . $l['code'] . ' ditolak.');
            } elseif ($a === 'return' && $l['status'] === 'approved') {
                $lm->setStatus((int) $l['id'], 'returned');
                flash('success', 'Barang ' . $l['item_name'] . ' dikembalikan (Clear).');
            } elseif ($a === 'delete' && Roles::of($admin) === Roles::ADMIN) {
                $lm->remove((int) $l['id']);
                flash('success', 'Data pinjaman dihapus.');
            } else {
                flash('error', 'Aksi tidak dapat dilakukan pada status saat ini.');
            }
            $qs = post('qs');
            return go('admin/loans' . ($qs !== '' ? '?' . ltrim($qs, '?') : ''));
        }
        $place = get_str('place');
        $use = isset(LoanModel::OWNERS[$place]) && in_array($place, $owners, true) ? array($place) : $owners;
        $status = get_str('status', 'aktif');
        $q = get_str('q');
        $total = $lm->count($use, $status, $q);
        $pg = paginate($total, 20, (int) get_str('page', '1'));
        return $this->page('admin/loans', [
            'title' => 'Barang Pinjaman', 'active' => 'loans', 'rows' => $lm->listAdmin($use, $status, $q, $pg['per'], $pg['offset']),
            'total' => $total, 'pg' => $pg, 'status' => $status, 'q' => $q, 'place' => $place, 'owners' => $owners,
            'curQs' => isset($_SERVER['QUERY_STRING']) ? $_SERVER['QUERY_STRING'] : '',
        ]);
    }

    public function dash()
    {
        $range = (int) get_str('range', '90');
        $range = in_array($range, array(30, 90, 365, 0), true) ? $range : 90;
        return $this->page('admin/loan_dashboard', [
            'title' => 'Dashboard Peminjaman Barang', 'active' => 'loandash', 'range' => $range, 'owners' => $this->owners(),
            's' => (new LoanModel())->stats($this->owners(), $range > 0 ? date('Y-m-d', strtotime('-' . $range . ' days')) : ''),
        ]);
    }

    public function items()
    {
        $lm = new LoanModel();
        $owners = $this->owners();
        if (is_post()) {
            $a = post('action');
            $owner = post('owner');
            if ($a === 'add' || $a === 'bulk') {
                if (! in_array($owner, $owners, true)) {
                    flash('error', 'Tempat tidak valid.');
                } elseif ($a === 'add') {
                    $name = str_cut(trim(post('name')), 160);
                    if ($name === '') {
                        flash('error', 'Nama barang wajib diisi.');
                    } else {
                        $lm->addItem($owner, $name, max(1, (int) post('stock', '1')));
                        flash('success', 'Barang ditambahkan.');
                    }
                } else {
                    $n = 0;
                    foreach (preg_split('/\R/', (string) post('lines')) as $line) {
                        $parts = array_map('trim', explode('|', $line));
                        if ($parts[0] === '') {
                            continue;
                        }
                        $lm->addItem($owner, str_cut($parts[0], 160), isset($parts[1]) && ctype_digit($parts[1]) ? (int) $parts[1] : 1);
                        $n++;
                    }
                    flash($n ? 'success' : 'error', $n ? $n . ' barang ditambahkan.' : 'Tidak ada baris yang valid.');
                }
            } else {
                $it = $lm->item((int) post('id'));
                if (! $it || ! in_array($it['owner'], $owners, true)) {
                    flash('error', 'Barang tidak ditemukan.');
                } elseif ($a === 'save') {
                    $name = str_cut(trim(post('name')), 160);
                    if ($name === '') {
                        flash('error', 'Nama barang wajib diisi.');
                    } else {
                        $lm->updateItem((int) $it['id'], $name, (int) post('stock'), posted('is_active') ? 1 : 0);
                        flash('success', 'Barang diperbarui.');
                    }
                } elseif ($a === 'delete') {
                    flash('success', $lm->removeItem((int) $it['id']) ? 'Barang dihapus.' : 'Barang punya riwayat pinjaman, jadi dinonaktifkan (tidak dihapus).');
                }
            }
            return go('admin/loan_items' . (get_str('place') !== '' ? '?place=' . urlencode(get_str('place')) : ''));
        }
        $place = get_str('place');
        $use = isset(LoanModel::OWNERS[$place]) && in_array($place, $owners, true) ? array($place) : $owners;
        $items = array();
        foreach ($use as $o) {
            $items[$o] = $lm->items($o);
        }
        return $this->page('admin/loan_items', ['title' => 'Aset Pinjaman', 'active' => 'loans', 'items' => $items, 'owners' => $owners, 'place' => $place]);
    }
}
