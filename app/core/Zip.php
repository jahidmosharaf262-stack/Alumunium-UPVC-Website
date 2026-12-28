<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Writes a plain zip file. Not every server has the zip part of PHP, so this does not need it.
 * The files are stored as they are: pictures are already compressed and would not get smaller.
 */
final class Zip
{
    /** @var resource */
    private $h;
    private string $list = '';
    private int $count = 0;
    private int $at = 0;

    public function __construct(string $path)
    {
        $this->h = fopen($path, 'wb') ?: throw new \RuntimeException('The backup file could not be made.');
    }

    public function addText(string $name, string $text): void
    {
        $this->head($name, strlen($text), crc32($text), time());
        $this->write($text);
    }

    public function addFile(string $name, string $path): void
    {
        $size = (int) filesize($path);
        $this->head($name, $size, (int) hexdec((string) hash_file('crc32b', $path)), (int) filemtime($path));
        $in = fopen($path, 'rb');
        $done = stream_copy_to_stream($in, $this->h);
        fclose($in);
        if ($done !== $size) {
            throw new \RuntimeException('The backup is not complete. The disk may be full.');
        }
        $this->at += $size;
    }

    public function close(): void
    {
        [$start, $size] = [$this->at, strlen($this->list)];
        $this->write($this->list . pack('VvvvvVVv', 0x06054b50, 0, 0, $this->count, $this->count, $size, $start, 0));
        fclose($this->h);
    }

    private function head(string $name, int $size, int $crc, int $time): void
    {
        // The plain zip format ends at 4 GB and 65,535 files.
        if ($this->at + $size > 0xF0000000 || $this->count >= 65000) {
            throw new \RuntimeException('There are too many pictures for one zip file.');
        }
        $d = getdate($time);
        // Version, UTF-8 names, stored, time, date, checksum, size, size, length of the name, nothing extra.
        $info = pack('vvvvvVVVvv', 20, 0x0800, 0, $d['hours'] << 11 | $d['minutes'] << 5 | $d['seconds'] >> 1, max(0, $d['year'] - 1980) << 9 | $d['mon'] << 5 | $d['mday'], $crc, $size, $size, strlen($name), 0);
        $this->list .= pack('Vv', 0x02014b50, 20) . $info . pack('vvvVV', 0, 0, 0, 0, $this->at) . $name;
        $this->count++;
        $this->write(pack('V', 0x04034b50) . $info . $name);
    }

    private function write(string $s): void
    {
        if (fwrite($this->h, $s) !== strlen($s)) {
            throw new \RuntimeException('The backup is not complete. The disk may be full.');
        }
        $this->at += strlen($s);
    }
}
