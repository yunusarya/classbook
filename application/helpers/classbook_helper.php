<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * AMNI ClassBook - fungsi bantu tampilan & format (dipakai View dan Controller).
 * Tidak ada akses SQL di sini; data diambil lewat Model/Library.
 */


if (! function_exists('e')) {
    function e($v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

/** URL internal: menghapus akhiran ".php" lama agar tautan memakai rute MVC. */
function url(string $path = ''): string
{
    $path = preg_replace('/\.php(?=\?|#|$)/', '', ltrim($path, '/'));
    $path = preg_replace('~(^|/)index(?=\?|#|$)~', '', $path);
    return site_url(ltrim($path, '/'));
}

function asset(string $path): string
{
    return base_url('assets/' . ltrim($path, '/')) . '?v=' . APP_VERSION;
}

function go(string $path)
{
    $u = preg_match('~^https?://~i', $path) ? $path : url($path);
    if (!headers_sent()) {
        header('Location: ' . $u, true, 302);
    }
    exit;
}

function setting(string $key, $default = null)
{
    return SettingModel::value($key, $default);
}

function is_post(): bool
{
    return isset($_SERVER['REQUEST_METHOD']) && strtoupper($_SERVER['REQUEST_METHOD']) === 'POST';
}

function post(string $key, string $default = ''): string
{
    $v = get_instance()->input->post($key);
    return ($v === null || is_array($v)) ? $default : trim((string) $v);
}

function get_str(string $key, string $default = ''): string
{
    $v = get_instance()->input->get($key);
    return ($v === null || is_array($v)) ? $default : trim((string) $v);
}

function oldv(string $key, $default = ''): string
{
    $v = get_instance()->input->post($key);
    return ($v === null || is_array($v)) ? (string) $default : (string) $v;
}

function str_length(string $s): int
{
    return mb_strlen($s, 'UTF-8');
}

function str_cut(string $s, int $len): string
{
    return str_length($s) <= $len ? $s : mb_substr($s, 0, $len - 1, 'UTF-8') . '…';
}

function now_dt(): string
{
    return date('Y-m-d H:i:s');
}

/* ---------- Flash ---------- */

function flash(string $type, string $message): void
{
    get_instance()->session->set_flashdata('fl_' . bin2hex(random_bytes(3)), ['type' => $type, 'msg' => $message]);
}

function flash_render(): string
{
    $out = '';
    foreach ((array) get_instance()->session->flashdata() as $k => $f) {
        if (strpos((string) $k, 'fl_') === 0 && is_array($f) && isset($f['msg'])) {
            $out .= '<div class="alert alert-' . e($f['type']) . '" role="alert">' . e($f['msg']) . '</div>';
        }
    }
    return $out;
}

/* ---------- Tanggal & waktu (Bahasa Indonesia) ---------- */

function hari_id(int $n): string
{
    $h = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    return $h[$n] ?? '';
}

function bulan_id(int $n): string
{
    $b = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $b[$n] ?? '';
}

function tgl_id(?string $date, bool $withDay = true): string
{
    $ts = $date ? strtotime($date) : false;
    if ($ts === false) {
        return '-';
    }
    $s = (int) date('j', $ts) . ' ' . bulan_id((int) date('n', $ts)) . ' ' . date('Y', $ts);
    return $withDay ? hari_id((int) date('N', $ts)) . ', ' . $s : $s;
}

function tgl_pendek(?string $date): string
{
    $ts = $date ? strtotime($date) : false;
    return $ts === false ? '-' : date('d/m/Y', $ts);
}

function dt_id(?string $dt): string
{
    $ts = $dt ? strtotime($dt) : false;
    return $ts === false ? '-' : tgl_id(date('Y-m-d', $ts), false) . ' ' . date('H:i', $ts);
}

function hm(?string $t): string
{
    return $t === null ? '' : substr((string) $t, 0, 5);
}

function minutes(string $hm): int
{
    $p = explode(':', $hm);
    return ((int) ($p[0] ?? 0)) * 60 + (int) ($p[1] ?? 0);
}

function fmt_minutes(int $m): string
{
    return sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
}

function valid_date(string $d): bool
{
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
}

function valid_hm(string $t): bool
{
    return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t);
}

function hours_between(string $start, string $end): float
{
    return (minutes(hm($end)) - minutes(hm($start))) / 60;
}

function fmt_hours(float $h): string
{
    $s = rtrim(rtrim(number_format($h, 1, ',', '.'), '0'), ',');
    return $s === '' ? '0' : $s;
}

/* ---------- Pengaturan operasional ---------- */

function campus_options(): array
{
    $out = [];
    foreach (preg_split('/\r\n|\r|\n/', (string) setting('campus_options', "Kampus 1\nKampus 2")) as $l) {
        $l = trim($l);
        if ($l !== '' && ! in_array($l, $out, true)) {
            $out[] = $l;
        }
    }
    return $out ?: ['Kampus 1', 'Kampus 2'];
}

function open_days(): array
{
    $d = array_filter(array_map('intval', explode(',', (string) setting('open_days', '1,2,3,4,5,6,7'))), static fn ($n) => $n >= 1 && $n <= 7);
    return $d ? array_values($d) : [1, 2, 3, 4, 5, 6, 7];
}

function is_open_day(string $date): bool
{
    return in_array((int) date('N', strtotime($date)), open_days(), true);
}

/** Pilihan jam format 24 jam (00:00–23:30), bukan AM/PM; nilai di luar kelipatan tetap ditampilkan. */
function hour24_select(string $name, string $value, string $id = '', int $step = 30, bool $required = true): string
{
    $opts = array();
    for ($m = 0; $m < 1440; $m += $step) {
        $opts[] = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
    }
    if ($value !== '' && valid_hm($value) && ! in_array($value, $opts, true)) {
        $opts[] = $value;
        sort($opts);
    }
    $h = '<select name="' . e($name) . '"' . ($id !== '' ? ' id="' . e($id) . '"' : '') . ($required ? ' required' : '') . '>';
    if (! $required) {
        $h .= '<option value="">—</option>';
    }
    foreach ($opts as $o) {
        $h .= '<option value="' . $o . '"' . ($o === $value ? ' selected' : '') . '>' . $o . '</option>';
    }
    return $h . '</select>';
}

/** Buku kerja Excel (.xls, XML Spreadsheet 2003). $sheets: [['name','title','head'=>[],'widths'=>[],'rows'=>[[...]]]]; angka murni diberi tipe Number. */
function xls_workbook(array $sheets): string
{
    $x = function ($t) {
        return htmlspecialchars((string) $t, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    };
    $o = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<?mso-application progid="Excel.Sheet"?>' . "\n"
        . '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'
        . '<Styles><Style ss:ID="Default"><Font ss:FontName="Cambria" ss:Size="11"/></Style>'
        . '<Style ss:ID="h"><Font ss:FontName="Cambria" ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#472f34" ss:Pattern="Solid"/><Alignment ss:Vertical="Center" ss:WrapText="1"/></Style>'
        . '<Style ss:ID="t"><Font ss:FontName="Cambria" ss:Size="14" ss:Bold="1" ss:Color="#472f34"/></Style>'
        . '<Style ss:ID="n"><Alignment ss:Horizontal="Center"/></Style></Styles>';
    foreach ($sheets as $sh) {
        $cols = count($sh['head']);
        $o .= '<Worksheet ss:Name="' . $x(mb_substr($sh['name'], 0, 31)) . '"><Table>';
        foreach ($sh['widths'] as $w) {
            $o .= '<Column ss:Width="' . (int) $w . '"/>';
        }
        $o .= '<Row ss:Height="22"><Cell ss:StyleID="t" ss:MergeAcross="' . ($cols - 1) . '"><Data ss:Type="String">' . $x($sh['title']) . '</Data></Cell></Row><Row ss:Height="26">';
        foreach ($sh['head'] as $h) {
            $o .= '<Cell ss:StyleID="h"><Data ss:Type="String">' . $x($h) . '</Data></Cell>';
        }
        $o .= '</Row>';
        foreach ($sh['rows'] as $r) {
            $o .= '<Row>';
            foreach ($r as $v) {
                $o .= is_int($v) || is_float($v)
                    ? '<Cell ss:StyleID="n"><Data ss:Type="Number">' . $v . '</Data></Cell>'
                    : '<Cell><Data ss:Type="String">' . $x($v) . '</Data></Cell>';
            }
            $o .= '</Row>';
        }
        $o .= '</Table><WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel"><FreezePanes/><FrozenNoSplit/><SplitHorizontal>2</SplitHorizontal><TopRowBottomPane>2</TopRowBottomPane><ActivePane>2</ActivePane></WorksheetOptions></Worksheet>';
    }
    return $o . '</Workbook>';
}

/** Isian tanggal berformat hh/bb/tttt dengan kalender; nilai terkirim tetap ISO (tttt-bb-hh) lewat input tanggal tersembunyi. */
function dmy_input(string $name, string $iso, string $id = ''): string
{
    $iso = valid_date($iso) ? $iso : '';
    $txt = $iso !== '' ? date('d/m/Y', strtotime($iso)) : '';
    $id = $id !== '' ? $id : $name;
    return '<span class="dmy" data-dmy><input type="text" id="' . e($id) . '" class="dmy-text" inputmode="numeric" maxlength="10" placeholder="hh/bb/tttt" autocomplete="off" value="' . e($txt) . '" data-dmy-text>'
        . '<input type="date" name="' . e($name) . '" class="dmy-native" tabindex="-1" aria-hidden="true" value="' . e($iso) . '" data-dmy-iso>'
        . '<button type="button" class="dmy-btn" data-dmy-btn aria-label="Buka kalender" title="Pilih tanggal">&#128197;</button></span>';
}

function slot_step(): int
{
    $s = (int) setting('slot_minutes', 60);
    return in_array($s, [15, 30, 60], true) ? $s : 60;
}

function time_slots(): array
{
    $open = minutes((string) setting('open_time', '07:00'));
    $close = minutes((string) setting('close_time', '21:00'));
    $out = [];
    for ($m = $open; $m <= $close; $m += slot_step()) {
        $out[] = fmt_minutes($m);
    }
    return $out;
}

/** Pilihan Kelas taruna: A sampai G. */
function class_group_options(): array
{
    return ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
}

function class_group_valid($v): bool
{
    return in_array((string) $v, class_group_options(), true);
}

function class_group_select(string $id, string $selected, bool $required, string $blank = '— Pilih kelas —'): string
{
    $h = '<select id="' . e($id) . '" name="' . e($id) . '"' . ($required ? ' required' : '') . '><option value="">' . e($blank) . '</option>';
    foreach (class_group_options() as $g) {
        $h .= '<option value="' . $g . '"' . ($selected === $g ? ' selected' : '') . '>Kelas ' . $g . '</option>';
    }
    return $h . '</select>';
}

function semester_options(): array
{
    return range(1, 8);
}

/* ---------- WhatsApp ---------- */

function normalize_wa(string $raw): string
{
    $n = preg_replace('/\D+/', '', $raw);
    if ($n === '') {
        return '';
    }
    if (strpos($n, '0') === 0) {
        $n = '62' . substr($n, 1);
    } elseif (strpos($n, '8') === 0) {
        $n = '62' . $n;
    }
    return (strpos($n, '62') !== 0 || strlen($n) < 10 || strlen($n) > 15) ? '' : $n;
}

function wa_display(?string $n): string
{
    $n = (string) $n;
    if ($n === '') {
        return '-';
    }
    return strpos($n, '62') === 0 ? '0' . substr($n, 2) : $n;
}

function wa_link(?string $n, string $message = ''): string
{
    $n = (string) $n;
    return $n === '' ? '#' : 'https://wa.me/' . $n . ($message !== '' ? '?text=' . rawurlencode($message) : '');
}

function wa_default_template(): string
{
    return 'Halo {nama} (NIM {nim}), ini admin AMNI ClassBook. ';
}

function wa_message_for_taruna(array $t): string
{
    $tpl = (string) setting('wa_template', wa_default_template());
    if (trim($tpl) === '') {
        $tpl = wa_default_template();
    }
    return strtr($tpl, [
        '{nama}' => (string) ($t['name'] ?? ''), '{nim}' => (string) ($t['nim'] ?? ''),
        '{kelas}' => (string) ($t['program_name'] ?? ''), '{semester}' => (string) ($t['semester'] ?? ''),
    ]);
}

function wa_icon_button(?string $number, string $message, string $title = 'Kirim pesan WhatsApp'): string
{
    $number = (string) $number;
    if ($number === '') {
        return '<span class="muted" title="Nomor WhatsApp belum diisi">-</span>';
    }
    $svg = '<svg viewBox="0 0 32 32" width="26" height="26" aria-hidden="true" focusable="false">'
        . '<circle cx="16" cy="16" r="16" fill="#25D366"/>'
        . '<path d="M16 6.8a9.2 9.2 0 0 0-7.9 13.9L6.8 25.2l4.6-1.2A9.2 9.2 0 1 0 16 6.8z" fill="none" stroke="#fff" stroke-width="2" stroke-linejoin="round"/>'
        . '<path d="M12.6 12.2c.3-.6.6-.6.9-.6h.6c.2 0 .4.1.5.4l.8 1.9c.1.3 0 .5-.1.7l-.5.6c-.2.2-.2.4-.1.6.6 1.1 1.5 2 2.7 2.6.2.1.4.1.6-.1l.7-.8c.2-.2.4-.3.7-.2l1.8.8c.3.1.4.3.4.5 0 .8-.5 1.5-1.2 1.9-.7.4-1.6.4-2.4.1-3-1.1-5.3-3.1-6.4-6-.3-.8-.1-1.7.4-2.4z" fill="#fff"/>'
        . '</svg>';
    return '<a class="wa-btn" href="' . e(wa_link($number, $message)) . '" target="_blank" rel="noopener noreferrer" title="' . e($title) . '" aria-label="' . e($title) . '">' . $svg . '</a>';
}

function wa_peer_button(array $me, array $b): string
{
    if (setting('taruna_wa_visible', '1') !== '1' || (int) ($b['taruna_id'] ?? 0) === (int) ($me['id'] ?? -1)) {
        return '';
    }
    $msg = 'Halo ' . $b['taruna_name'] . ', saya ' . $me['name'] . ' (NIM ' . $me['nim'] . ')'
        . ' melihat di ' . setting('app_name', 'AMNI ClassBook') . ' Anda memakai ' . ($b['room_name'] ?? 'ruang') . ' pada '
        . tgl_pendek($b['booking_date'] ?? date('Y-m-d')) . ' pukul ' . hm($b['start_time']) . '–' . hm($b['end_time']) . '. ';
    return wa_icon_button($b['whatsapp'] ?? '', $msg, 'Chat WhatsApp ke ' . $b['taruna_name']);
}

/** Pesan WA dari admin ke taruna terkait sebuah booking. */
function wa_booking_admin_button(array $b): string
{
    $msg = 'Halo ' . ($b['taruna_name'] ?? '') . ' (NIM ' . ($b['nim'] ?? '') . '), ini admin ' . setting('app_name', 'AMNI ClassBook')
        . ' terkait booking ' . ($b['code'] ?? '') . ' (' . ($b['room_name'] ?? 'ruang') . ', ' . tgl_pendek($b['booking_date'] ?? date('Y-m-d'))
        . ' pukul ' . hm($b['start_time']) . '–' . hm($b['end_time']) . '). ';
    return wa_icon_button($b['whatsapp'] ?? '', $msg, 'Kirim WhatsApp ke ' . ($b['taruna_name'] ?? 'taruna'));
}

/** Pesan WA taruna -> dosen (format baku ClassBook). */
function wa_lecturer_message(array $b, ?array $sender = null): string
{
    $prodi = ! empty($b['is_combined']) && ! empty($b['combined_label'])
        ? 'Kelas gabungan - ' . $b['combined_label']
        : trim(($b['program_name'] ?? '-') . (! empty($b['semester']) ? ' Semester ' . (int) $b['semester'] : '') . (! empty($b['class_group']) ? ' Kelas ' . $b['class_group'] : ''));
    $gedung = ($b['room_name'] ?? '-') . (! empty($b['campus']) ? ' (' . $b['campus'] . ')' : '');
    $jam = tgl_id($b['booking_date'] ?? date('Y-m-d')) . ', ' . hm($b['start_time']) . '–' . hm($b['end_time']) . ' WIB';
    $from = $sender ? ' Saya ' . $sender['name'] . ' (NIM ' . $sender['nim'] . ').' : '';
    return 'Selamat ' . greeting_time() . ', Bapak/Ibu ' . $b['lecturer_name'] . '.' . $from . ' Berikut informasi jadwal kuliah:' . "\n\n"
        . 'Kuliah Matkul : ' . (($b['course_name'] ?? '') !== '' ? $b['course_name'] : '-') . "\n"
        . 'Prodi : ' . $prodi . "\n"
        . 'di Gedung/kelas : ' . $gedung . "\n"
        . 'Jam : ' . $jam . "\n\n"
        . 'Terima kasih.' . "\n\n"
        . '_Pesan ini dikirimkan otomatis dari Aplikasi ClassBook UNIMAR AMNI_';
}

/** Ikon WA ke dosen (dari taruna atau admin); kosong bila dosen belum punya nomor HP. */
function wa_lecturer_button(array $b, string $from = 'taruna'): string
{
    $n = (string) ($b['lecturer_wa'] ?? '');
    if ($n === '' || empty($b['lecturer_name'])) {
        return '';
    }
    if ($from === 'taruna') {
        $msg = wa_lecturer_message($b, CbAuth::taruna());
    } else {
        $when = tgl_pendek($b['booking_date'] ?? date('Y-m-d')) . ' pukul ' . hm($b['start_time']) . '–' . hm($b['end_time']);
        $course = ($b['course_name'] ?? '') !== '' ? $b['course_name'] : 'perkuliahan';
        $msg = 'Selamat ' . greeting_time() . ', Bapak/Ibu ' . $b['lecturer_name'] . '. Kami dari ' . setting('app_name', 'AMNI ClassBook') . ' terkait jadwal ' . $course . ' (' . ($b['room_name'] ?? 'ruang') . ', ' . $when . '). ';
    }
    return wa_icon_button($n, $msg, 'Kirim WhatsApp ke ' . $b['lecturer_name']);
}

/** Ikon WA dosen -> ketua kelas (taruna pemesan). */
function wa_dosen_taruna_button(array $b): string
{
    $d = CbAuth::dosen();
    $msg = 'Selamat ' . greeting_time() . ', ' . ($b['taruna_name'] ?? '') . ' (NIM ' . ($b['nim'] ?? '') . '). Saya ' . ($d['name'] ?? 'dosen')
        . ', terkait mata kuliah ' . (($b['course_name'] ?? '') !== '' ? $b['course_name'] : 'perkuliahan') . ' di ' . ($b['room_name'] ?? 'ruang') . ', '
        . tgl_pendek($b['booking_date'] ?? date('Y-m-d')) . ' pukul ' . hm($b['start_time']) . '–' . hm($b['end_time']) . '. ';
    return wa_icon_button($b['whatsapp'] ?? '', $msg, 'Kirim WhatsApp ke ' . ($b['taruna_name'] ?? 'ketua kelas'));
}

function greeting_time(): string
{
    $h = (int) date('G');
    return $h < 11 ? 'pagi' : ($h < 15 ? 'siang' : ($h < 18 ? 'sore' : 'malam'));
}

/** Nomor WA admin (format 62...) atau '' bila belum diisi. */
function admin_wa_number(): string
{
    return preg_replace('/\D/', '', (string) setting('admin_wa', ''));
}

/** Tautan WA taruna -> admin, dengan identitas dan konteks terisi otomatis. */
function wa_admin_link(array $me, string $context = ''): string
{
    $n = admin_wa_number();
    if ($n === '') {
        return '';
    }
    $msg = 'Halo Admin ' . setting('app_name', 'AMNI ClassBook') . ', saya ' . ($me['name'] ?? '') . ' (NIM ' . ($me['nim'] ?? '') . ')'
        . ($context !== '' ? ', ' . $context : '') . '. ';
    return wa_link($n, $msg);
}

/** Tombol berlabel "Hubungi Admin" (ikon WA) untuk taruna. */
function wa_admin_button(array $me, string $context = '', string $label = 'Hubungi Admin via WhatsApp'): string
{
    $href = wa_admin_link($me, $context);
    if ($href === '') {
        return '';
    }
    return '<a class="btn btn-outline wa-admin" href="' . e($href) . '" target="_blank" rel="noopener noreferrer">'
        . '<svg viewBox="0 0 32 32" width="20" height="20" aria-hidden="true" focusable="false"><circle cx="16" cy="16" r="16" fill="#25D366"/><path d="M16 6.8a9.2 9.2 0 0 0-7.9 13.9L6.8 25.2l4.6-1.2A9.2 9.2 0 1 0 16 6.8z" fill="none" stroke="#fff" stroke-width="2" stroke-linejoin="round"/><path d="M12.6 12.2c.3-.6.6-.6.9-.6h.6c.2 0 .4.1.5.4l.8 1.9c.1.3 0 .5-.1.7l-.5.6c-.2.2-.2.4-.1.6.6 1.1 1.5 2 2.7 2.6.2.1.4.1.6-.1l.7-.8c.2-.2.4-.3.7-.2l1.8.8c.3.1.4.3.4.5 0 .8-.5 1.5-1.2 1.9-.7.4-1.6.4-2.4.1-3-1.1-5.3-3.1-6.4-6-.3-.8-.1-1.7.4-2.4z" fill="#fff"/></svg> '
        . e($label) . '</a>';
}

/* ---------- Pagination & query string ---------- */

function paginate(int $total, int $perPage, int $page): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    return ['page' => $page, 'pages' => $pages, 'per' => $perPage, 'offset' => ($page - 1) * $perPage, 'total' => $total];
}

function qs(array $override = [], array $drop = []): string
{
    $q = (array) get_instance()->input->get();
    foreach ($drop as $d) {
        unset($q[$d]);
    }
    foreach ($override as $k => $v) {
        if ($v === null || $v === '') {
            unset($q[$k]);
        } else {
            $q[$k] = $v;
        }
    }
    return $q ? '?' . http_build_query($q) : '?';
}

function pager_html(array $p): string
{
    if ($p['pages'] <= 1) {
        return '';
    }
    $cur = $p['page'];
    $link = static fn ($n, $label, $cls = '') => '<a class="page ' . $cls . '" href="' . e(qs(['page' => $n])) . '">' . $label . '</a>';
    $h = '<nav class="pagination" aria-label="Halaman">';
    if ($cur > 1) {
        $h .= $link($cur - 1, '&laquo;');
    }
    $start = max(1, $cur - 2);
    $end = min($p['pages'], $cur + 2);
    if ($start > 1) {
        $h .= $link(1, '1') . ($start > 2 ? '<span class="page gap">…</span>' : '');
    }
    for ($i = $start; $i <= $end; $i++) {
        $h .= $link($i, (string) $i, $i === $cur ? 'active' : '');
    }
    if ($end < $p['pages']) {
        $h .= ($end < $p['pages'] - 1 ? '<span class="page gap">…</span>' : '') . $link($p['pages'], (string) $p['pages']);
    }
    if ($cur < $p['pages']) {
        $h .= $link($cur + 1, '&raquo;');
    }
    return $h . '</nav>';
}

/* ---------- Lain-lain ---------- */

function slugify(string $s): string
{
    return trim(preg_replace('/[^a-z0-9]+/', '_', strtolower(trim($s))), '_');
}

/** Hanya path internal relatif; menolak URL absolut / protokol / "..". */
function safe_next(string $next): string
{
    if (strpos($next, '//') === 0 || strpos($next, '\\') !== false) {
        return '';
    }
    $next = ltrim($next, '/');
    if ($next === '' || strpos($next, '..') !== false || strpos($next, '//') !== false || strpos($next, ':') !== false || strpos($next, '\\') !== false) {
        return '';
    }
    return preg_match('~^[A-Za-z0-9_\-./?=&%]+$~', $next) ? $next : '';
}

function status_label(string $s): string
{
    return ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan', 'selesai' => 'Selesai'][$s] ?? $s;
}

function status_badge(string $s): string
{
    $cls = ['pending' => 'warn', 'approved' => 'ok', 'rejected' => 'bad', 'cancelled' => 'muted', 'selesai' => 'muted'];
    return '<span class="badge badge-' . ($cls[$s] ?? 'muted') . '">' . e(status_label($s)) . '</span>';
}

function csv_safe($v): string
{
    $v = (string) $v;
    return ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false) ? "'" . $v : $v;
}

