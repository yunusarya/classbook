<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Taruna melaporkan kerusakan/keluhan pada ruang yang baru dipakai. */
class Report extends Taruna_Controller
{
    public function index()
    {
        $this->throttle(10);
        $me = CbAuth::taruna();
        $dm = new DamageReportModel();
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) (is_post() ? post('code') : get_str('code'))));
        $b = $code !== '' ? $dm->eligibleBooking($code, (int) $me['id']) : null;
        $errors = [];
        if ($code !== '' && ! $b) {
            flash('error', 'Laporan hanya dapat dibuat untuk booking Anda yang sudah disetujui, pada hari pemakaian sampai 14 hari sesudahnya.');
            return go('taruna/report');
        }
        $picked = array();
        if ($b && is_post()) {
            foreach ((array) $this->input->post('issue') as $k) {
                $k = (int) $k;
                if (isset(DamageReportModel::CHOICES[$k])) {
                    $picked[$k] = DamageReportModel::CHOICES[$k];
                }
            }
            if (! $picked) {
                $errors[] = 'Centang minimal satu masalah yang ditemukan.';
            } elseif ($dm->todayCount((int) $me['id']) + count($picked) > DamageReportModel::MAX_PER_DAY) {
                $errors[] = 'Batas laporan harian tercapai (' . DamageReportModel::MAX_PER_DAY . ' laporan per hari).';
            }
            if (! $errors) {
                $sent = 0;
                $dupe = array();
                foreach ($picked as $label) {
                    if ($dm->openDuplicate((int) $me['id'], (int) $b['room_id'], $label)) {
                        $dupe[] = $label;
                        continue;
                    }
                    $dm->create([
                        'room_id' => (int) $b['room_id'], 'booking_id' => (int) $b['id'], 'taruna_id' => (int) $me['id'],
                        'name' => $me['name'], 'nim' => $me['nim'], 'asset_id' => null, 'label' => $label, 'note' => 'Dilaporkan lewat ceklist',
                    ]);
                    $sent++;
                }
                if ($sent === 0) {
                    $errors[] = 'Semua masalah yang dicentang sudah Anda laporkan dan masih diproses admin.';
                } else {
                    flash('success', $sent . ' laporan terkirim ke admin.' . ($dupe ? ' Dilewati (sudah dilaporkan): ' . implode(', ', $dupe) . '.' : '') . ' Terima kasih.');
                    return go('taruna/report');
                }
            }
        }
        return $this->page('taruna/report', [
            'title' => 'Laporan Kerusakan', 'active' => 'my', 'me' => $me, 'b' => $b, 'choices' => DamageReportModel::CHOICES, 'picked' => array_keys($picked), 'errors' => $errors,
            'mine' => $dm->forTaruna((int) $me['id']),
        ]);
    }
}
