<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\{Media, Services};

/** Reads and checks the boxes of an admin form. */
final class Fields
{
    /** @return array{0:array,1:array} values and errors. Lists stay PHP arrays. */
    public static function read(array $fields, array $post): array
    {
        $out = [];
        $err = [];
        foreach ($fields as $n => $f) {
            [$type, $label] = $f;
            $o = $f[2] ?? [];
            $raw = $post[$n] ?? '';
            $s = is_string($raw) ? trim(str_replace("\r\n", "\n", $raw)) : '';
            switch ($type) {
                case 'checkbox':
                    $out[$n] = $s === '1' ? 1 : 0;
                    continue 2;
                case 'html':
                    $s = mb_strlen($s) > 200000 ? '' : Html::clean($s);
                    break;
                case 'image':
                    $id = (int) $s;
                    $s = $id && Media::get($id) ? $id : null;
                    break;
                case 'images':
                    $out[$n] = array_values(array_filter(array_unique(array_map('intval', (array) $raw)), static fn($i) => $i && Media::get($i)));
                    continue 2;
                case 'services':
                    $out[$n] = array_values(array_unique(array_map('intval', is_array($raw) ? $raw : [])));
                    continue 2;
                case 'list':
                    $out[$n] = array_values(array_filter(array_map(static fn($x) => mb_substr(trim((string) $x), 0, 300), is_array($raw) ? $raw : []), static fn($x) => $x !== ''));
                    continue 2;
                case 'repeat':
                    $rows = [];
                    foreach (is_array($raw) ? $raw : [] as $r) {
                        [$row] = self::read($o, (array) $r);
                        $typed = array_diff_key($row, array_filter($o, static fn($x) => $x[0] === 'icon'));
                        if (implode('', $typed) !== '') {
                            $rows[] = $row;
                        }
                    }
                    $out[$n] = $rows;
                    continue 2;
                case 'select':
                    $opts = is_callable($o['options']) ? $o['options']() : $o['options'];
                    if (!isset($opts[$s])) {
                        $s = array_key_first($opts);
                    }
                    if (!empty($o['null']) && $s === '') {
                        $s = null;
                    }
                    break;
                case 'icon':
                    $s = isset($o[$s]) ? $s : array_key_first($o);
                    break;
                case 'slug':
                    $s = implode('/', array_filter(array_map('slugify', explode('/', $s))));
                    $s = mb_substr(str_replace('/', '-', $s), 0, 150);
                    break;
                case 'path':
                    $s = '/' . trim((string) preg_replace('~^https?://[^/]+~i', '', $s), '/');
                    if ($s === '/' || preg_match('/[\s<>"]/', $s)) {
                        $err[$n] = 'Please enter an address such as /old-page.';
                    } elseif (preg_match('/[?#]/', $s)) {
                        $err[$n] = 'Please leave out the part that starts with ? or #.';
                    } elseif (mb_strlen($s) > 190) {
                        $err[$n] = 'This address is too long. Please use 190 letters or fewer.';
                    }
                    break;
                case 'url':
                    if ($s !== '' && !in_array(strtolower($s), ['whatsapp', 'call'], true)) {
                        $u = safe_url($s);
                        if ($u === '') {
                            $err[$n] = 'This link is not correct. Use /page-name, https://..., whatsapp or call.';
                        }
                        $s = $u ?: $s;
                    }
                    if (mb_strlen($s) > 255) {
                        $err[$n] = 'This link is too long. Please use 255 letters or fewer.';
                    }
                    $s = mb_substr($s, 0, 255);
                    break;
                default:
                    if ($type !== 'textarea') {
                        $s = str_replace("\n", ' ', $s);
                    }
                    if (isset($o['max']) && mb_strlen($s) > $o['max']) {
                        $err[$n] = "Please use {$o['max']} letters or fewer. You have " . mb_strlen($s) . '.';
                    }
            }
            if (!empty($o['req']) && ($s === '' || $s === null)) {
                $err[$n] = 'Please fill in "' . $label . '".';
            }
            $out[$n] = $s;
        }
        return [$out, $err];
    }

    public static function toRow(array $values): array
    {
        return array_map(static fn($v) => is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $v, $values);
    }

    /** Turns saved JSON back into lists for the form. */
    public static function fromRow(array $fields, array $row): array
    {
        foreach ($fields as $n => $f) {
            if (in_array($f[0], ['list', 'repeat', 'images', 'services'], true)) {
                $row[$n] = is_array($row[$n] ?? null) ? $row[$n] : json_list($row[$n] ?? '[]');
            }
        }
        return $row;
    }
}