function chart_attr(array $cfg): string
{
    return e(json_encode($cfg, JSON_UNESCAPED_UNICODE));
}

function fill_days(string $from, string $to, array $data): array
{
    $out = [];
    for ($ts = strtotime($from), $end = strtotime($to); $ts <= $end; $ts = strtotime('+1 day', $ts)) {
        $d = date('Y-m-d', $ts);
        $out[$d] = $data[$d] ?? 0;
    }
    return $out;
}

/* ---------- Komponen tampilan ---------- */

function logo_html(int $size = 40): string
{
    if (is_file(FCPATH . 'assets/img/logo.png')) {
        return '<img src="' . e(asset('img/logo.png')) . '" width="' . $size . '" height="' . $size . '" alt="Logo" class="logo-img">';
    }
    return '<svg class="logo-svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 48 48" aria-hidden="true">'
        . '<rect width="48" height="48" rx="11" fill="#472f34"/>'
        . '<path d="M12 14h13a5 5 0 0 1 0 10H12zM12 24h15a5 5 0 0 1 0 10H12z" fill="none" stroke="#ffd54a" stroke-width="3.2" stroke-linejoin="round"/>'
        . '</svg>';
}

function can_edit(): bool
{
    return Roles::canEdit();
}

/** Apakah akun panel yang sedang login memiliki hak akses tertentu (mis. 'booking_edit'). */
function can_do(string $key): bool
{
    return Roles::has($key);
}

