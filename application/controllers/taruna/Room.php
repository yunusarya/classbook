<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Room extends Taruna_Controller
{
    public function index()
    {
        $me = CbAuth::taruna();
        $bm = new BookingModel();
        $svc = new BookingService();
        $id = (int) (is_post() ? post('id') : get_str('id'));
        // Hanya pemesan, dan hanya booking yang belum dimulai.
        $b = $bm->ownedBy($id, (int) $me['id']);
        if (! $b || ! BookingService::tarunaCanCancel($b)) {
            flash('error', 'Ruang tidak dapat diganti (booking sudah dimulai/selesai, dibatalkan, atau bukan milik Anda).');
            return go('taruna/my');
        }
        if (is_post()) {
            $r = $svc->changeRoom($id, (int) post('room_id'));
            flash($r['ok'] ? 'success' : 'error', $r['ok'] ? 'Ruang booking ' . $b['code'] . ' diganti ke ' . $r['room'] . '.' : $r['error']);
            return go('taruna/my');
        }
        $b = $bm->ticket($b['code'], (int) $me['id']);
        return $this->page('taruna/room', [
            'title' => 'Ganti Ruang', 'active' => 'my', 'me' => $me, 'b' => $b, 'free' => $svc->freeRoomsFor($b),
        ]);
    }
}
