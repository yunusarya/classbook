<?php
defined('BASEPATH') OR exit('No direct script access allowed');
defined('BASEPATH') OR exit('No direct script access allowed');

/** Sesi & autentikasi taruna/admin, serta pembatasan percobaan login. */
class CbAuth
{
    private static $taruna = false;
    private static $admin = false;
    private static $dosen = false;

    public static function taruna(): ?array
    {
        $id = (int) get_instance()->session->userdata('taruna_id');
        if ($id <= 0) {
            return null;
        }
        if (self::$taruna === false || (int) (self::$taruna['id'] ?? 0) !== $id) {
            self::$taruna = (new TarunaModel())->byIdWithProgram($id);
        }
        if (! self::$taruna || ! self::$taruna['is_active']) {
            get_instance()->session->unset_userdata('taruna_id');
            self::$taruna = false;
            return null;
        }
        return self::$taruna;
    }

    public static function admin(): ?array
    {
        $id = (int) get_instance()->session->userdata('admin_id');
        if ($id <= 0) {
            return null;
        }
        if (self::$admin === false || (int) (self::$admin['id'] ?? 0) !== $id) {
            self::$admin = (new AdminModel())->byId($id);
        }
        if (! self::$admin) {
            get_instance()->session->unset_userdata('admin_id');
            self::$admin = false;
            return null;
        }
        return self::$admin;
    }

    public static function dosen(): ?array
    {
        $id = (int) get_instance()->session->userdata('dosen_id');
        if ($id <= 0) {
            return null;
        }
        if (self::$dosen === false || (int) (self::$dosen['id'] ?? 0) !== $id) {
            self::$dosen = (new LecturerModel())->byId($id);
        }
        if (! self::$dosen || (string) (self::$dosen['username'] ?? '') === '') {
            get_instance()->session->unset_userdata('dosen_id');
            self::$dosen = false;
            return null;
        }
        return self::$dosen;
    }

    public static function loginDosen(array $d): void
    {
        get_instance()->session->sess_regenerate(TRUE);
        get_instance()->session->set_userdata('dosen_id', (int) $d['id']);
        (new LecturerModel())->touchLogin((int) $d['id']);
        self::$dosen = false;
    }

    public static function logoutDosen(): void
    {
        get_instance()->session->unset_userdata('dosen_id');
        get_instance()->session->sess_regenerate(TRUE);
        self::$dosen = false;
    }

    public static function loginTaruna(array $t): void
    {
        get_instance()->session->sess_regenerate(TRUE); // cegah session fixation
        get_instance()->session->set_userdata('taruna_id', (int) $t['id']);
        (new TarunaModel())->touchLogin((int) $t['id']);
        self::$taruna = false;
    }

    /** Admin penuh masuk sebagai taruna (sesi admin tetap hidup); booking dianggap dibuat taruna tersebut. */
    public static function impersonate(array $t, int $adminId): void
    {
        get_instance()->session->sess_regenerate(TRUE);
        get_instance()->session->set_userdata('taruna_id', (int) $t['id']);
        get_instance()->session->set_userdata('impersonator_id', $adminId);
        self::$taruna = false;
        log_message('error', 'IMPERSONATE admin#' . $adminId . ' -> taruna#' . (int) $t['id'] . ' (' . $t['nim'] . ') ip ' . self::ip());
    }

    public static function impersonating(): bool
    {
        $i = (int) get_instance()->session->userdata('impersonator_id');
        $a = self::admin();
        return $i > 0 && $a && (int) $a['id'] === $i && Roles::of($a) === Roles::ADMIN;
    }

    public static function loginAdmin(array $a): void
    {
        get_instance()->session->sess_regenerate(TRUE);
        get_instance()->session->set_userdata('admin_id', (int) $a['id']);
        (new AdminModel())->touchLogin((int) $a['id']);
        self::$admin = false;
    }

    public static function logoutTaruna(): void
    {
        get_instance()->session->unset_userdata(array('taruna_id', 'impersonator_id'));
        get_instance()->session->sess_regenerate(TRUE);
        self::$taruna = false;
    }

    public static function logoutAdmin(): void
    {
        get_instance()->session->unset_userdata('admin_id');
        get_instance()->session->sess_regenerate(TRUE);
        self::$admin = false;
    }

    public static function ip(): string
    {
        return substr((string) get_instance()->input->ip_address(), 0, 45);
    }

    public static function throttled(string $ident): bool
    {
        return (new LoginAttemptModel())->blocked($ident, self::ip());
    }

    public static function failed(string $ident): void
    {
        (new LoginAttemptModel())->record($ident, self::ip());
    }

    public static function cleared(string $ident): void
    {
        (new LoginAttemptModel())->clear($ident);
    }
}
