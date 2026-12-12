<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Status, uji kirim, dan log notifikasi WhatsApp otomatis ke dosen (hanya admin). */
class Wa extends Admin_Controller
{
    public function index()
    {
        $this->throttle(30);
        $log = new WaLogModel();
        if (is_post()) {
            $action = post('action');
            if ($action === 'test') {
                $to = normalize_wa(post('to'));
                if (! WaCloud::configured()) {
                    flash('error', 'Konfigurasi wa_cloud di local.php belum lengkap (phone_id, token, template).');
                } elseif ($to === '') {
                    flash('error', 'Nomor tujuan tidak valid. Contoh: 081234567890.');
                } else {
                    $r = WaCloud::sendTemplate($to, ['Dosen Uji Coba', 'Mata Kuliah Contoh', 'Sabang 101 (Kampus 1)', tgl_id(date('Y-m-d')), '08:00–09:40', 'Ketua Kelas Contoh', '20250001']);
                    $log->add(null, 'UJI COBA', $to, $r['ok'] ? 'sent' : 'failed', $r['http'], $r['id'], $r['detail']);
                    flash($r['ok'] ? 'success' : 'error', $r['ok'] ? 'Pesan uji terkirim ke ' . wa_display($to) . '.' : 'Gagal: ' . $r['detail']);
                }
            } elseif ($action === 'resend') {
                $bid = (int) post('booking_id');
                $r = WaCloud::enabled() ? WaCloud::sendForBooking($bid, true) : [false, 'Notifikasi belum diaktifkan.'];
                flash($r[0] ? 'success' : 'error', $r[0] ? 'Pesan dikirim ulang.' : 'Gagal: ' . $r[1]);
            }
            return go('admin/wa');
        }
        $c = WaCloud::cfg();
        return $this->page('admin/wa', [
            'title' => 'Notifikasi WA', 'active' => 'wanotif',
            'configured' => WaCloud::configured(), 'enabled' => WaCloud::enabled(), 'template' => (string) ($c['template'] ?? ''), 'resetTemplate' => WaCloud::resetTemplate(),
            'lang' => (string) ($c['lang'] ?? 'id'), 'rows' => $log->recent(50), 'counts' => $log->counts(),
            'noPhone' => (new LecturerModel())->countWithoutPhone(),
        ]);
    }
}
