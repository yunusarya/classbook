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
        $items = $b ? $dm->itemsForRoom((int) $b['room_id']) : [];

        if ($b && is_post()) {
            $itemId = (int) post('item_id');
            $other = str_cut(post('item_other'), 100);
            $note = trim(post('note'));
            $label = '';
            $assetId = null;
            foreach ($items as $it) {
                if ((int) $it['id'] === $itemId) {
                    $label = $it['name'];
                    $assetId = (int) $it['id'];
                }
            }
            if ($label === '') {
                $label = $other !== '' ? $other : 'Lainnya';
            }
            if (str_length($note) < 5) {
                $errors[] = 'Jelaskan kerusakan/keluhan minimal 5 karakter (misalnya: proyektor tidak berfungsi).';
            } elseif (str_length($note) > 500) {
                $errors[] = 'Catatan maksimal 500 karakter.';
            }
            if ($dm->todayCount((int) $me['id']) >= DamageReportModel::MAX_PER_DAY) {
                $errors[] = 'Batas laporan harian tercapai (' . DamageReportModel::MAX_PER_DAY . ' laporan per hari).';
            }
            if (! $errors && $dm->openDuplicate((int) $me['id'], (int) $b['room_id'], $label)) {
                $errors[] = 'Laporan untuk "' . $label . '" di ruang ini sudah Anda kirim dan masih diproses admin.';
            }
            if (! $errors) {
                $dm->create([
                    'room_id' => (int) $b['room_id'], 'booking_id' => (int) $b['id'], 'taruna_id' => (int) $me['id'],
                    'name' => $me['name'], 'nim' => $me['nim'], 'asset_id' => $assetId, 'label' => $label, 'note' => $note,
                ]);
                flash('success', 'Laporan terkirim ke admin. Terima kasih.');
                return go('taruna/report');
            }
        }
        return $this->page('taruna/report', [
            'title' => 'Laporan Kerusakan', 'active' => 'my', 'me' => $me, 'b' => $b, 'items' => $items, 'errors' => $errors,
            'mine' => $dm->forTaruna((int) $me['id']),
            'f' => ['item_id' => is_post() ? (int) post('item_id') : 0, 'other' => is_post() ? post('item_other') : '', 'note' => is_post() ? post('note') : ''],
        ]);
    }
}