/** Tabel kotak centang hak akses: baris = fitur, kolom = Lihat / Edit. */
function perm_grid(array $sel, string $idp = 'p'): string
{
    $h = '<table class="table perm-grid"><thead><tr><th>Fitur</th><th>Lihat</th><th>Edit</th></tr></thead><tbody>';
    foreach (Roles::features() as $f => $def) {
        $h .= '<tr><td>' . e($def[0]) . '</td>';
        $h .= '<td><label class="check"><input type="checkbox" name="perms[]" value="' . $f . '_view" data-perm-view="' . e($idp . $f) . '"' . (in_array($f . '_view', $sel, true) ? ' checked' : '') . '> lihat</label></td>';
        $h .= '<td>' . ($def[1] ? '<label class="check"><input type="checkbox" name="perms[]" value="' . $f . '_edit" data-perm-edit="' . e($idp . $f) . '"' . (in_array($f . '_edit', $sel, true) ? ' checked' : '') . '> edit</label>' : '<span class="hint">&ndash;</span>') . '</td></tr>';
    }
    return $h . '</tbody></table>';
}

function nav_items(string $area): array
{
    if ($area === 'admin') {
        $all = [
            ['dashboard', 'admin', 'Dashboard'], ['bookings', 'admin/bookings', 'Data Booking'],
            ['schedule', 'admin/schedule', 'Jadwal Ruang'], ['damage', 'admin/damage_reports', 'Laporan Kerusakan'], ['loans', 'admin/loans', 'Barang Pinjaman'], ['damagedash', 'admin/damage_dashboard', 'Dashboard Kerusakan'], ['loandash', 'admin/loan_dashboard', 'Dashboard Peminjaman'], ['exams', 'admin/exams', 'Jadwal Ujian'], ['examdash', 'admin/exam_dashboard', 'Dashboard Ujian'], ['meetings', 'admin/meetings', 'Undangan Rapat'], ['attendance', 'admin/attendance', 'Kehadiran Dosen'], ['attrecap', 'admin/attendance_recap', 'Laporan Dosen'], ['reports', 'admin/reports', 'Laporan'],
            ['_sep', '', 'Master Data'],
            ['rooms', 'admin/rooms', 'Ruang Kelas'], ['buildings', 'admin/buildings', 'Gedung'], ['lecturers', 'admin/lecturers', 'Dosen'], ['assetsync', 'admin/asset_sync', 'Sinkron Aset'], ['taruna', 'admin/taruna', 'Data Taruna'],
            ['programs', 'admin/programs', 'Program Studi'], ['fields', 'admin/fields', 'Field Identitas'],
            ['_sep', '', 'Sistem'],
            ['wanotif', 'admin/wa', 'Notifikasi WA'], ['settings', 'admin/settings', 'Pengaturan'], ['admins', 'admin/admins', 'Akun Admin'],
        ];
        $allowed = Roles::menu(Roles::current());
        if ($allowed === null) {
            return $all;
        }
        return array_values(array_filter($all, function ($it) use ($allowed) {
            return in_array($it[0], $allowed, true);
        }));
    }
    if ($area === 'dosen') {
        return [
            ['home', 'dosen', 'Beranda'], ['teaching', 'dosen/teaching', 'Jadwal Mengajar'], ['history', 'dosen/history', 'Riwayat Mengajar'],
            ['schedule', 'dosen/schedule', 'Jadwal Ruang'], ['profile', 'dosen/profile', 'Profil Saya'],
        ];
    }
    return [
        ['search', 'taruna', 'Cari & Pesan'], ['schedule', 'taruna/schedule', 'Jadwal'],
        ['my', 'taruna/my', 'Booking Saya'], ['attendance', 'taruna/attendance', 'Kehadiran Dosen'], ['loan', 'taruna/loan', 'Pinjam Barang'], ['report', 'taruna/report', 'Lapor Kerusakan'], ['profile', 'taruna/profile', 'Profil'],
    ];
}

