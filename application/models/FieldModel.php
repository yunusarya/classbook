<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Field identitas tambahan (dinamis) dan nilainya per taruna. */
class FieldModel extends AppModel
{

    public function fields(bool $onlyActive = true): array
    {
        return $this->rows('SELECT * FROM cb_custom_fields' . ($onlyActive ? ' WHERE is_active = 1' : '') . ' ORDER BY sort_order, id');
    }

    public function valuesFor(int $tarunaId): array
    {
        $out = [];
        foreach ($this->rows('SELECT field_id, value FROM cb_taruna_field_values WHERE taruna_id = ?', [$tarunaId]) as $r) {
            $out[(int) $r['field_id']] = (string) $r['value'];
        }
        return $out;
    }

    /** Seluruh nilai: [taruna_id][field_id] => value (untuk ekspor). */
    public function allValues(): array
    {
        $out = [];
        foreach ($this->rows('SELECT * FROM cb_taruna_field_values') as $v) {
            $out[(int) $v['taruna_id']][(int) $v['field_id']] = $v['value'];
        }
        return $out;
    }

    public function saveValues(int $tarunaId, array $values): void
    {
        foreach ($values as $fieldId => $v) {
            $this->exec('DELETE FROM cb_taruna_field_values WHERE taruna_id = ? AND field_id = ?', [$tarunaId, (int) $fieldId]);
            if ($v !== '') {
                $this->exec('INSERT INTO cb_taruna_field_values (taruna_id, field_id, value) VALUES (?, ?, ?)', [$tarunaId, (int) $fieldId, $v]);
            }
        }
    }

    /** Validasi nilai dari input form. Mengembalikan [values, errors]. */
    public function collect(array $fields, array $src): array
    {
        $values = [];
        $errors = [];
        $in = (isset($src['cf']) && is_array($src['cf'])) ? $src['cf'] : [];
        foreach ($fields as $f) {
            $raw = $in[$f['id']] ?? '';
            $v = is_array($raw) ? '' : trim((string) $raw);
            if ($v === '' && $f['is_required']) {
                $errors[] = 'Isian "' . $f['label'] . '" wajib diisi.';
            }
            if ($v !== '') {
                if ($f['field_type'] === 'number' && ! is_numeric($v)) {
                    $errors[] = 'Isian "' . $f['label'] . '" harus berupa angka.';
                } elseif ($f['field_type'] === 'date' && ! valid_date($v)) {
                    $errors[] = 'Isian "' . $f['label'] . '" harus berupa tanggal yang valid.';
                } elseif ($f['field_type'] === 'select' && ! in_array($v, field_options($f), true)) {
                    $errors[] = 'Pilihan pada "' . $f['label'] . '" tidak valid.';
                } elseif (str_length($v) > 1000) {
                    $errors[] = 'Isian "' . $f['label'] . '" terlalu panjang.';
                }
            }
            $values[(int) $f['id']] = $v;
        }
        return [$values, $errors];
    }

    public function keyExists(string $key): bool
    {
        return (bool) $this->val('SELECT id FROM cb_custom_fields WHERE field_key = ?', [$key]);
    }

    public function byId(int $id): ?array
    {
        return $this->row('SELECT * FROM cb_custom_fields WHERE id = ?', [$id]);
    }

    public function withUsage(): array
    {
        return $this->rows('SELECT f.*, (SELECT COUNT(*) FROM cb_taruna_field_values v WHERE v.field_id = f.id AND v.value <> \'\') AS filled FROM cb_custom_fields f ORDER BY f.sort_order, f.id');
    }

    public function update_(int $id, array $d): void
    {
        $this->exec('UPDATE cb_custom_fields SET label = ?, field_type = ?, options = ?, is_required = ?, is_active = ?, sort_order = ? WHERE id = ?',
            [$d['label'], $d['type'], $d['options'], $d['required'], $d['active'], $d['order'], $id]);
    }

    public function insert_(array $d): void
    {
        $this->exec('INSERT INTO cb_custom_fields (label, field_key, field_type, options, is_required, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$d['label'], $d['key'], $d['type'], $d['options'], $d['required'], $d['active'], $d['order']]);
    }

    public function toggle(int $id): void
    {
        $this->exec('UPDATE cb_custom_fields SET is_active = 1 - is_active WHERE id = ?', [$id]);
    }

    public function remove(int $id): void
    {
        $this->exec('DELETE FROM cb_custom_fields WHERE id = ?', [$id]);
    }
}
