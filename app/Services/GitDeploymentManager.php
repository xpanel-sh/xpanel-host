<?php

namespace App\Services;

use App\Models\Site;
use App\Models\SiteGitRepository;

class GitDeploymentManager
{
    public function __construct(private readonly ServerCommandRunner $commands) {}

    public function deploy(Site $site, SiteGitRepository $repository): void
    {
        if (! config('xpanel.apply_system_changes')) {
            $repository->update(['status' => 'staged', 'last_error' => null]);

            return;
        }

        try {
            $output = $this->commands->run([
                'sudo', '-n', (string) config('xpanel.site_helper'), 'git-deploy',
                $site->domain, $site->document_root, $repository->repository_url, $repository->branch, $site->systemUser(), $repository->access_mode ?? 'public',
            ], timeout: 1800);
            if (! preg_match('/^commit=([a-f0-9]{40})$/m', $output, $matches)) {
                throw new \RuntimeException('El helper no devolvió el commit desplegado.');
            }
            $repository->update([
                'status' => 'deployed', 'last_commit' => $matches[1],
                'last_error' => null, 'deployed_at' => now(),
            ]);
        } catch (\Throwable $exception) {
            if (($repository->access_mode ?? 'public') === 'public'
                && str_contains($exception->getMessage(), 'could not read Username for')) {
                $exception = new \RuntimeException(
                    'GitHub solicita credenciales para este repositorio. Genera la llave de despliegue del sitio, añádela como Deploy key de solo lectura en GitHub y cambia la visibilidad a "Privado (llave SSH)" en Cambiar repositorio.',
                    previous: $exception,
                );
            } elseif ($repository->access_mode === 'private'
                && str_contains($exception->getMessage(), 'Permission denied (publickey)')) {
                $exception = new \RuntimeException(
                    'Git rechazó la llave SSH. Comprueba que la llave pública de este sitio esté añadida como Deploy key de solo lectura en el repositorio correcto.',
                    previous: $exception,
                );
            }
            $repository->update(['status' => 'failed', 'last_error' => $exception->getMessage()]);
            throw $exception;
        }
    }

    public function publicKey(Site $site): string
    {
        if (! config('xpanel.apply_system_changes')) {
            return '';
        }

        return $this->commands->run([
            'sudo', '-n', (string) config('xpanel.site_helper'), 'git-key-public', $site->domain, $site->systemUser(),
        ]);
    }

    public function generateKey(Site $site): string
    {
        if (! config('xpanel.apply_system_changes')) {
            return '';
        }

        return $this->commands->run([
            'sudo', '-n', (string) config('xpanel.site_helper'), 'git-key-generate', $site->domain, $site->systemUser(),
        ]);
    }

    public function disconnect(Site $site): void
    {
        if (config('xpanel.apply_system_changes')) {
            $this->commands->run([
                'sudo', '-n', (string) config('xpanel.site_helper'), 'git-remove', $site->domain,
            ]);
        }
        $site->gitRepository?->delete();
    }
}
