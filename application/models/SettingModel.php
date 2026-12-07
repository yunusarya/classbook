<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class SettingModel extends AppModel
{

    private static ?array $cache = null;

    public static function all(bool $refresh = false): array
    {
        if (self::$cache === null || $refresh) {
            self::$cache = [];
            try {
                foreach ((new self())->rows('SELECT skey, svalue FROM cb_settings') as $r) {
                    self::$cache[$r['skey']] = $r['svalue'];
                }
            } catch (\Throwable $e) {
                log_message('error', 'settings: ' . $e->getMessage());
            }
        }
        return self::$cache;
    }

    public static function value(string $key, $default = null)
    {
        $all = self::all();
        return array_key_exists($key, $all) && $all[$key] !== null ? $all[$key] : $default;
    }

    public function put(string $key, string $value): void
    {
        $this->exec('INSERT INTO cb_settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)', [$key, $value]);
        self::all(true);
    }

    public function putMany(array $map): void
    {
        foreach ($map as $k => $v) {
            $this->put((string) $k, (string) $v);
        }
    }
}
