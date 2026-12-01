<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class My extends Taruna_Controller
{
    public function index()
    {
        $me = CbAuth::taruna();
        $model = new BookingModel();

        if (is_post()) {
            if (post('action') === 'cancel') {
                $b = $model->ownedBy((int) post('id'), (int) $me['id']);
                if ($b && BookingService::tarunaCanCancel($b)) {
                    $model->setStatus((int) $b['id'], 'cancelled');
                    flash('success', 'Booking ' . $b['code'] . ' berhasil dibatalkan.');
                } else {
                    flash('error', 'Booking tidak dapat dibatalkan (sudah dimulai, selesai, atau bukan milik Anda).');
                }
            }
            return go('taruna/my' . (get_str('tab') === 'history' ? '?tab=history' : ''));
        }

        $tab = get_str('tab', 'upcoming') === 'history' ? 'history' : 'upcoming';
        $total = $model->countForTaruna((int) $me['id'], $tab);
        $pg = paginate($total, 15, (int) get_str('page', '1'));
        return $this->page('taruna/my', [
            'title' => 'Booking Saya', 'active' => 'my', 'me' => $me, 'tab' => $tab, 'pg' => $pg,
            'rows' => $model->listForTaruna((int) $me['id'], $tab, $pg['per'], $pg['offset']),
        ]);
    }
}
