<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Lecturers extends Admin_Controller
{
    public function index()
    {
        $lm = new LecturerModel();
        $errors = [];
        $editId = (int) get_str('edit');
        if (! is_post() && get_str('export') === 'xls') {
            return $this->xls($lm->exportRows(get_str('q')));
        }
        if (is_post()) {
            $action = post('action');
            $id = (int) post('id');
            if ($action === 'save') {
                $name = LecturerModel::clean(post('name'));
                if (mb_strlen($name) < 3) {
                    $errors[] = 'Nama dosen wajib diisi (minimal 3 karakter, maks. 120).';
                } elseif ($lm->nameTaken($name, $id)) {
                    $errors[] = 'Nama dosen sudah ada dalam daftar.';
                }
                $username = strtolower(post('username'));
                $waRaw = post('whatsapp');
                $wa = $waRaw === '' ? '' : normalize_wa($waRaw);
                $newPass = (string) $this->input->post('password');
                if ($username !== '' && ! LecturerModel::validUsername($username)) {
                    $errors[] = 'Username 4–40 karakter: huruf kecil, angka, titik, garis bawah atau strip.';
                } elseif ($username !== '' && $lm->usernameTaken($username, $id)) {
                    $errors[] = 'Username sudah dipakai dosen lain.';
                }
                if ($waRaw !== '' && $wa === '') {
                    $errors[] = 'Nomor HP tidak valid. Contoh: 081234567890.';
                }
                if ($newPass !== '' && (strlen($newPass) < 8 || strlen($newPass) > 64)) {
                    $errors[] = 'Password baru 8–64 karakter.';
                }
                $cur = $id ? $lm->byId($id) : null;
                if ($newPass !== '' && $username === '' && (! $cur || (string) $cur['username'] === '')) {
                    $errors[] = 'Isi username bila ingin membuat password.';
                }
                if (! $errors) {
                    if ($id) {
                        $lm->rename($id, $name);
                    }
                    $id = $lm->save($id, $name, $this->input->post('is_active') !== null);
                    $lm->setAccount($id, $username, $wa);
                    if ($newPass !== '') {
                        $lm->setPassword($id, $newPass);
                    }
                    flash('success', 'Dosen "' . $name . '" disimpan.' . ($newPass !== '' ? ' Password baru: ' . $newPass . ' (catat dan sampaikan ke dosen).' : ''));
                    return go('admin/lecturers');
                }
                $editId = $id;
            } elseif ($action === 'gen_accounts') {
                $list = $lm->generateAccounts();
                if (! $list) {
                    flash('error', 'Semua dosen sudah memiliki akun. Gunakan Reset Sandi untuk membuat sandi baru.');
                    return go('admin/lecturers');
                }
                return $this->csv($list);
            } elseif ($action === 'reset_pw') {
                $row = $lm->byId($id);
                if ($row && (string) $row['username'] !== '') {
                    $pw = LecturerModel::randomPassword();
                    $lm->setPassword($id, $pw);
                    flash('success', 'Password baru untuk ' . $row['username'] . ': ' . $pw . ' (catat dan sampaikan ke dosen).');
                } else {
                    flash('error', 'Dosen belum memiliki username. Buat akun terlebih dahulu.');
                }
                return go('admin/lecturers' . (post('qs') !== '' ? '?' . ltrim(post('qs'), '?') : ''));
            } elseif ($action === 'import') {
                $lines = preg_split('/\R/u', mb_substr((string) $this->input->post('names'), 0, 200000));
                if (count($lines) > 2000) {
                    flash('error', 'Maksimal 2.000 nama sekali impor.');
                } else {
                    [$add, $dup] = $lm->importNames($lines);
                    flash('success', "Impor selesai: $add nama ditambahkan, $dup sudah ada.");
                }
                return go('admin/lecturers');
            } elseif ($action === 'toggle') {
                $row = $lm->byId($id);
                if ($row) {
                    $lm->setActive($id, ! (int) $row['is_active']);
                }
                return go('admin/lecturers' . (post('qs') !== '' ? '?' . ltrim(post('qs'), '?') : ''));
            } elseif ($action === 'delete') {
                $lm->remove($id);
                flash('success', 'Dosen dihapus dari daftar. Booking lama tetap menyimpan nama dosennya.');
                return go('admin/lecturers' . (post('qs') !== '' ? '?' . ltrim(post('qs'), '?') : ''));
            }
        }
        $q = get_str('q');
        $total = $lm->count($q);
        $pg = paginate($total, 25, (int) get_str('page', '1'));
        $edit = $editId ? $lm->byId($editId) : null;
        $f = ['username' => is_post() ? post('username') : ($edit['username'] ?? ''), 'whatsapp' => is_post() ? post('whatsapp') : wa_display($edit['whatsapp'] ?? ''), 'name' => is_post() ? post('name') : ($edit['name'] ?? ''), 'is_active' => is_post() ? ($this->input->post('is_active') !== null) : (! $edit || (int) $edit['is_active'])];
        return $this->page('admin/lecturers', [
            'title' => 'Daftar Dosen', 'active' => 'lecturers', 'errors' => $errors, 'rows' => $lm->list($q, $pg['per'], $pg['offset']),
            'total' => $total, 'pg' => $pg, 'q' => $q, 'edit' => $edit, 'f' => $f, 'curQs' => isset($_SERVER['QUERY_STRING']) ? $_SERVER['QUERY_STRING'] : '',
        ]);
    }

    /** Unduh daftar akun baru (CSV, dibuka di Excel). Sandi hanya tampil di berkas ini. */
    private function csv(array $list)
    {
        $url = rtrim(base_url(), '/') . '/dosen/login';
        $out = "\xEF\xBB\xBF" . "No;Nama Dosen;Username;Password;Alamat Login\r\n";
        foreach ($list as $i => $r) {
            $cells = array($i + 1, $r[0], $r[1], $r[2], $url);
            $out .= implode(';', array_map(function ($c) {
                $c = (string) $c;
                if ($c !== '' && strpos('=+-@', $c[0]) !== false) {
                    $c = "'" . $c;
                }
                return '"' . str_replace('"', '""', $c) . '"';
            }, $cells)) . "\r\n";
        }
        $this->output->set_content_type('text/csv', 'UTF-8')
            ->set_header('Content-Disposition: attachment; filename="akun-dosen-' . date('Ymd-His') . '.csv"')
            ->set_header('Cache-Control: no-store')
            ->set_output($out);
    }

    /** Ekspor .xls (Excel XML Spreadsheet 2003): dibuka langsung di Excel/LibreOffice tanpa peringatan format. */
    private function xls(array $rows)
    {
        $x = function ($v, $num = false) {
            $v = (string) $v;
            if ($num && $v !== '' && is_numeric($v)) {
                return '<Cell ss:StyleID="n"><Data ss:Type="Number">' . $v . '</Data></Cell>';
            }
            return '<Cell><Data ss:Type="String">' . htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</Data></Cell>';
        };
        $head = array('No', 'Nama Dosen', 'Username', 'No. HP / WhatsApp', 'Status', 'Booking Aktif/Selesai', 'Jadwal Mendatang', 'Login Terakhir');
        $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<?mso-application progid="Excel.Sheet"?>' . "\n"
            . '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'
            . '<Styles><Style ss:ID="Default"><Font ss:FontName="Cambria" ss:Size="11"/></Style>'
            . '<Style ss:ID="h"><Font ss:FontName="Cambria" ss:Size="11" ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#5c0a0a" ss:Pattern="Solid"/><Alignment ss:Vertical="Center" ss:WrapText="1"/></Style>'
            . '<Style ss:ID="t"><Font ss:FontName="Cambria" ss:Size="14" ss:Bold="1" ss:Color="#5c0a0a"/></Style>'
            . '<Style ss:ID="n"><Alignment ss:Horizontal="Center"/></Style></Styles>'
            . '<Worksheet ss:Name="Data Dosen"><Table>'
            . '<Column ss:Width="32"/><Column ss:Width="260"/><Column ss:Width="150"/><Column ss:Width="120"/><Column ss:Width="60"/><Column ss:Width="110"/><Column ss:Width="100"/><Column ss:Width="120"/>'
            . '<Row ss:Height="22"><Cell ss:StyleID="t" ss:MergeAcross="7"><Data ss:Type="String">Data Dosen - ' . htmlspecialchars(setting('app_name', 'AMNI ClassBook'), ENT_XML1 | ENT_QUOTES, 'UTF-8') . ' (per ' . date('d-m-Y H:i') . ')</Data></Cell></Row>'
            . '<Row ss:Height="24">';
        foreach ($head as $h) {
            $out .= '<Cell ss:StyleID="h"><Data ss:Type="String">' . $h . '</Data></Cell>';
        }
        $out .= '</Row>';
        foreach ($rows as $i => $r) {
            $out .= '<Row>' . $x($i + 1, true) . $x($r['name']) . $x($r['username']) . $x($r['whatsapp'] ? wa_display($r['whatsapp']) : '')
                . $x($r['is_active'] ? 'Aktif' : 'Nonaktif') . $x($r['total_bookings'], true) . $x($r['upcoming'], true)
                . $x($r['last_login'] ? dt_id($r['last_login']) : '') . '</Row>';
        }
        $out .= '</Table><WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel"><FreezePanes/><FrozenNoSplit/><SplitHorizontal>2</SplitHorizontal><TopRowBottomPane>2</TopRowBottomPane><ActivePane>2</ActivePane></WorksheetOptions></Worksheet></Workbook>';
        $this->output->set_content_type('application/vnd.ms-excel', 'UTF-8')
            ->set_header('Content-Disposition: attachment; filename="data-dosen-' . date('Ymd') . '.xls"')
            ->set_header('Cache-Control: no-store')
            ->set_output($out);
    }
}
