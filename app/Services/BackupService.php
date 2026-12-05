<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/** Database-agnostic backups: every table is written to one compressed JSON file. */
class BackupService
{
    private const SKIP = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'];

    public function directory(): string
    {
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);

        return $dir;
    }

    /** @return array<int, array{name: string, size: int, time: int}> */
    public function list(): array
    {
        return collect(File::files($this->directory()))
            ->filter(fn ($f) => str_ends_with($f->getFilename(), '.json.gz'))
            ->map(fn ($f) => ['name' => $f->getFilename(), 'size' => $f->getSize(), 'time' => $f->getMTime()])
            ->sortByDesc('time')->values()->all();
    }

    public function path(string $name): string
    {
        abort_unless(preg_match('/^[A-Za-z0-9._-]+\.json\.gz$/', $name) === 1, 404);
        $path = $this->directory().'/'.$name;
        abort_unless(is_file($path), 404);

        return $path;
    }

    private function tables(): array
    {
        return collect(Schema::getTableListing())->map(fn ($t) => str_contains($t, '.') ? substr($t, strrpos($t, '.') + 1) : $t)
            ->reject(fn ($t) => in_array($t, self::SKIP, true) || str_starts_with($t, 'sqlite_'))->values()->all();
    }

    public function create(string $prefix = 'backup'): string
    {
        $data = ['created_at' => now()->toIso8601String(), 'tables' => []];
        foreach ($this->tables() as $table) {
            $data['tables'][$table] = DB::table($table)->get()->map(fn ($r) => (array) $r)->all();
        }

        $name = $prefix.'-'.now()->format('Ymd-His').'.json.gz';
        file_put_contents($this->directory().'/'.$name, gzencode(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), 6));

        return $name;
    }

    public function delete(string $name): void
    {
        File::delete($this->path($name));
    }

    /** Replace the current data with the contents of a backup. A safety backup is taken first. */
    public function restore(string $name): void
    {
        $path = $this->path($name);
        $data = json_decode((string) gzdecode((string) file_get_contents($path)), true);
        abort_unless(is_array($data) && isset($data['tables']), 422);

        $this->create('before-restore');
        $driver = DB::connection()->getDriverName();
        $driver === 'sqlite' ? DB::statement('PRAGMA foreign_keys = OFF') : DB::statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            DB::transaction(function () use ($data) {
                foreach ($data['tables'] as $table => $rows) {
                    if (! in_array($table, $this->tables(), true)) {
                        continue;
                    }
                    DB::table($table)->delete();
                    foreach (array_chunk($rows, 200) as $chunk) {
                        DB::table($table)->insert($chunk);
                    }
                }
            });
        } finally {
            $driver === 'sqlite' ? DB::statement('PRAGMA foreign_keys = ON') : DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }
}
