<?php

namespace App\Http\Controllers;

use App\Models\SiteSqliteDatabase;
use App\Services\SiteSqliteDatabaseManager;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AdminerController extends Controller
{
    public function __invoke(Request $request, SiteSqliteDatabaseManager $sqlite): Response
    {
        $source = base_path('resources/adminer/adminer.php');
        abort_unless(is_file($source) && ! is_link($source), 503, 'Adminer aún no está instalado en esta versión de Host.');

        $selectedFile = $request->input('auth.server');
        if ($request->query->has('sqlite')) {
            $selectedFile = $request->query('sqlite');
        }
        $sqliteRequested = $request->query->has('sqlite') || $request->input('auth.driver') === 'sqlite';
        if ($sqliteRequested) {
            $allowed = SiteSqliteDatabase::query()->with('site')->get()->contains(function (SiteSqliteDatabase $database) use ($sqlite, $selectedFile): bool {
                try {
                    return $sqlite->resolve($database->site, $database->relative_path) === $selectedFile;
                } catch (Throwable) {
                    return false;
                }
            });
            abort_unless($allowed, 403, 'Este archivo SQLite no está registrado en XPanel.');
        }

        $directory = dirname($source);
        $originalDirectory = getcwd();
        $originalScriptName = $_SERVER['SCRIPT_NAME'] ?? null;
        $originalPhpSelf = $_SERVER['PHP_SELF'] ?? null;
        $_SERVER['SCRIPT_NAME'] = '/adminer';
        $_SERVER['PHP_SELF'] = '/adminer';
        chdir($directory);
        $bufferLevel = ob_get_level();
        ob_start();
        try {
            require $source;
            $body = ob_get_clean();
        } finally {
            if (ob_get_level() > $bufferLevel) {
                ob_end_clean();
            }
            if ($originalDirectory !== false) {
                chdir($originalDirectory);
            }
            $_SERVER['SCRIPT_NAME'] = $originalScriptName;
            $_SERVER['PHP_SELF'] = $originalPhpSelf;
        }

        return response($body);
    }
}
