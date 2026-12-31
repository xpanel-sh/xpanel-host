<?php

namespace App\Services;

use App\Models\SiteDatabase;
use RuntimeException;

class DatabaseExportManager
{
    public function __construct(private readonly ServerCommandRunner $commands) {}

    /** @return array{path: string, token: string, filename: string, mime: string} */
    public function create(SiteDatabase $database): array
    {
        if (! config('xpanel.apply_system_changes') || $database->status !== 'active') {
            throw new RuntimeException('La base debe estar activa para poder descargarla.');
        }

        $extension = match ($database->engine) {
            'mariadb' => 'sql.gz',
            'postgresql' => 'dump',
            'mongodb' => 'archive.gz',
            default => throw new RuntimeException('El motor de esta base no admite exportación.'),
        };
        $root = rtrim((string) config('xpanel.backup_root'), '/');
        if ($root === '' || ! str_starts_with($root, '/')) {
            throw new RuntimeException('El almacenamiento de exportaciones no está configurado.');
        }

        $token = bin2hex(random_bytes(16));
        $this->commands->run([
            'sudo', '-n', (string) config('xpanel.site_helper'), 'database-export',
            $database->engine, $database->name, $database->username, $token,
        ], null, 600);

        $path = $root.'/exports/'.$token.'.'.$extension;
        if (! is_file($path) || is_link($path) || ! is_readable($path)) {
            throw new RuntimeException('La exportación no quedó disponible para su descarga.');
        }

        return [
            'path' => $path,
            'token' => $token,
            'filename' => $database->name.'-'.gmdate('Ymd-His').'.'.$extension,
            'mime' => $extension === 'dump' ? 'application/octet-stream' : 'application/gzip',
        ];
    }

    public function remove(string $token): void
    {
        $this->commands->run([
            'sudo', '-n', (string) config('xpanel.site_helper'), 'database-export-remove', $token,
        ], null, 30);
    }
}
