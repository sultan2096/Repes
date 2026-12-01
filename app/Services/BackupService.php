<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Sauvegarde SQL portable de la base de données.
 * Exporte les données table par table en instructions INSERT,
 * indépendamment de tout binaire externe (pg_dump absent du conteneur).
 * Restauration : schema recree par les migrations, puis rejeu du fichier SQL.
 */
class BackupService
{
    private const DISK = 'local';
    private const DIR = 'backups';

    /** Tables exclues de la sauvegarde (techniques ou regenerables). */
    private const EXCLUDED = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens', 'personal_access_tokens'];

    public function generate(): array
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $tables = collect(Schema::getTables())
            ->map(fn ($t) => array_values((array) $t)[0])
            ->reject(fn ($t) => in_array($t, self::EXCLUDED, true))
            ->sort()
            ->values();

        $sql = [];
        $sql[] = '-- REPES DIGITAL — sauvegarde des donnees';
        $sql[] = '-- Generee le '.now()->format('Y-m-d H:i:s').' (connexion '.$driver.')';
        $sql[] = '-- Restauration : migrate:fresh sur base vide, puis rejeu de ce fichier.';
        $sql[] = '';
        if ($driver === 'pgsql') {
            $sql[] = "SET session_replication_role = 'replica';";
        } elseif ($driver === 'sqlite') {
            $sql[] = 'PRAGMA foreign_keys = OFF;';
        }

        $rowCount = 0;
        foreach ($tables as $table) {
            $rows = DB::table($table)->get();
            if ($rows->isEmpty()) {
                continue;
            }
            $sql[] = '';
            $sql[] = '-- '.$table.' ('.$rows->count().' lignes)';
            foreach ($rows as $row) {
                $cols = [];
                $vals = [];
                foreach ((array) $row as $col => $val) {
                    $cols[] = '"'.$col.'"';
                    $vals[] = $this->quote($val);
                }
                $sql[] = 'INSERT INTO "'.$table.'" ('.implode(', ', $cols).') VALUES ('.implode(', ', $vals).');';
                $rowCount++;
            }
        }
        if ($driver === 'pgsql') {
            $sql[] = '';
            $sql[] = "SET session_replication_role = 'origin';";
        }

        Storage::disk(self::DISK)->makeDirectory(self::DIR);
        $name = 'repes-backup-'.now()->format('Ymd-His').'.sql.gz';
        Storage::disk(self::DISK)->put(self::DIR.'/'.$name, gzencode(implode("\n", $sql), 6));

        return ['file' => $name, 'tables' => $tables->count(), 'rows' => $rowCount];
    }

    public function list(): array
    {
        if (! Storage::disk(self::DISK)->exists(self::DIR)) {
            return [];
        }

        return collect(Storage::disk(self::DISK)->files(self::DIR))
            ->filter(fn ($f) => str_ends_with($f, '.sql.gz'))
            ->map(fn ($f) => [
                'name' => basename($f),
                'size' => Storage::disk(self::DISK)->size($f),
                'date' => date('Y-m-d H:i:s', Storage::disk(self::DISK)->lastModified($f)),
            ])
            ->sortByDesc('name')
            ->values()
            ->all();
    }

    public function path(string $name): ?string
    {
        if (! preg_match('/^repes-backup-\d{8}-\d{6}\.sql\.gz$/', $name)) {
            return null;
        }
        $full = self::DIR.'/'.$name;

        return Storage::disk(self::DISK)->exists($full) ? Storage::disk(self::DISK)->path($full) : null;
    }

    public function delete(string $name): bool
    {
        if (! preg_match('/^repes-backup-\d{8}-\d{6}\.sql\.gz$/', $name)) {
            return false;
        }

        return Storage::disk(self::DISK)->delete(self::DIR.'/'.$name);
    }

    private function quote(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? 'TRUE' : 'FALSE';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return "'".str_replace("'", "''", (string) $value)."'";
    }
}
