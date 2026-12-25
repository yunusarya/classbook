<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Damage extends Admin_Controller
{
    public function dash()
    {
        $range = (int) get_str('range', '90');
        $range = in_array($range, array(30, 90, 365, 0), true) ? $range : 90;
        return $this->page('admin/damage_dashboard', [
            'title' => 'Dashboard Laporan Kerusakan', 'active' => 'damagedash', 'range' => $range,
            's' => (new DamageReportModel())->stats($range > 0 ? date('Y-m-d', strtotime('-' . $range . ' days')) : ''),
        ]);
    }

    public function index()
    {
        $dm = new DamageReportModel();
        if (is_post()) {
            $id = (int) post('id');
            $action = post('action');
            $r = $dm->byId($id);
            if (! $r) {
                flash('error', 'Laporan tidak ditemukan.');
            } elseif ($action === 'update') {
                $status = post('status');
                $cond = post('asset_condition');
                if (! isset(DamageReportModel::STATUSES[$status])) {
                    flash('error', 'Status tidak valid.');
                } else {
                    $note = str_cut(post('admin_note'), 300);
                    $dm->updateAdmin($id, $status, $note !== '' ? $note : null);
                    if ($r['asset_id'] && in_array($cond, ['Rusak', 'Terpakai'], true)) {
                        $dm->setAssetCondition((int) $r['asset_id'], (int) $r['room_id'], $cond);
                    }
                    flash('success', 'Laporan diperbarui.');
                }
            } elseif ($action === 'delete') {
                $dm->remove($id);
                flash('success', 'Laporan dihapus.');
            }
            $qs = post('qs');
            return go('admin/damage_reports' . ($qs !== '' ? '?' . ltrim($qs, '?') : ''));
        }
        $status = get_str('status', 'aktif');
        $q = get_str('q');
        $total = $dm->countAdmin($status, $q);
        $pg = paginate($total, 20, (int) get_str('page', '1'));
        return $this->page('admin/damage', [
            'title' => 'Laporan Kerusakan', 'active' => 'damage', 'rows' => $dm->listAdmin($status, $q, $pg['per'], $pg['offset']),
            'total' => $total, 'pg' => $pg, 'status' => $status, 'q' => $q, 'curQs' => isset($_SERVER['QUERY_STRING']) ? $_SERVER['QUERY_STRING'] : '',
        ]);
    }
}