function time_select(string $name, string $selected, string $kind = 'start', string $id = ''): string
{
    $slots = time_slots();
    $kind === 'start' ? array_pop($slots) : array_shift($slots);
    $h = '<select name="' . e($name) . '"' . ($id !== '' ? ' id="' . e($id) . '"' : '') . ' data-time="' . e($kind) . '">';
    foreach ($slots as $s) {
        $h .= '<option value="' . e($s) . '"' . ($s === $selected ? ' selected' : '') . '>' . e($s) . '</option>';
    }
    return $h . '</select>';
}

/* ---------- Field identitas dinamis ---------- */

function field_type_labels(): array
{
    return ['text' => 'Teks singkat', 'number' => 'Angka', 'date' => 'Tanggal', 'textarea' => 'Teks panjang', 'select' => 'Pilihan (dropdown)'];
}

function field_options(array $f): array
{
    $out = [];
    foreach (preg_split('/\r\n|\r|\n/', (string) ($f['options'] ?? '')) as $l) {
        if (trim($l) !== '') {
            $out[] = trim($l);
        }
    }
    return $out;
}

function render_field(array $f, string $value = ''): string
{
    $name = 'cf[' . (int) $f['id'] . ']';
    $id = 'cf_' . (int) $f['id'];
    $req = $f['is_required'] ? ' required' : '';
    $h = '<div class="form-group"><label for="' . $id . '">' . e($f['label']) . ($f['is_required'] ? ' <span class="req">*</span>' : '') . '</label>';
    switch ($f['field_type']) {
        case 'number':
            $h .= '<input type="number" step="any" id="' . $id . '" name="' . $name . '" value="' . e($value) . '"' . $req . '>';
            break;
        case 'date':
            $h .= '<input type="date" id="' . $id . '" name="' . $name . '" value="' . e($value) . '"' . $req . '>';
            break;
        case 'textarea':
            $h .= '<textarea id="' . $id . '" name="' . $name . '" rows="3" maxlength="1000"' . $req . '>' . e($value) . '</textarea>';
            break;
        case 'select':
            $h .= '<select id="' . $id . '" name="' . $name . '"' . $req . '><option value="">— Pilih —</option>';
            foreach (field_options($f) as $o) {
                $h .= '<option value="' . e($o) . '"' . ($o === $value ? ' selected' : '') . '>' . e($o) . '</option>';
            }
            $h .= '</select>';
            break;
        default:
            $h .= '<input type="text" id="' . $id . '" name="' . $name . '" value="' . e($value) . '" maxlength="255"' . $req . '>';
    }
    return $h . '</div>';
}

