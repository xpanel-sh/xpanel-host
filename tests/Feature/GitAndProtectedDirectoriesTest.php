<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Site;
use App\Models\SiteBackup;
use App\Models\User;
use App\Services\GitDeploymentManager;
use App\Services\ServerCommandRunner;
use App\Services\SiteBackupManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GitAndProtectedDirectoriesTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->create(['role_id' => Role::where('slug', 'owner')->firstOrFail()->id]);
    }

    private function site(string $domain = 'deploy.example.com'): Site
    {
        return Site::create([
            'domain' => $domain, 'document_root' => '/var/www/'.$domain,
            'php_version' => '8.3', 'type' => 'php', 'web_server' => 'nginx', 'status' => 'active',
        ]);
    }

    public function test_public_repository_can_be_staged_without_network_in_local_mode(): void
    {
        $site = $this->site();

        $this->actingAs($this->owner())->post(route('sites.git.store', $site), [
            'repository_url' => 'https://github.com/xpanel-sh/example.git',
            'branch' => 'main', 'confirmation' => 'DEPLOY',
        ])->assertSessionHas('status');

        $this->assertDatabaseHas('site_git_repositories', [
            'site_id' => $site->id, 'repository_url' => 'https://github.com/xpanel-sh/example.git',
            'branch' => 'main', 'status' => 'staged',
        ]);
    }

    public function test_parent_and_subdomain_have_independent_git_destinations(): void
    {
        $parent = $this->site('example.com');
        $child = $this->site('blog.example.com');
        $child->update(['parent_site_id' => $parent->id]);
        $owner = $this->actingAs($this->owner());

        $owner->get(route('sites.git.index', $parent))
            ->assertOk()->assertSee(route('sites.git.index', $child), false);
        $owner->get(route('sites.git.index', $child))
            ->assertOk()->assertSee(route('sites.git.index', $parent), false);

        $owner->post(route('sites.git.store', $child), [
            'repository_url' => 'https://github.com/xpanel-sh/child.git',
            'branch' => 'main', 'confirmation' => 'DEPLOY',
        ])->assertSessionHas('status');

        $this->assertDatabaseHas('site_git_repositories', [
            'site_id' => $child->id, 'repository_url' => 'https://github.com/xpanel-sh/child.git',
        ]);
        $this->assertDatabaseMissing('site_git_repositories', ['site_id' => $parent->id]);
    }

    public function test_changing_a_repository_clears_the_previous_deployment_details(): void
    {
        $site = $this->site();
        $site->gitRepository()->create([
            'repository_url' => 'https://github.com/xpanel-sh/old.git',
            'branch' => 'main', 'status' => 'deployed',
            'last_commit' => str_repeat('a', 40), 'deployed_at' => now(),
        ]);

        $this->actingAs($this->owner())->post(route('sites.git.store', $site), [
            'repository_url' => 'https://github.com/xpanel-sh/new.git',
            'branch' => 'release', 'confirmation' => 'DEPLOY',
        ])->assertSessionHas('status');

        $this->assertDatabaseHas('site_git_repositories', [
            'site_id' => $site->id, 'repository_url' => 'https://github.com/xpanel-sh/new.git',
            'branch' => 'release', 'status' => 'staged', 'last_commit' => null, 'deployed_at' => null,
        ]);
    }

    public function test_git_rejects_internal_or_credentialed_urls(): void
    {
        $site = $this->site();
        $owner = $this->actingAs($this->owner());
        foreach (['https://127.0.0.1/repo.git', 'https://user:token@github.com/org/repo.git'] as $url) {
            $owner->post(route('sites.git.store', $site), [
                'repository_url' => $url, 'branch' => 'main', 'confirmation' => 'DEPLOY',
            ])->assertSessionHasErrors('repository_url');
        }
        $this->assertDatabaseCount('site_git_repositories', 0);
    }

    public function test_git_deployment_requires_review_and_applies_only_selected_files(): void
    {
        $site = $this->site();
        config(['xpanel.apply_system_changes' => true, 'xpanel.site_helper' => '/opt/xpanel-host/scripts/xpanel-site-helper.sh']);
        $commit = '0123456789abcdef0123456789abcdef01234567';
        $files = [['path' => 'index.php', 'local_hash' => str_repeat('a', 64)]];
        $this->mock(SiteBackupManager::class, function ($mock): void {
            $mock->shouldReceive('create')->once()->with(\Mockery::type(Site::class), \Mockery::type(User::class), 'pre_deploy')->andReturn(new SiteBackup);
        });
        $this->mock(ServerCommandRunner::class, function ($mock) use ($site, $commit, $files): void {
            $mock->shouldReceive('run')->once()->with([
                'sudo', '-n', '/opt/xpanel-host/scripts/xpanel-site-helper.sh', 'git-deploy',
                $site->domain, $site->document_root, 'https://github.com/xpanel-sh/example.git', 'release/1.0', $site->systemUser(), 'public', $commit,
            ], json_encode($files), 1800)->andReturn('commit='.$commit);
        });

        $this->actingAs($this->owner())->post(route('sites.git.store', $site), [
            'repository_url' => 'https://github.com/xpanel-sh/example.git',
            'branch' => 'release/1.0', 'confirmation' => 'DEPLOY',
        ])->assertSessionHas('status');
        $this->assertDatabaseHas('site_git_repositories', ['site_id' => $site->id, 'status' => 'staged']);
        $this->actingAs($this->owner())->post(route('sites.git.deploy', $site), [
            'commit' => $commit, 'files' => $files,
        ])->assertSessionHas('status');
        $this->assertDatabaseHas('site_git_repositories', ['site_id' => $site->id, 'status' => 'deployed']);
    }

    public function test_git_preview_and_file_comparison_use_the_same_commit(): void
    {
        $site = $this->site();
        $site->gitRepository()->create([
            'repository_url' => 'https://github.com/xpanel-sh/example.git',
            'branch' => 'main', 'access_mode' => 'public', 'status' => 'staged',
        ]);
        $commit = str_repeat('a', 40);
        $manifest = [['path' => 'index.php', 'status' => 'modified', 'local_hash' => str_repeat('b', 64)]];
        config(['xpanel.site_helper' => '/opt/xpanel-host/scripts/xpanel-site-helper.sh']);
        $this->mock(ServerCommandRunner::class, function ($mock) use ($site, $commit, $manifest): void {
            $base = ['sudo', '-n', '/opt/xpanel-host/scripts/xpanel-site-helper.sh'];
            $args = [$site->domain, $site->document_root, 'https://github.com/xpanel-sh/example.git', 'main', $site->systemUser(), 'public'];
            $mock->shouldReceive('run')->once()->with([...$base, 'git-preview', ...$args], null, 1800)
                ->andReturn('commit='.$commit."\n".json_encode($manifest));
            $mock->shouldReceive('run')->once()->with([...$base, 'git-preview-file', ...$args, $commit, 'index.php'], null, 1800)
                ->andReturn(json_encode(['path' => 'index.php', 'status' => 'modified', 'local' => 'local', 'incoming' => 'from git']));
        });

        $owner = $this->actingAs($this->owner());
        $owner->get(route('sites.git.index', $site))->assertOk()->assertSee('xp-git-review');
        $owner->postJson(route('sites.git.preview', $site))->assertOk()->assertJsonPath('files.0.path', 'index.php');
        $owner->postJson(route('sites.git.preview-file', $site), ['commit' => $commit, 'path' => 'index.php'])
            ->assertOk()->assertJsonPath('incoming', 'from git');
    }

    public function test_private_repository_requires_a_site_deploy_key_and_keeps_private_mode(): void
    {
        $site = $this->site();
        $this->actingAs($this->owner())->post(route('sites.git.store', $site), [
            'repository_url' => 'https://github.com/xpanel-sh/private.git',
            'branch' => 'main', 'access_mode' => 'private', 'confirmation' => 'DEPLOY',
        ])->assertSessionHas('status');

        $this->assertDatabaseHas('site_git_repositories', [
            'site_id' => $site->id, 'access_mode' => 'private', 'status' => 'staged',
        ]);
    }

    public function test_private_deploy_without_a_key_stops_before_creating_a_backup(): void
    {
        $site = $this->site();
        config(['xpanel.apply_system_changes' => true, 'xpanel.site_helper' => '/opt/xpanel-host/scripts/xpanel-site-helper.sh']);
        $this->mock(ServerCommandRunner::class, function ($mock) use ($site): void {
            $mock->shouldReceive('run')->once()->with([
                'sudo', '-n', '/opt/xpanel-host/scripts/xpanel-site-helper.sh',
                'git-key-public', $site->domain, $site->systemUser(),
            ])->andReturn('');
        });
        $this->mock(SiteBackupManager::class)->shouldNotReceive('create');

        $this->actingAs($this->owner())->post(route('sites.git.store', $site), [
            'repository_url' => 'https://gitlab.com/team/project/private.git',
            'branch' => 'main', 'access_mode' => 'private', 'confirmation' => 'DEPLOY',
        ])->assertSessionHasErrors('deploy');

        $this->assertDatabaseCount('site_git_repositories', 0);
    }

    public function test_https_authentication_failure_explains_private_deploy_key_setup(): void
    {
        $site = $this->site();
        $repository = $site->gitRepository()->create([
            'repository_url' => 'https://github.com/team/private.git',
            'branch' => 'main', 'access_mode' => 'public', 'status' => 'pending',
        ]);
        config(['xpanel.apply_system_changes' => true]);
        $this->mock(ServerCommandRunner::class, function ($mock): void {
            $mock->shouldReceive('run')->once()->andThrow(new \RuntimeException(
                "Cloning into '/var/lib/xpanel-host/git/deploy.example.com'... fatal: could not read Username for 'https://github.com': terminal prompts disabled",
            ));
        });

        try {
            app(GitDeploymentManager::class)->deploy($site, $repository, str_repeat('a', 40), [['path' => 'index.php', 'local_hash' => null]]);
            $this->fail('Expected the deployment to fail.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Privado (llave SSH)', $exception->getMessage());
        }

        $this->assertDatabaseHas('site_git_repositories', [
            'id' => $repository->id, 'status' => 'failed',
        ]);
    }

    public function test_directory_password_is_hashed_and_gateway_proxies_after_auth(): void
    {
        $site = $this->site();
        $password = 'a-very-long-secret-password';

        $this->actingAs($this->owner())->post(route('sites.protected-directories.store', $site), [
            'path' => '/admin', 'username' => 'operator', 'password' => $password, 'realm' => 'Administración',
        ])->assertSessionHas('status');

        $rule = $site->protectedDirectories()->firstOrFail();
        $this->assertTrue(password_verify($password, $rule->password_hash));
        $this->assertStringNotContainsString($password, $rule->password_hash);
        $this->assertSame("operator:{$rule->password_hash}\n", file_get_contents(storage_path('app/auth/'.$site->domain.'/'.$rule->id)));
        $gateway = file_get_contents(storage_path('app/gateways/'.$site->domain.'.conf'));
        $this->assertStringContainsString('location ^~ /admin/', $gateway);
        $this->assertStringContainsString('auth_basic "Administración";', $gateway);
        $this->assertStringContainsString('auth_basic_user_file /etc/xpanel-host/auth/'.$site->domain.'/'.$rule->id.';', $gateway);
        $this->assertStringContainsString('proxy_pass http://127.0.0.1:8081;', $gateway);
    }

    public function test_root_and_reserved_password_paths_are_rejected(): void
    {
        $site = $this->site();
        foreach (['/', '/.well-known/acme-challenge'] as $path) {
            $this->actingAs($this->owner())->post(route('sites.protected-directories.store', $site), [
                'path' => $path, 'username' => 'operator', 'password' => 'a-very-long-secret-password', 'realm' => 'Private',
            ])->assertSessionHasErrors('path');
        }
    }

    public function test_real_password_sync_uses_hash_id_then_reloads_the_site(): void
    {
        $site = $this->site();
        config(['xpanel.apply_system_changes' => true, 'xpanel.site_helper' => '/opt/xpanel-host/scripts/xpanel-site-helper.sh']);
        $this->mock(ServerCommandRunner::class, function ($mock) use ($site): void {
            $mock->shouldReceive('run')->once()->with([
                'sudo', '-n', '/opt/xpanel-host/scripts/xpanel-site-helper.sh', 'auth-sync', $site->domain,
            ], "1\n");
            $mock->shouldReceive('run')->once()->with([
                'sudo', '-n', '/opt/xpanel-host/scripts/xpanel-site-helper.sh', 'apply',
                $site->domain, $site->web_server, $site->type, $site->php_version, $site->document_root, $site->systemUser(),
                $site->webRoot(),
                '-', '0', 'active', 'system', '-', 'XPanel Host',
            ], null, 1800);
        });

        $this->actingAs($this->owner())->post(route('sites.protected-directories.store', $site), [
            'path' => '/private', 'username' => 'operator',
            'password' => 'a-very-long-secret-password', 'realm' => 'Private',
        ])->assertSessionHas('status');
    }

    public function test_ssh_page_exposes_only_key_authenticated_site_identity(): void
    {
        $site = $this->site();
        $this->actingAs($this->owner())->get(route('sites.access.ssh', $site))
            ->assertOk()->assertSee('exclusivamente mediante llaves públicas')->assertSee($site->systemUser());
    }
}
