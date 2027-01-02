<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Services\GitDeploymentManager;
use App\Services\SiteBackupManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GitDeploymentController extends Controller
{
    public function index(Site $site, GitDeploymentManager $deployments): View
    {
        $primary = $site->parent ?? $site;

        return view('sites.advanced.git', [
            'site' => $site,
            'repository' => $site->gitRepository,
            'deployKey' => $deployments->publicKey($site),
            'deploymentSites' => collect([$primary])->concat($primary->subdomains()->get()),
        ]);
    }

    public function generateKey(Site $site, GitDeploymentManager $deployments): RedirectResponse
    {
        try {
            $deployments->generateKey($site);
        } catch (\Throwable $exception) {
            return back()->withErrors(['deploy' => $exception->getMessage()]);
        }

        return back()->with('status', 'Llave de despliegue preparada. Añade la llave pública al repositorio con acceso de lectura.');
    }

    public function store(Request $request, Site $site, GitDeploymentManager $deployments): RedirectResponse
    {
        $data = $request->validate([
            'repository_url' => ['required', 'url:https', 'max:2048', 'regex:#^https://(?:github\.com|gitlab\.com|bitbucket\.org)/[A-Za-z0-9_.-]+(?:/[A-Za-z0-9_.-]+){1,5}(?:\.git)?$#'],
            'branch' => ['required', 'string', 'max:128', 'regex:#^(?![.-])(?!.*(?:\.\.|@\{|[~^:?*\\\[\]]))[A-Za-z0-9._/-]+(?<![./])$#'],
            'access_mode' => ['sometimes', 'in:public,private'],
            'confirmation' => ['required', 'in:DEPLOY'],
        ]);
        try {
            if (config('xpanel.apply_system_changes') && ($data['access_mode'] ?? 'public') === 'private' && $deployments->publicKey($site) === '') {
                return back()->withInput()->withErrors(['deploy' => 'Genera la llave de este sitio y añádela al repositorio privado antes de desplegar.']);
            }
        } catch (\Throwable $exception) {
            return back()->withInput()->withErrors(['deploy' => $exception->getMessage()]);
        }
        $repository = $site->gitRepository()->updateOrCreate([], [
            'repository_url' => $data['repository_url'], 'branch' => $data['branch'], 'access_mode' => $data['access_mode'] ?? 'public', 'status' => 'staged',
            'last_commit' => null, 'deployed_at' => null, 'last_error' => null,
        ]);
        return back()->with('status', 'Repositorio conectado. Revisa los archivos y confirma el despliegue.');
    }

    public function preview(Site $site, GitDeploymentManager $deployments): JsonResponse
    {
        $repository = $site->gitRepository;
        abort_if($repository === null, 404);
        try {
            return response()->json($deployments->preview($site, $repository));
        } catch (\Throwable $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }
    }

    public function previewFile(Request $request, Site $site, GitDeploymentManager $deployments): JsonResponse
    {
        $data = $request->validate(['commit' => ['required', 'regex:/^[a-f0-9]{40}$/'], 'path' => ['required', 'string', 'max:4096']]);
        $repository = $site->gitRepository;
        abort_if($repository === null, 404);
        try {
            return response()->json($deployments->previewFile($site, $repository, $data['commit'], $data['path']));
        } catch (\Throwable $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }
    }

    public function deploy(Request $request, Site $site, GitDeploymentManager $deployments, SiteBackupManager $backups): RedirectResponse
    {
        $data = $request->validate([
            'commit' => ['required', 'regex:/^[a-f0-9]{40}$/'],
            'files' => ['required', 'array', 'max:5000'],
            'files.*.path' => ['required', 'string', 'max:4096'],
            'files.*.local_hash' => ['present', 'nullable', 'regex:/^[a-f0-9]{64}$/'],
        ]);
        $repository = $site->gitRepository;
        abort_if($repository === null, 404);
        try {
            if (config('xpanel.apply_system_changes') && $repository->access_mode === 'private' && $deployments->publicKey($site) === '') {
                return back()->withErrors(['deploy' => 'Falta la llave de despliegue de este sitio.']);
            }
            $backups->create($site, $request->user(), 'pre_deploy');
            $deployments->deploy($site, $repository, $data['commit'], $data['files']);
        } catch (\Throwable $exception) {
            return back()->withErrors(['deploy' => $exception->getMessage()]);
        }

        return back()->with('status', 'Último commit de la rama desplegado.');
    }

    public function destroy(Site $site, GitDeploymentManager $deployments): RedirectResponse
    {
        try {
            $deployments->disconnect($site);
        } catch (\Throwable $exception) {
            return back()->withErrors(['deploy' => $exception->getMessage()]);
        }

        return back()->with('status', 'Repositorio desconectado. Los archivos publicados se conservaron.');
    }
}