/** Nilai custom field yang dikirim ulang (untuk menampilkan kembali form setelah galat). */
function cf_posted(array $f, array $fallback = []): string
{
    $cf = get_instance()->input->post('cf');
    if (is_array($cf) && isset($cf[$f['id']]) && ! is_array($cf[$f['id']])) {
        return (string) $cf[$f['id']];
    }
    return (string) ($fallback[(int) $f['id']] ?? '');
}

/** Tabel jadwal ruang. $rooms & $bookings disiapkan Controller/Model. */
/** Ruang ujian 1-3 sebagai baris tambahan pada grid jadwal ruang (id semu >= 900001). */
function exam_grid_rooms(): array
{
    $o = array();
    foreach (ExamModel::ROOMS as $k => $l) {
        $o[] = array('id' => 900000 + $k, 'name' => $l);
    }
    return $o;
}

/** Ujian pada tanggal tertentu dalam bentuk mirip booking agar tampil di grid. */
function exam_grid_items(string $date): array
{
    $o = array();
    foreach ((new ExamModel())->onDate($date) as $x) {
        $o[] = array(
            'id' => (int) $x['id'], 'is_exam' => true, 'room_id' => 900000 + (int) $x['room'], 'start_time' => $x['start_time'], 'end_time' => $x['end_time'],
            'status' => 'approved', 'taruna_name' => 'Ujian: ' . $x['student_name'], 'nim' => $x['nim'], 'course_name' => $x['title'],
            'lecturer_name' => implode(', ', array_filter(array($x['ex1_name'], $x['ex2_name'], $x['ex3_name']))), 'purpose' => '',
        );
    }
    return $o;
}

