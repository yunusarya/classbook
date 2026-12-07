<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Settings extends Admin_Controller
{
    public function index()
    {
        $errors = [];
        if (is_post()) {
            $appName = post('app_name');
            $open = post('open_time');
            $close = post('close_time');
            $slot = (int) post('slot_minutes');
            $days = array_values(array_unique(array_filter(array_map('intval', (array) $this->input->post('open_days')), static fn ($d) => $d >= 1 && $d <= 7)));
            $maxDur = (int) post('max_duration_hours');
            $maxAdv = (int) post('max_advance_days');
            $maxAct = (int) post('max_active_bookings');
            $wa = post('admin_wa') !== '' ? normalize_wa(post('admin_wa')) : '';

            if ($appName === '') {
                $errors[] = 'Nama aplikasi wajib diisi.';
            }
            if (! valid_hm($open) || ! valid_hm($close) || minutes($close) <= minutes($open)) {
                $errors[] = 'Jam operasional tidak valid (jam tutup harus setelah jam buka).';
            }
            if (! in_array($slot, [15, 30, 60], true)) {
                $errors[] = 'Durasi slot harus 15, 30, atau 60 menit.';
            }
            if (! $days) {
                $errors[] = 'Pilih minimal satu hari operasional.';
            }
            if ($maxDur < 0 || $maxAdv < 0 || $maxAct < 0) {
                $errors[] = 'Batas durasi/hari/booking tidak boleh negatif (isi 0 untuk tanpa batas).';
            }
            if (post('admin_wa') !== '' && $wa === '') {
                $errors[] = 'Nomor WhatsApp admin tidak valid.';
            }
            $campusList = [];
            foreach (preg_split('/\r\n|\r|\n/', (string) $this->input->post('campus_options')) as $l) {
                $l = trim($l);
                if ($l !== '' && ! in_array($l, $campusList, true)) {
                    $campusList[] = str_cut($l, 40);
                }
            }
            if (count($campusList) < 1) {
                $errors[] = 'Isi minimal satu pilihan kampus.';
            }
            if (! $errors) {
                sort($days);
                (new SettingModel())->putMany([
                    'app_name' => $appName, 'institution' => post('institution'), 'open_time' => $open, 'close_time' => $close, 'slot_minutes' => (string) $slot,
                    'open_days' => implode(',', $days), 'max_duration_hours' => (string) $maxDur, 'max_advance_days' => (string) $maxAdv,
                    'max_active_bookings' => (string) $maxAct, 'auto_approve' => $this->input->post('auto_approve') !== null ? '1' : '0',
                    'allow_registration' => $this->input->post('allow_registration') !== null ? '1' : '0', 'admin_wa' => $wa,
                    'announcement' => post('announcement'), 'campus_options' => implode("\n", $campusList),
                    'wa_template' => str_cut(post('wa_template'), 500),
                    'taruna_wa_visible' => $this->input->post('taruna_wa_visible') !== null ? '1' : '0',
                    'attendance_required' => $this->input->post('attendance_required') !== null ? '1' : '0',
                ]);
                flash('success', 'Pengaturan berhasil disimpan.');
                return go('admin/settings');
            }
        }

        $s = SettingModel::all(true);
        return $this->page('admin/settings', [
            'title' => 'Pengaturan', 'active' => 'settings', 'errors' => $errors, 's' => $s,
            'adminWaValue' => is_post() ? post('admin_wa') : (($s['admin_wa'] ?? '') !== '' ? wa_display($s['admin_wa']) : ''),
            'selDays' => is_post() ? array_map('intval', (array) $this->input->post('open_days')) : open_days(),
        ]);
    }
}
