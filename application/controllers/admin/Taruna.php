<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Taruna extends Admin_Controller
{
    public function index()
    {
        $tm = new TarunaModel();

        if (is_post()) {
            $action = post('action');
            $qs0 = post('qs');
            $back = 'admin/taruna' . ($qs0 !== '' ? '?' . ltrim($qs0, '?') : '');
            if ($action === 'bulk_delete') {
                [$nT, $nB] = $tm->bulkRemove((array) $this->input->post('ids'));
                if ($nT === 0) {
                    flash('error', 'Tidak ada taruna yang dipilih.');
                } else {
                    flash('success', $nT . ' taruna dihapus' . ($nB ? ' beserta ' . $nB . ' riwayat booking-nya.' : '.'));
                }
                return go($back);
            }
            $id = (int) post('id');
            $t = $tm->byId($id);
            if (! $t) {
                flash('error', 'Taruna tidak ditemukan.');
            } elseif ($action === 'impersonate') {
                if (Roles::current() !== Roles::ADMIN) {
                    flash('error', 'Hanya admin penuh yang dapat masuk sebagai mahasiswa.');
                } elseif (! $t['is_active']) {
                    flash('error', 'Akun ' . $t['nim'] . ' nonaktif. Aktifkan dahulu.');
                } else {
                    CbAuth::impersonate($t, (int) CbAuth::admin()['id']);
                    return go('taruna');
                }
            } elseif ($action === 'toggle') {
                $tm->toggle($id);
                flash('success', 'Akun ' . $t['nim'] . ($t['is_active'] ? ' dinonaktifkan.' : ' diaktifkan.'));
            } elseif ($action === 'delete') {
                $n = $tm->bookingCount($id);
                $tm->remove($id);
                flash('success', 'Taruna ' . $t['nim'] . ' dihapus' . ($n ? ' beserta ' . $n . ' riwayat booking-nya.' : '.'));
            }
            return go($back);
        }

        $f = ['q' => get_str('q'), 'program_id' => (int) get_str('program_id'), 'semester' => (int) get_str('semester'), 'status' => get_str('status'), 'booked' => get_str('booked')];

        if (get_str('export') === 'csv') {
            $fm = new FieldModel();
            $fields = $fm->fields(false);
            $vals = $fm->allValues();
            $head = ['NIM', 'Nama', 'Program Studi', 'Kelas', 'Semester', 'WhatsApp', 'Status', 'Total Booking', 'Terdaftar'];
            foreach ($fields as $fl) {
                $head[] = $fl['label'];
            }
            $out = fopen('php://temp', 'w+');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $head);
            foreach ($tm->exportFiltered($f) as $t) {
                $row = [csv_safe($t['nim']), csv_safe($t['name']), csv_safe($t['program_name']), csv_safe($t['class_group']), $t['semester'], csv_safe(wa_display($t['whatsapp'])), $t['is_active'] ? 'Aktif' : 'Nonaktif', $t['total_bookings'], $t['created_at']];
                foreach ($fields as $fl) {
                    $row[] = csv_safe($vals[(int) $t['id']][(int) $fl['id']] ?? '');
                }
                fputcsv($out, $row);
            }
            rewind($out);
            $csv = stream_get_contents($out);
            fclose($out);
            $this->output->set_content_type('text/csv', 'UTF-8')->set_header('Content-Disposition: ' . 'attachment; filename="data-taruna-' . date('Ymd-His') . '.csv"')->set_output($csv);
        return;
        }

        $total = $tm->countFiltered($f);
        $pg = paginate($total, 20, (int) get_str('page', '1'));
        return $this->page('admin/taruna', [
            'title' => 'Data Taruna', 'active' => 'taruna', 'q' => $f['q'], 'programId' => $f['program_id'], 'semester' => $f['semester'], 'status' => $f['status'], 'booked' => $f['booked'],
            'total' => $total, 'pg' => $pg, 'rows' => $tm->listFiltered($f, $pg['per'], $pg['offset']), 'programs' => (new ProgramModel())->options(),
            'curQs' => (string) (isset($_SERVER['QUERY_STRING']) ? $_SERVER['QUERY_STRING'] : ''),
        ]);
    }

    public function form()
    {
        $tm = new TarunaModel();
        $fm = new FieldModel();
        $id = (int) get_str('id');
        $t = null;
        if ($id) {
            $t = $tm->byId($id);
            if (! $t) {
                flash('error', 'Taruna tidak ditemukan.');
                return go('admin/taruna');
            }
        }
        $fields = $fm->fields(false);
        $fv = $t ? $fm->valuesFor($id) : [];
        $errors = [];

        if (is_post()) {
            $nim = strtoupper(post('nim'));
            $name = preg_replace('/\s+/', ' ', post('name'));
            $programId = (int) post('program_id');
            $classGroup = strtoupper(post('class_group'));
            $semester = (int) post('semester');
            $wa = normalize_wa(post('whatsapp'));
            $active = $this->input->post('is_active') !== null ? 1 : 0;
            $pass = (string) $this->input->post('password');

            if (! preg_match('/^[A-Z0-9.\-]{4,30}$/', $nim)) {
                $errors[] = 'NIM harus 4–30 karakter (huruf, angka, titik, atau strip).';
            } elseif ($tm->nimTaken($nim, $id)) {
                $errors[] = 'NIM sudah dipakai taruna lain.';
            }
            if (str_length($name) < 3 || str_length($name) > 120) {
                $errors[] = 'Nama wajib diisi (3–120 karakter).';
            }
            $prog = array_filter((new ProgramModel())->options(), static fn ($p) => (int) $p['id'] === $programId);
            if (! $prog) {
                $errors[] = 'Pilih program studi.';
            }
            if ($classGroup !== '' && ! class_group_valid($classGroup)) {
                $errors[] = 'Kelas harus A sampai G.';
            }
            if (! in_array($semester, semester_options(), true)) {
                $errors[] = 'Pilih semester.';
            }
            if ($wa === '') {
                $errors[] = 'Nomor WhatsApp tidak valid.';
            }
            if (! $t || $pass !== '') {
                $errors = array_merge($errors, cb_password_errors($pass, $nim));
            }
            [$cfValues, $cfErrors] = $fm->collect(array_filter($fields, static fn ($f) => $f['is_active']), (array) $this->input->post());
            $errors = array_merge($errors, $cfErrors);

            if (! $errors) {
                try {
                    if ($t) {
                        $tm->updateByAdmin($id, ['nim' => $nim, 'name' => $name, 'program_id' => $programId, 'class_group' => $classGroup !== '' ? $classGroup : null, 'semester' => $semester, 'whatsapp' => $wa, 'active' => $active]);
                        if ($pass !== '') {
                            $tm->setPassword($id, $pass);
                        }
                        $tid = $id;
                    } else {
                        $tid = $tm->register(['nim' => $nim, 'name' => $name, 'program_id' => $programId, 'class_group' => $classGroup !== '' ? $classGroup : null, 'semester' => $semester, 'whatsapp' => $wa, 'password' => $pass, 'active' => $active]);
                    }
                    $fm->saveValues($tid, $cfValues);
                    flash('success', 'Data taruna ' . $nim . ' berhasil disimpan' . ($t && $pass !== '' ? ' (password direset).' : '.'));
                    return go('admin/taruna');
                } catch (\Throwable $ex) {
                    log_message('error', 'taruna_form: ' . $ex->getMessage());
                    $errors[] = 'Gagal menyimpan data. Pastikan NIM belum dipakai.';
                }
            }
        }

        $v = [
            'nim' => is_post() ? post('nim') : ($t['nim'] ?? ''), 'name' => is_post() ? post('name') : ($t['name'] ?? ''),
            'program_id' => is_post() ? post('program_id') : ($t['program_id'] ?? ''), 'class_group' => is_post() ? strtoupper(post('class_group')) : ($t['class_group'] ?? ''), 'semester' => is_post() ? post('semester') : ($t['semester'] ?? ''),
            'whatsapp' => is_post() ? post('whatsapp') : wa_display($t['whatsapp'] ?? ''),
            'is_active' => is_post() ? $this->input->post('is_active') !== null : (bool) ($t['is_active'] ?? true),
        ];
        if ($v['whatsapp'] === '-') {
            $v['whatsapp'] = '';
        }
        return $this->page('admin/taruna_form', [
            'title' => $t ? 'Edit Taruna' : 'Tambah Taruna', 'active' => 'taruna', 't' => $t, 'v' => $v, 'errors' => $errors,
            'programs' => (new ProgramModel())->forAdminForm(), 'fields' => $fields, 'fv' => $fv,
        ]);
    }
}