function schedule_grid_html(array $rooms, array $bookings, bool $showWho = false, bool $isAdmin = false, string $area = ''): string
{
    if (! $rooms) {
        return '<div class="empty">Belum ada ruang kelas aktif.</div>';
    }
    $byRoom = [];
    foreach ($bookings as $b) {
        $byRoom[(int) $b['room_id']][] = $b;
    }
    $open = minutes((string) setting('open_time', '07:00'));
    $close = minutes((string) setting('close_time', '21:00'));
    $step = slot_step() === 60 ? 60 : 30;
    $cols = (int) ceil(($close - $open) / $step);

    $h = '<div class="table-wrap"><table class="grid-schedule"><thead><tr><th class="sticky">Ruang</th>';
    for ($c = 0; $c < $cols; $c++) {
        $m = $open + $c * $step;
        $h .= '<th class="' . ($m % 60 === 0 ? 'hour' : 'half') . '">' . ($m % 60 === 0 ? e(fmt_minutes($m)) : '') . '</th>';
    }
    $h .= '</tr></thead><tbody>';
    foreach ($rooms as $room) {
        $h .= '<tr><th class="sticky">' . e($room['name']) . '</th>';
        $list = $byRoom[(int) $room['id']] ?? [];
        $c = 0;
        while ($c < $cols) {
            $slotStart = $open + $c * $step;
            $slotEnd = $slotStart + $step;
            $hit = null;
            foreach ($list as $b) {
                if (minutes(hm($b['start_time'])) < $slotEnd && minutes(hm($b['end_time'])) > $slotStart) {
                    $hit = $b;
                    break;
                }
            }
            if (! $hit) {
                $h .= '<td class="free"></td>';
                $c++;
                continue;
            }
            $span = 1;
            while ($c + $span < $cols) {
                $ns = $open + ($c + $span) * $step;
                if (minutes(hm($hit['start_time'])) < $ns + $step && minutes(hm($hit['end_time'])) > $ns) {
                    $span++;
                } else {
                    break;
                }
            }
            $label = $showWho ? $hit['taruna_name'] . ($isAdmin ? ' (' . $hit['nim'] . ')' : '') : 'Terpakai';
            $tip = hm($hit['start_time']) . '–' . hm($hit['end_time']) . ($showWho ? ' · ' . $hit['taruna_name'] . ' · ' . trim(($hit['course_name'] ? $hit['course_name'] . ' - ' . $hit['lecturer_name'] . ' | ' : '') . $hit['purpose']) : '');
            $h .= '<td class="' . ($hit['status'] === 'pending' ? 'busy pending' : 'busy') . '" colspan="' . $span . '" title="' . e($tip) . '"><span>' . ($showWho && $area !== '' && empty($hit['is_exam']) ? borrower_link($hit, $area, $label) : (! empty($hit['is_exam']) && $area === 'admin' && can_do('exam_edit') ? '<a class="borrower-link" href="' . e(url('admin/exam_form?id=' . (int) $hit['id'])) . '">' . e($label) . '</a>' : e($label))) . '</span></td>';
            $c += $span;
        }
        $h .= '</tr>';
    }
    return $h . '</tbody></table></div><div class="legend"><span><i class="lg free"></i> Kosong</span><span><i class="lg busy"></i> Terpakai</span><span><i class="lg pending"></i> Menunggu persetujuan</span></div>';
}

/** Apakah kotak centang / field dikirim pada POST ini. */
function posted(string $key): bool
{
    return get_instance()->input->post($key) !== null;
}

if (!function_exists('cb_password_errors')) {
    /** Kebijakan password: 8–64 karakter, bukan NIM. */
    function cb_password_errors($pass, $nim = '')
    {
        $e = array();
        if (strlen($pass) < 8) {
            $e[] = 'Password minimal 8 karakter.';
        } elseif (strlen($pass) > 64) {
            $e[] = 'Password maksimal 64 karakter.';
        } elseif ($nim !== '' && strcasecmp($pass, $nim) === 0) {
            $e[] = 'Password tidak boleh sama dengan NIM.';
        }
        return $e;
    }
}
if (!function_exists('csrf_field')) {
    function csrf_field()
    {
        $ci = &get_instance();
        return '<input type="hidden" name="' . e($ci->security->get_csrf_token_name()) . '" value="' . e($ci->security->get_csrf_hash()) . '">';
    }
}


