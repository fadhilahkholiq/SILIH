<?php

namespace App\Actions\System;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PDO;
use RuntimeException;
use ZipArchive;

class CreateBackupArchive
{
    /**
     * Generate a downloadable ZIP archive on the private local disk containing
     * a pure-PHP PDO SQL dump and storage/app files (zero exec() dependency).
     */
    public function execute(): string
    {
        $sqlDump = $this->generateSqlDump();
        $timestamp = now()->format('Ymd-His');
        $relativeZipPath = "backups/silih-backup-{$timestamp}.zip";

        $entries = [
            'database.sql' => $sqlDump,
        ];

        $storageAppDir = storage_path('app');
        if (File::isDirectory($storageAppDir)) {
            foreach (File::allFiles($storageAppDir) as $file) {
                $relPath = str_replace('\\', '/', $file->getRelativePathname());
                if (
                    str_starts_with($relPath, 'private/backups/')
                    || str_starts_with($relPath, 'backups/')
                    || $relPath === 'installed.lock'
                    || str_ends_with($relPath, '.gitignore')
                ) {
                    continue;
                }
                $entries["storage_app/{$relPath}"] = File::get($file->getPathname());
            }
        }

        $zipBinary = $this->createZipBinary($entries);
        Storage::disk('local')->put($relativeZipPath, $zipBinary);

        return $relativeZipPath;
    }

    public function generateSqlDump(): string
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $pdo = $connection->getPdo();

        $lines = [
            '-- SILIH Pure-PHP Database Backup',
            '-- Generated at: '.now()->toIso8601String(),
            "-- Driver: {$driver}",
            '',
        ];

        if ($driver === 'sqlite') {
            $tables = $pdo->query("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")
                ->fetchAll(PDO::FETCH_ASSOC);

            foreach ($tables as $tableInfo) {
                $table = (string) $tableInfo['name'];
                $lines[] = "DROP TABLE IF EXISTS \"{$table}\";";
                $lines[] = ((string) $tableInfo['sql']).';';
                $this->appendTableInserts($pdo, $table, '"', $lines);
                $lines[] = '';
            }

            return implode("\n", $lines);
        }

        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $lines[] = 'SET FOREIGN_KEY_CHECKS=0;';

        foreach ($tables as $table) {
            $tableName = (string) $table;
            $createRow = $pdo->query("SHOW CREATE TABLE `{$tableName}`")->fetch(PDO::FETCH_NUM);
            $createSql = is_array($createRow) && isset($createRow[1]) ? (string) $createRow[1] : '';

            $lines[] = "DROP TABLE IF EXISTS `{$tableName}`;";
            if ($createSql !== '') {
                $lines[] = $createSql.';';
            }

            $this->appendTableInserts($pdo, $tableName, '`', $lines);
            $lines[] = '';
        }

        $lines[] = 'SET FOREIGN_KEY_CHECKS=1;';

        return implode("\n", $lines);
    }

    /**
     * @param  list<string>  $lines
     */
    private function appendTableInserts(PDO $pdo, string $table, string $quote, array &$lines): void
    {
        $stmt = $pdo->query("SELECT * FROM {$quote}{$table}{$quote}");
        if ($stmt === false) {
            return;
        }

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $columns = array_map(fn (string $col): string => "{$quote}{$col}{$quote}", array_keys($row));
            $values = array_map(function (mixed $val) use ($pdo): string {
                if ($val === null) {
                    return 'NULL';
                }
                if (is_int($val) || is_float($val)) {
                    return (string) $val;
                }
                if (is_bool($val)) {
                    return $val ? '1' : '0';
                }

                return $pdo->quote((string) $val);
            }, array_values($row));

            $lines[] = sprintf(
                'INSERT INTO %s%s%s (%s) VALUES (%s);',
                $quote,
                $table,
                $quote,
                implode(', ', $columns),
                implode(', ', $values),
            );
        }
    }

    /**
     * Build a valid ZIP archive using ZipArchive when available or pure-PHP fallback.
     *
     * @param  array<string, string>  $entries
     */
    private function createZipBinary(array $entries): string
    {
        if (class_exists(ZipArchive::class)) {
            $tmpFile = tempnam(sys_get_temp_dir(), 'silih_zip_');
            if ($tmpFile === false) {
                throw new RuntimeException('Unable to allocate temporary file for backup.');
            }

            $zip = new ZipArchive;
            if ($zip->open($tmpFile, ZipArchive::OVERWRITE | ZipArchive::CREATE) === true) {
                foreach ($entries as $name => $content) {
                    $zip->addFromString($name, $content);
                }
                $zip->close();
                $binary = File::get($tmpFile);
                File::delete($tmpFile);

                return $binary;
            }
        }

        return $this->buildPurePhpZip($entries);
    }

    /**
     * Standards-compliant pure-PHP ZIP writer (no ext-zip required).
     *
     * @param  array<string, string>  $entries
     */
    private function buildPurePhpZip(array $entries): string
    {
        $data = '';
        $centralDir = '';
        $offset = 0;
        $count = 0;

        foreach ($entries as $name => $content) {
            $nameBytes = str_replace('\\', '/', $name);
            $nameLen = strlen($nameBytes);
            $uncompressedLen = strlen($content);
            $crc = crc32($content);

            if (function_exists('gzdeflate')) {
                $compressed = gzdeflate($content, 6);
                $method = 8; // Deflate
            } else {
                $compressed = $content;
                $method = 0; // Store
            }

            $compressedLen = strlen((string) $compressed);

            // Local file header
            $localHeader = "\x50\x4b\x03\x04"
                .pack('v', 20) // version needed
                .pack('v', 0) // flags
                .pack('v', $method)
                .pack('v', 0) // mod time
                .pack('v', 0) // mod date
                .pack('V', $crc)
                .pack('V', $compressedLen)
                .pack('V', $uncompressedLen)
                .pack('v', $nameLen)
                .pack('v', 0) // extra len
                .$nameBytes;

            $data .= $localHeader.$compressed;

            // Central directory header
            $centralDir .= "\x50\x4b\x01\x02"
                .pack('v', 20) // version made by
                .pack('v', 20) // version needed
                .pack('v', 0) // flags
                .pack('v', $method)
                .pack('v', 0) // mod time
                .pack('v', 0) // mod date
                .pack('V', $crc)
                .pack('V', $compressedLen)
                .pack('V', $uncompressedLen)
                .pack('v', $nameLen)
                .pack('v', 0) // extra len
                .pack('v', 0) // comment len
                .pack('v', 0) // disk number
                .pack('v', 0) // internal attr
                .pack('V', 32) // external attr
                .pack('V', $offset)
                .$nameBytes;

            $offset = strlen($data);
            $count++;
        }

        $centralSize = strlen($centralDir);
        $endRecord = "\x50\x4b\x05\x06"
            .pack('v', 0)
            .pack('v', 0)
            .pack('v', $count)
            .pack('v', $count)
            .pack('V', $centralSize)
            .pack('V', $offset)
            .pack('v', 0);

        return $data.$centralDir.$endRecord;
    }
}
