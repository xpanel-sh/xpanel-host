<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Services\DatabaseEngineManager;
use App\Services\SiteSqliteDatabaseManager;
use App\Services\HostingDatabaseScope;
use App\Models\SiteDatabase;
use App\Models\SiteSqliteDatabase;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Throwable;

class PhpMyAdminController extends Controller
{
    public function __invoke(Site $site, DatabaseEngineManager $engines, SiteSqliteDatabaseManager $sqlite, HostingDatabaseScope $scope): View|RedirectResponse
    {
        $root = $scope->root($site);
        if ($site->id !== $root->id) {
            return redirect()->route('sites.database-manager', $root);
        }
        $siteIds = $scope->sites($root)->modelKeys();
        $status = $engines->statuses()['adminer'];
        $sqliteDatabases = SiteSqliteDatabase::query()->with('site')->whereIn('site_id', $siteIds)->orderBy('relative_path')->get();
        $sqliteUrls = [];
        foreach ($sqliteDatabases as $database) {
            try {
                $sqliteUrls[$database->id] = route('adminer').'?sqlite='.rawurlencode($sqlite->resolve($database->site, $database->relative_path));
            } catch (Throwable) {
                // A removed file remains registered until the customer disconnects it.
            }
        }
        return view('sites.database.phpmyadmin', [
            'site' => $root,
            'databases' => SiteDatabase::query()->with('site')->whereIn('site_id', $siteIds)->orderBy('name')->get(),
            'sqliteDatabases' => $sqliteDatabases,
            'sqliteUrls' => $sqliteUrls,
            'adminerUrl' => route('adminer'),
            'enabled' => (bool) $status['installed'] && (bool) ($status['enabled'] ?? true),
            'version' => $status['version'],
        ]);
    }
}
