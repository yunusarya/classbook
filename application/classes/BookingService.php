<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Aturan bisnis pemesanan ruang kelas. */
class BookingService
{
    private BookingModel $bookings;

    public function __construct()
    {
        $this->bookings = new BookingModel();
    }

    public function windowErrors(string $date, string $start, string $end, bool $admin = false): array
    {
        $err = [];
        if (! valid_date($date)) {
            return ['Tanggal tidak valid.'];
        }
        if (! valid_hm($start) || ! valid_hm($end)) {
            return ['Jam mulai atau jam selesai tidak valid.'];
        }
        $s = minutes($start);
        $e = minutes($end);
        if ($e <= $s) {
            return ['Jam selesai harus lebih besar dari jam mulai.'];
        }
        $open = minutes((string) setting('open_time', '07:00'));
        $close = minutes((string) setting('close_time', '21:00'));
        if (! $admin) {
            if ($s < $open || $e > $close) {
                $err[] = 'Jam pemakaian harus berada dalam jam operasional (' . hm((string) setting('open_time', '07:00')) . '–' . hm((string) setting('close_time', '21:00')) . ').';
            }
            if (($s - $open) % slot_step() !== 0 || ($e - $open) % slot_step() !== 0) {
                $err[] = 'Jam harus sesuai kelipatan ' . slot_step() . ' menit.';
            }
            $maxH = (int) setting('max_duration_hours', 4);
            if ($maxH > 0 && ($e - $s) > $maxH * 60) {
                $err[] = 'Durasi pemakaian maksimal ' . $maxH . ' jam per booking.';
            }
            $today = date('Y-m-d');
            if ($date < $today) {
                $err[] = 'Tanggal tidak boleh di masa lalu.';
            } elseif ($date === $today && $s <= minutes(date('H:i'))) {
                $err[] = 'Jam mulai sudah lewat. Pilih jam yang masih akan datang.';
            }
            $maxAdv = (int) setting('max_advance_days', 30);
            if ($maxAdv > 0 && $date > date('Y-m-d', strtotime('+' . $maxAdv . ' days'))) {
                $err[] = 'Booking hanya dapat dilakukan maksimal ' . $maxAdv . ' hari ke depan.';
            }
            if (! is_open_day($date)) {
                $err[] = 'Kampus tidak melayani peminjaman ruang pada hari ' . hari_id((int) date('N', strtotime($date))) . '.';
            }
        }
        return $err;
    }

    /** Ruang aktif beserta ketersediaan pada tanggal & rentang jam. */
    public function roomsWithAvailability(string $date, string $start, string $end, int $participants = 0, string $campus = ''): array
    {
        $rooms = (new RoomModel())->activeForCampus($campus);
        $busy = [];
        foreach ($this->bookings->activeOnDate($date) as $r) {
            $busy[(int) $r['room_id']][] = $r;
        }
        $s = minutes($start);
        $e = minutes($end);
        foreach ($rooms as &$room) {
            $list = $busy[(int) $room['id']] ?? [];
            $room['day_busy'] = $list;
            $room['conflict'] = false;
            foreach ($list as $b) {
                if (minutes(hm($b['start_time'])) < $e && minutes(hm($b['end_time'])) > $s) {
                    $room['conflict'] = true;
                    break;
                }
            }
            $room['too_small'] = $participants > 0 && (int) $room['capacity'] > 0 && $participants > (int) $room['capacity'];
        }
        unset($room);
        return $rooms;
    }

