<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Pencarian dosen (JSON) untuk isian Nama Dosen pada form booking. */
class Lecturers extends Taruna_Controller
{
    public function search()
    {
        $this->throttle(120);
        $q = mb_substr((string) $this->input->get('q', true), 0, 60);
        $rows = (new LecturerModel())->search($q, 10);
        $this->output->set_content_type('application/json', 'utf-8')->set_output(json_encode(['items' => $rows], JSON_UNESCAPED_UNICODE));
    }
}