if (!function_exists('room_assets_html')) {
    /** Ringkasan isi ruang (aset) untuk taruna: dapat dibuka-tutup, dikelompokkan per jenis. */
    function room_assets_html(array $items, bool $open = false): string
    {
        if (!$items) {
            return '';
        }
        $groups = array();
        $total = 0;
        foreach ($items as $it) {
            $groups[$it['item_type'] !== '' ? $it['item_type'] : 'Lainnya'][] = $it;
            $total += max(0, (int) $it['qty']);
        }
        $h = '<details class="room-assets"' . ($open ? ' open' : '') . '><summary>Isi ruang <span class="muted">(' . count($items) . ' jenis barang)</span></summary>';
        foreach ($groups as $type => $rows) {
            $h .= '<div class="ra-group"><strong>' . e($type) . '</strong><ul>';
            foreach ($rows as $it) {
                $label = e($it['item_name']);
                $bits = array();
                if ((int) $it['qty'] > 1) {
                    $bits[] = (int) $it['qty'] . ' unit';
                }
                if ($it['brand'] !== null && trim($it['brand']) !== '' && trim($it['brand']) !== '-') {
                    $bits[] = e(trim($it['brand']));
                }
                if ($it['note'] !== null && trim($it['note']) !== '') {
                    $bits[] = e(trim($it['note']));
                }
                $h .= '<li>' . $label . ($bits ? ' <small>(' . implode(' · ', $bits) . ')</small>' : '');
                if ($it['condition_status'] !== 'Terpakai') {
                    $h .= ' <span class="badge badge-muted">' . e($it['condition_status']) . '</span>';
                }
                $h .= '</li>';
            }
            $h .= '</ul></div>';
        }
        return $h . '</details>';
    }
}

/** Rincian akun taruna per kelas pada booking kelas gabungan (pemesan ditandai). */
function combined_accounts(array $b): string
{
    if (! isset($b['members'])) {
        $b['members'] = (new BookingModel())->attachMembers(array($b))[0]['members'] ?? array();
    }
    $by = array();
    foreach ($b['members'] as $m) {
        $by[(string) ($m['class_label'] ?? '')][] = $m;
    }
    $h = '';
    foreach (explode(' + ', (string) $b['combined_label']) as $lab) {
        $names = array();
        foreach (array_slice($by[$lab] ?? array(), 0, 3) as $m) {
            $names[] = e($m['name']) . ($m['role'] === 'pemesan' ? ' <em>(pemesan)</em>' : '');
        }
        $more = count($by[$lab] ?? array()) - 3;
        $h .= '<br><small class="hint">' . e($lab) . ': ' . ($names ? implode(', ', $names) . ($more > 0 ? ' +' . $more . ' lainnya' : '') : '(belum ada akun)') . '</small>';
    }
    return $h;
}

function combined_badge(array $b, bool $block = true): string
{
    if (empty($b['is_combined']) || (string) ($b['combined_label'] ?? '') === '') {
        return '';
    }
    $parts = array_map('e', explode(' + ', (string) $b['combined_label']));
    $t = '<span class="chip chip-gold">Kelas gabungan' . (count($parts) > 1 ? ' (' . count($parts) . ')' : '') . '</span> <small>' . implode('<br>+ ', array_merge(array('') , $parts)) . '</small>';
    $t = str_replace('<small><br>', '<small>', $t);
    $t .= combined_accounts($b);
    return $block ? '<br>' . $t : $t;
}

/** Formulir Ganti Ruang (dipakai halaman taruna dan admin). */
function room_change_form(array $b, array $free, string $back): string
{
    $o = '<div class="card"><dl class="kv">'
        . '<dt>Kode</dt><dd>' . e($b['code']) . '</dd>'
        . '<dt>Tanggal</dt><dd>' . e(tgl_id($b['booking_date'])) . '</dd>'
        . '<dt>Jam</dt><dd>' . e(hm($b['start_time'])) . '–' . e(hm($b['end_time'])) . '</dd>'
        . '<dt>Ruang saat ini</dt><dd><strong>' . e($b['room_name']) . '</strong></dd></dl>';
    if (! $free) {
        return $o . '<p class="hint">Tidak ada ruang lain yang kosong pada tanggal dan jam tersebut.</p><a class="btn btn-outline" href="' . e(url($back)) . '">Kembali</a></div>';
    }
    $o .= '<form method="post">' . csrf_field() . '<input type="hidden" name="id" value="' . (int) $b['id'] . '">'
        . '<div class="form-group"><label>Pindah ke ruang (hanya ruang yang kosong pada jam ini)</label><select name="room_id" required>'
        . '<option value="">-- Pilih ruang --</option>';
    foreach ($free as $r) {
        $o .= '<option value="' . (int) $r['id'] . '">' . e($r['name']) . ((int) $r['capacity'] > 0 ? ' (kapasitas ' . (int) $r['capacity'] . ')' : '') . '</option>';
    }
    return $o . '</select></div><p class="hint">Hanya ruangan yang diganti; tanggal, jam, dan data lain tidak berubah.</p>'
        . '<div class="flex"><button class="btn" type="submit">Simpan Perubahan Ruang</button><a class="btn btn-outline" href="' . e(url($back)) . '">Batal</a></div></form></div>';
}

/** Tautan ke halaman detail peminjam. $area: admin | taruna | dosen. */
function borrower_link(array $b, string $area, ?string $label = null): string
{
    $paths = array('admin' => 'admin/booking_detail?id=', 'taruna' => 'taruna/detail?id=', 'dosen' => 'dosen/detail?id=');
    $name = $label ?? (string) ($b['taruna_name'] ?? '');
    if (! isset($paths[$area]) || empty($b['id'])) {
        return e($name);
    }
    return '<a class="borrower-link" href="' . e(url($paths[$area] . (int) $b['id'])) . '" title="Lihat detail peminjam">' . e($name) . '</a>';
}

