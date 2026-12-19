<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Taruna meminjam barang di PUSTIK atau Rumah Tangga. */
class Loan extends Taruna_Controller
{
    public function index()
    {
        $me = CbAuth::taruna();
        $lm = new LoanModel();
        if (is_post()) {
            $this->throttle(15);
            if (post('action') === 'cancel') {
                $l = $lm->byId((int) post('id'));
                if ($l && (int) $l['taruna_id'] === (int) $me['id'] && $l['status'] === 'pending') {
                    $lm->setStatus((int) $l['id'], 'cancelled');
                    flash('success', 'Pengajuan ' . $l['code'] . ' dibatalkan.');
                } else {
                    flash('error', 'Pengajuan tidak dapat dibatalkan.');
                }
            } else {
                $r = $lm->request((int) $me['id'], (int) post('item_id'), max(1, (int) post('qty', '1')), str_cut(trim(post('note')), 200));
                flash($r['ok'] ? 'success' : 'error', $r['ok'] ? 'Pengajuan ' . $r['code'] . ' terkirim ke ' . LoanModel::OWNERS[$r['owner']] . '. Barang boleh dibawa setelah disetujui.' : $r['error']);
            }
            return go('taruna/loan');
        }
        $place = get_str('place');
        if (! isset(LoanModel::OWNERS[$place])) {
            $place = '';
        }
        return $this->page('taruna/loan', [
            'title' => 'Pinjam Barang', 'active' => 'loan', 'me' => $me, 'place' => $place,
            'items' => $place !== '' ? $lm->items($place, true) : array(),
            'running' => $lm->forTaruna((int) $me['id'], true), 'history' => $lm->forTaruna((int) $me['id'], false),
        ]);
    }
}
