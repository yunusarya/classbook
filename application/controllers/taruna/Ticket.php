<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Ticket extends Taruna_Controller
{
    public function show(string $code = '')
    {
        $me = CbAuth::taruna();
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
        // Tiket hanya dapat dibuka oleh pemiliknya (cegah IDOR).
        $b = (new BookingModel())->ticket($code, (int) $me['id']);
        if (! $b) {
            flash('error', 'Tiket booking tidak ditemukan.');
            return go('taruna/my');
        }
        $fm = new FieldModel();
        return $this->page('taruna/ticket', [
            'title' => 'Tiket Booking', 'active' => 'my', 'me' => $me, 'b' => $b,
            'fields' => $fm->fields(), 'fv' => $fm->valuesFor((int) $me['id']),
        ]);
    }
}