/** Halaman detail peminjam + booking (hanya baca). */
function booking_detail_html(array $b, string $area, ?array $me = null): string
{
    if ($area === 'admin') {
        $wa = wa_booking_admin_button($b);
    } elseif ($area === 'dosen') {
        $wa = wa_dosen_taruna_button($b);
    } else {
        $wa = $me ? wa_peer_button($me, $b) : '';
    }
    $row = static function ($k, $v) {
        return '<dt>' . e($k) . '</dt><dd>' . $v . '</dd>';
    };
    $o = '<div class="card"><div class="card-head"><h2>Detail Peminjam</h2>' . status_badge($b['status']) . '</div><dl class="kv">';
    $o .= $row('Nama', '<strong>' . e($b['taruna_name']) . '</strong> ' . $wa);
    $o .= $row('NIM', e($b['nim']));
    $o .= $row('Program Studi / Kelas / Semester', e($b['program_name'] ?: '-') . ' / ' . e($b['class_group'] ?: '-') . ' / ' . (int) $b['semester']);
    $o .= '</dl></div><div class="card"><h3>Detail Booking</h3><dl class="kv">';
    $o .= $row('Kode', e($b['code']));
    $o .= $row('Ruang', e($b['room_name']) . ($b['floor'] !== null ? ' · Lantai ' . (int) $b['floor'] : ''));
    $o .= $row('Tanggal', e(tgl_id($b['booking_date'])));
    $o .= $row('Jam', e(hm($b['start_time'])) . ' – ' . e(hm($b['end_time'])));
    $o .= $row('Kampus', e($b['campus'] ?: '-'));
    $o .= $row('Mata Kuliah', e($b['course_name'] ?: '-') . (! empty($b['is_combined']) ? combined_badge($b) : ''));
    $o .= $row('Dosen', e($b['lecturer_name'] ?: '-') . ($b['lecturer_name'] ? ' ' . wa_lecturer_button($b, 'admin') : ''));
    if (! empty($b['is_combined'])) {
        $o .= $row('Kelas Gabungan', e($b['combined_label']) . combined_accounts($b));
    }
    $o .= $row('Keperluan', e($b['purpose']));
    if ($b['participants']) {
        $o .= $row('Peserta', (int) $b['participants'] . ' orang');
    }
    if ($area === 'admin' && $b['admin_note']) {
        $o .= $row('Catatan admin', e($b['admin_note']));
    }
    $back = array('admin' => 'admin/schedule', 'taruna' => 'taruna/schedule', 'dosen' => 'dosen/schedule')[$area] ?? '';
    return $o . '</dl></div><p><a class="btn btn-outline" href="' . e(url($back . '?date=' . $b['booking_date'])) . '">&laquo; Kembali ke jadwal</a></p>';
}

function loan_status_badge(string $s): string
{
    $cls = array('pending' => 'warn', 'approved' => 'info', 'returned' => 'ok', 'rejected' => 'bad', 'cancelled' => 'muted');
    return '<span class="badge badge-' . ($cls[$s] ?? 'muted') . '">' . e(LoanModel::STATUSES[$s] ?? $s) . '</span>';
}

/** Pilihan jam kelipatan 15 menit untuk ujian (06:00-22:00). */
function exam_time_select(string $name, string $selected): string
{
    $h = '<select name="' . e($name) . '" required>';
    for ($m = 6 * 60; $m <= 22 * 60; $m += 15) {
        $t = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
        $h .= '<option value="' . $t . '"' . ($t === $selected ? ' selected' : '') . '>' . $t . '</option>';
    }
    return $h . '</select>';
}

/** Pesan WA pemberitahuan sidang. $to: 'taruna' atau nomor penguji 1-3. */
function exam_wa_message(array $x, $to): string
{
    $who = $to === 'taruna' ? 'Yth. ' . $x['student_name'] . ',' : 'Yth. Bapak/Ibu ' . ($x['ex' . (int) $to . '_name'] ?? '') . ',';
    $intro = $to === 'taruna'
        ? 'Diberitahukan bahwa Anda dijadwalkan mengikuti ujian/sidang dengan rincian:'
        : 'Diberitahukan bahwa Anda dijadwalkan sebagai Dosen Penguji ' . (int) $to . ' pada ujian/sidang dengan rincian:';
    $lines = array($who, $intro, '',
        'Nama: ' . $x['student_name'], 'NIM: ' . $x['nim'], 'Prodi: ' . ($x['program_name'] ?: '-'), 'Judul: ' . $x['title'],
        'Ruang: ' . (ExamModel::ROOMS[(int) $x['room']] ?? '-'), 'Tanggal: ' . tgl_id($x['exam_date']), 'Jam: ' . hm($x['start_time']) . ' - ' . hm($x['end_time']) . ' WIB');
    foreach (array(1, 2, 3) as $n) {
        if (! empty($x['ex' . $n . '_name'])) {
            $lines[] = 'Dosen Penguji ' . $n . ': ' . $x['ex' . $n . '_name'];
        }
    }
    $lines[] = '';
    $lines[] = 'Mohon hadir tepat waktu. Terima kasih.';
    $lines[] = '(Pesan dari PPK UNIMAR AMNI melalui AMNI ClassBook)';
    return implode("\n", $lines);
}

/** Ikon WA ke taruna dan para penguji. */
function exam_wa_buttons(array $x): string
{
    $o = '<span class="wa-row"><small>Mhs</small> ' . wa_icon_button($x['student_wa'], exam_wa_message($x, 'taruna'), 'WA ke ' . $x['student_name']);
    foreach (array(1, 2, 3) as $n) {
        if (! empty($x['ex' . $n . '_name'])) {
            $o .= ' <small>P' . $n . '</small> ' . wa_icon_button($x['ex' . $n . '_wa'] ?? '', exam_wa_message($x, $n), 'WA ke ' . $x['ex' . $n . '_name']);
        }
    }
    return $o . '</span>';
}

function exam_status_badge(string $s): string
{
    $cls = array('terjadwal' => 'info', 'selesai' => 'ok', 'batal' => 'bad');
    return '<span class="badge badge-' . ($cls[$s] ?? 'muted') . '">' . e(ExamModel::STATUSES[$s] ?? $s) . '</span>';
}


/** Pesan WA undangan rapat untuk satu dosen. */
function meeting_wa_message(array $m, string $name): string
{
    $lines = array('Yth. Bapak/Ibu ' . $name . ',', 'Dengan hormat, mengundang Bapak/Ibu untuk menghadiri rapat:', '',
        'Perihal: ' . $m['subject'], 'Hari/Tanggal: ' . tgl_id($m['meet_date']),
        'Pukul: ' . hm($m['start_time']) . ' - ' . hm($m['end_time']) . ' WIB', 'Tempat: ' . $m['place']);
    if (! empty($m['note'])) {
        $lines[] = 'Keterangan: ' . $m['note'];
    }
    $lines[] = '';
    $lines[] = 'Mohon kehadiran tepat waktu. Terima kasih.';
    $lines[] = '(Pesan dari Sekretariat UNIMAR AMNI melalui AMNI ClassBook)';
    return implode("\n", $lines);
}

function meeting_status_badge(string $s): string
{
    $cls = array('terjadwal' => 'info', 'selesai' => 'ok', 'batal' => 'bad');
    return '<span class="badge badge-' . ($cls[$s] ?? 'muted') . '">' . e(MeetingModel::STATUSES[$s] ?? $s) . '</span>';
}