    private function newCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        for ($try = 0; $try < 10; $try++) {
            $code = 'CB';
            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            if (! $this->bookings->codeExists($code)) {
                return $code;
            }
        }
        return 'CB' . strtoupper(bin2hex(random_bytes(4)));
    }

    /** @return array{ok:bool,error?:string,id?:int,code?:string,status?:string} */
    /** Sinkron anggota kelas gabungan; kegagalan tidak boleh membatalkan booking yang sudah tersimpan. */
    private function safeSync(int $id, int $bookerId, array $items): void
    {
        try {
            $this->bookings->syncMembers($id, $bookerId, $items);
        } catch (\Throwable $e) {
            log_message('error', 'sync_members booking#' . $id . ': ' . $e->getMessage());
        }
    }

    public function create(array $d, bool $admin = false): array
    {
        $errors = $this->windowErrors($d['date'], $d['start'], $d['end'], $admin);
        if ($errors) {
            return ['ok' => false, 'error' => implode(' ', $errors)];
        }
        if (trim((string) $d['purpose']) === '') {
            return ['ok' => false, 'error' => 'Keperluan peminjaman wajib diisi.'];
        }
        if (! $admin) {
            if (trim((string) ($d['lecturer'] ?? '')) === '') {
                return ['ok' => false, 'error' => 'Nama dosen wajib diisi.'];
            }
            if (trim((string) ($d['course'] ?? '')) === '') {
                return ['ok' => false, 'error' => 'Mata kuliah wajib diisi.'];
            }
            if (! in_array((string) ($d['campus'] ?? ''), campus_options(), true)) {
                return ['ok' => false, 'error' => 'Pilih kampus (' . implode(' / ', campus_options()) . ').'];
            }
            $max = (int) setting('max_active_bookings', 3);
            if ($max > 0 && $this->bookings->activeFutureCount((int) $d['taruna_id']) >= $max) {
                return ['ok' => false, 'error' => 'Anda sudah memiliki ' . $max . ' booking aktif. Batalkan atau tunggu salah satu selesai sebelum memesan lagi.'];
            }
        }
        if (! empty($d['combined'])) {
            $ce = self::combinedError((array) ($d['combined_items'] ?? []));
            if ($ce !== null) {
                return ['ok' => false, 'error' => $ce];
            }
        }
        if (! $admin) {
            $ids = array((int) $d['taruna_id']);
            if (! empty($d['combined'])) {
                foreach ((array) $d['combined_items'] as $it) {
                    foreach ($this->bookings->accountsForClass((int) $it['program'], (int) $it['semester'], (string) $it['class']) as $acc) {
                        $ids[] = (int) $acc['id'];
                    }
                }
            }
            foreach (array_unique($ids) as $tid) {
                $busy = $this->bookings->tarunaBusy($tid, $d['date'], $d['start'], $d['end']);
                if ($busy) {
                    $who = $tid === (int) $d['taruna_id'] ? 'Anda' : 'Salah satu kelas gabungan';
                    return ['ok' => false, 'error' => $who . ' sudah memiliki booking pada jam yang bersamaan (' . substr($busy['start_time'], 0, 5) . '–' . substr($busy['end_time'], 0, 5) . ', ' . $busy['room_name'] . ($busy['course_name'] ? ', ' . $busy['course_name'] : '') . '). Satu kelas tidak dapat mengikuti dua mata kuliah di jam yang sama.'];
                }
            }
        }
        $db = get_instance()->db;
        try {
            $db->trans_begin();
            $room = $this->bookings->lockRoom((int) $d['room_id']);
            if ($room && ! $admin && (string) $room['campus'] !== '' && (string) $room['campus'] !== (string) ($d['campus'] ?? '')) {
                $db->trans_rollback();
                return ['ok' => false, 'error' => 'Ruang ' . $room['name'] . ' berada di ' . $room['campus'] . '. Pilih kampus yang sesuai.'];
            }
            if (! $room || (! $room['is_active'] && ! $admin)) {
                $db->trans_rollback();
                return ['ok' => false, 'error' => 'Ruang kelas tidak tersedia.'];
            }
            $part = (int) ($d['participants'] ?? 0);
            if (! $admin && $part > 0 && (int) $room['capacity'] > 0 && $part > (int) $room['capacity']) {
                $db->trans_rollback();
                return ['ok' => false, 'error' => 'Jumlah peserta melebihi kapasitas ' . $room['name'] . ' (' . (int) $room['capacity'] . ' orang).'];
            }
            if ($this->bookings->conflicts((int) $d['room_id'], $d['date'], $d['start'], $d['end'])) {
                $db->trans_rollback();
                return ['ok' => false, 'error' => 'Maaf, ' . $room['name'] . ' baru saja dipesan pada jam tersebut. Silakan pilih ruang atau jam lain.'];
            }
            $status = $d['status'] ?? ((setting('auto_approve', '1') === '1') ? 'approved' : 'pending');
            // Pencatatan mundur oleh admin: kelas yang sudah berlalu langsung Selesai (tidak menahan booking taruna / meminta laporan kehadiran).
            $isPast = $d['date'] < date('Y-m-d') || ($d['date'] === date('Y-m-d') && minutes($d['end']) <= minutes(date('H:i')));
            if ($admin && $isPast && $status === 'approved') {
                $status = 'selesai';
            }
            $code = $this->newCode();
            $now = now_dt();
            $lect = trim((string) ($d['lecturer'] ?? ''));
            $course = trim((string) ($d['course'] ?? ''));
            $campus = trim((string) ($d['campus'] ?? ''));
            $comb = ! empty($d['combined']);
            $cpid = $csem = $cclass = $clabel = null;
            if ($comb) {
                [$cpid, $csem, $cclass, $clabel] = self::combinedColumns((array) $d['combined_items']);
            }
            $id = $this->bookings->insertBooking([
                $code, (int) $d['taruna_id'], (int) $d['room_id'], $d['date'], $d['start'] . ':00', $d['end'] . ':00',
                str_cut(trim((string) $d['purpose']), 250), $lect !== '' ? str_cut($lect, 120) : null, $course !== '' ? str_cut($course, 150) : null,
                $campus !== '' ? str_cut($campus, 40) : null, $part > 0 ? $part : null, $status,
                ($d['admin_note'] ?? '') !== '' ? str_cut((string) $d['admin_note'], 250) : null, $admin ? 1 : 0, $now, $now,
                $comb ? 1 : 0, $cpid, $csem, $clabel, $cclass,
            ]);
            $db->trans_commit();
            $this->safeSync((int) $id, (int) $d['taruna_id'], $comb ? (array) $d['combined_items'] : array());
            if (! $isPast) {
                WaCloud::notifyBooking((int) $id);
            }
            return ['ok' => true, 'id' => $id, 'code' => $code, 'status' => $status];
        } catch (\Throwable $e) {
            $db->trans_rollback();
            log_message('error', 'create_booking: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Terjadi kesalahan saat menyimpan booking. Silakan coba lagi.'];
        }
    }

    public function update(int $id, array $d): array
    {
        if (! valid_date($d['date']) || ! valid_hm($d['start']) || ! valid_hm($d['end']) || minutes($d['end']) <= minutes($d['start'])) {
            return ['ok' => false, 'error' => 'Tanggal atau jam tidak valid.'];
        }
        if (trim((string) $d['purpose']) === '') {
            return ['ok' => false, 'error' => 'Keperluan wajib diisi.'];
        }
        if (! empty($d['combined'])) {
            $ce = self::combinedError((array) ($d['combined_items'] ?? []));
            if ($ce !== null) {
                return ['ok' => false, 'error' => $ce];
            }
        }
        $db = get_instance()->db;
        try {
            $db->trans_begin();
            if (! $this->bookings->lockRoom((int) $d['room_id'])) {
                $db->trans_rollback();
                return ['ok' => false, 'error' => 'Ruang tidak ditemukan.'];
            }
            if (in_array($d['status'], ['pending', 'approved'], true) && $this->bookings->conflicts((int) $d['room_id'], $d['date'], $d['start'], $d['end'], $id)) {
                $db->trans_rollback();
                return ['ok' => false, 'error' => 'Perubahan ditolak: ruang sudah dipakai booking lain pada jam tersebut.'];
            }
            $part = (int) ($d['participants'] ?? 0);
            $lect = trim((string) ($d['lecturer'] ?? ''));
            $course = trim((string) ($d['course'] ?? ''));
            $campus = trim((string) ($d['campus'] ?? ''));
            $this->bookings->updateBooking($id, [
                (int) $d['room_id'], $d['date'], $d['start'] . ':00', $d['end'] . ':00', str_cut(trim((string) $d['purpose']), 250),
                $lect !== '' ? str_cut($lect, 120) : null, $course !== '' ? str_cut($course, 150) : null,
                $campus !== '' ? str_cut($campus, 40) : null, $part > 0 ? $part : null, $d['status'],
                ($d['admin_note'] ?? '') !== '' ? str_cut((string) $d['admin_note'], 250) : null, now_dt(),
            ]);
            if (array_key_exists('combined', $d)) {
                if (! empty($d['combined'])) {
                    [$cp, $cs, $cc, $cl] = self::combinedColumns((array) $d['combined_items']);
                    $this->bookings->setCombined($id, 1, $cp, $cs, $cc, $cl);
                } else {
                    $this->bookings->setCombined($id, 0, null, null, null, null);
                }
            }
            $db->trans_commit();
            $bk = $this->bookings->byId($id);
            if ($bk && array_key_exists('combined', $d)) {
                $this->safeSync($id, (int) $bk['taruna_id'], ! empty($d['combined']) ? (array) $d['combined_items'] : array());
            }
            return ['ok' => true];
        } catch (\Throwable $e) {
            $db->trans_rollback();
            log_message('error', 'update_booking: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Terjadi kesalahan saat menyimpan perubahan.'];
        }
    }

    /** Ruang kosong pada tanggal & jam booking (selain ruang sekarang), untuk fitur Ganti Ruang. */
    public function freeRoomsFor(array $b): array
    {
        $rooms = $this->roomsWithAvailability($b['booking_date'], hm($b['start_time']), hm($b['end_time']), (int) $b['participants'], (string) ($b['campus'] ?? ''));
        $out = [];
        foreach ($rooms as $r) {
            if ((int) $r['id'] === (int) $b['room_id'] || $r['conflict'] || $r['too_small']) {
                continue;
            }
            $out[] = $r;
        }
        return $out;
    }

    /** Ganti ruang saja; tanggal/jam/data lain tidak berubah. Ruang tujuan harus kosong pada jam tersebut. */
    public function changeRoom(int $id, int $roomId): array
    {
        $db = get_instance()->db;
        try {
            $db->trans_begin();
            $room = $this->bookings->lockRoom($roomId);
            $b = $this->bookings->byId($id);
            if (! $b || ! in_array($b['status'], ['pending', 'approved'], true)) {
                $db->trans_rollback();
                return ['ok' => false, 'error' => 'Booking tidak dapat diubah.'];
            }
            if (! $room || ! (int) $room['is_active']) {
                $db->trans_rollback();
                return ['ok' => false, 'error' => 'Ruang tujuan tidak tersedia.'];
            }
            if ((int) $room['id'] === (int) $b['room_id']) {
                $db->trans_rollback();
                return ['ok' => false, 'error' => 'Ruang tujuan sama dengan ruang saat ini.'];
            }
            if ($b['campus'] && $room['campus'] && $room['campus'] !== $b['campus']) {
                $db->trans_rollback();
                return ['ok' => false, 'error' => 'Ruang tujuan berada di kampus yang berbeda.'];
            }
            if ((int) $b['participants'] > 0 && (int) $room['capacity'] > 0 && (int) $b['participants'] > (int) $room['capacity']) {
                $db->trans_rollback();
                return ['ok' => false, 'error' => 'Kapasitas ruang tujuan tidak mencukupi.'];
            }
            if ($this->bookings->conflicts($roomId, $b['booking_date'], hm($b['start_time']), hm($b['end_time']), $id)) {
                $db->trans_rollback();
                return ['ok' => false, 'error' => 'Ruang tujuan sudah dipakai booking lain pada jam tersebut.'];
            }
            $this->bookings->setRoom($id, $roomId);
            $db->trans_commit();
            log_message('info', 'change_room booking=' . $id . ' dari=' . $b['room_id'] . ' ke=' . $roomId);
            return ['ok' => true, 'room' => $room['name'], 'booking' => $b];
        } catch (\Throwable $e) {
            $db->trans_rollback();
            log_message('error', 'change_room: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Terjadi kesalahan saat mengganti ruang.'];
        }
    }

    public static function tarunaCanCancel(array $b): bool
    {
        return in_array($b['status'], ['pending', 'approved'], true) && strtotime($b['booking_date'] . ' ' . $b['start_time']) > time();
    }

    public static function defaultDate(): string
    {
        $slots = time_slots();
        $lastStart = count($slots) >= 2 ? minutes($slots[count($slots) - 2]) : 0;
        $d = (minutes(date('H:i')) < $lastStart) ? date('Y-m-d') : date('Y-m-d', strtotime('+1 day'));
        for ($i = 0; $i < 8; $i++) {
            if (is_open_day($d)) {
                return $d;
            }
            $d = date('Y-m-d', strtotime($d . ' +1 day'));
        }
        return $d;
    }

    public static function defaultStart(string $date): string
    {
        $slots = time_slots();
        if ($date !== date('Y-m-d')) {
            return $slots[0];
        }
        $now = minutes(date('H:i'));
        foreach ($slots as $i => $s) {
            if ($i < count($slots) - 1 && minutes($s) > $now) {
                return $s;
            }
        }
        return $slots[0];
    }

    public const MAX_COMBINED = 4;

    /** Susun daftar kelas gabungan dari tiga larik isian (baris kosong dibuang). */
    public static function combinedItems($progs, $sems, $classes): array
    {
        $progs = (array) $progs;
        $sems = (array) $sems;
        $classes = (array) $classes;
        $out = array();
        $n = max(count($progs), count($sems), count($classes));
        for ($i = 0; $i < $n && $i < 8; $i++) {
            $p = (int) ($progs[$i] ?? 0);
            $s = (int) ($sems[$i] ?? 0);
            $c = strtoupper(trim((string) ($classes[$i] ?? '')));
            if ($p === 0 && $s === 0 && $c === '') {
                continue;
            }
            $out[] = array('program' => $p, 'semester' => $s, 'class' => $c);
        }
        return $out;
    }

    /** Validasi kelas gabungan: 1–4 kelas, tiap baris lengkap, tidak boleh kembar. */
    public static function combinedError(array $items): ?string
    {
        $n = count($items);
        if ($n < 1 || $n > self::MAX_COMBINED) {
            return 'Kelas gabungan: isi minimal 1 dan maksimal ' . self::MAX_COMBINED . ' kelas.';
        }
        $pm = new ProgramModel();
        $seen = array();
        foreach ($items as $it) {
            if (! $pm->activeExists((int) $it['program']) || ! in_array((int) $it['semester'], semester_options(), true) || ! class_group_valid((string) $it['class'])) {
                return 'Kelas gabungan: setiap baris wajib memilih Program Studi, Semester, dan Kelas (A–G).';
            }
            $k = (int) $it['program'] . '-' . (int) $it['semester'] . '-' . $it['class'];
            if (isset($seen[$k])) {
                return 'Kelas gabungan: ada kelas yang dipilih dua kali.';
            }
            $seen[$k] = 1;
        }
        return null;
    }

    /** Kolom tabel dari daftar kelas gabungan: [program_id, semester, kelas (pertama), label semua kelas]. */
    public static function combinedColumns(array $items): array
    {
        $items = array_values($items);
        $pm = new ProgramModel();
        $parts = array();
        foreach ($items as $it) {
            $parts[] = $pm->programName((int) $it['program']) . ' · Semester ' . (int) $it['semester'] . ' · Kelas ' . $it['class'];
        }
        return array((int) $items[0]['program'], (int) $items[0]['semester'], (string) $items[0]['class'], str_cut(implode(' + ', $parts), 700));
    }

    /** Baca kembali label gabungan tersimpan menjadi isian form (untuk edit). */
    public static function itemsFromLabel(string $label): array
    {
        $byName = array();
        foreach ((new ProgramModel())->active() as $p) {
            $byName[mb_strtolower($p['name'])] = (int) $p['id'];
        }
        $out = array();
        foreach (explode(' + ', $label) as $part) {
            $f = array_map('trim', explode('·', $part));
            $prog = $byName[mb_strtolower($f[0] ?? '')] ?? 0;
            $sem = isset($f[1]) ? (int) preg_replace('/\D/', '', $f[1]) : 0;
            $cls = isset($f[2]) ? strtoupper(trim(preg_replace('/^Kelas\s*/i', '', $f[2]))) : '';
            if ($prog || $sem || $cls !== '') {
                $out[] = array('program' => $prog, 'semester' => $sem, 'class' => class_group_valid($cls) ? $cls : '');
            }
        }
        return $out;
    }
}
