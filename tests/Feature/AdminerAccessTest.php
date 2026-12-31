<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AdminerAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_sqlite_access_requires_a_registered_file_and_a_panel_session(): void
    {
        $site = Site::create([
            'domain' => 'adminer.example.com',
            'document_root' => '/var/www/adminer.example.com',
            'public_path' => 'public',
            'php_version' => '8.3',
            'type' => 'php',
            'web_server' => 'nginx',
            'status' => 'active',
        ]);
        $directory = $site->localRoot().'/database';
        File::ensureDirectoryExists($directory);
        $file = $directory.'/database.sqlite';
        $database = new \SQLite3($file);
        $database->exec('CREATE TABLE test (id INTEGER PRIMARY KEY)');
        $database->close();

        $source = base_path('resources/adminer/adminer.php');
        $original = File::exists($source) ? File::get($source) : null;
        File::put($source, '<?php echo "Adminer test page";');
        try {
            $url = route('adminer').'?sqlite='.rawurlencode(str_replace('\\', '/', $file));
            $this->get($url)->assertRedirect('/login');

            $viewer = User::factory()->create(['role_id' => Role::where('slug', 'viewer')->firstOrFail()->id]);
            $this->actingAs($viewer)->get($url)->assertForbidden();

            $user = User::factory()->create(['role_id' => Role::where('slug', 'owner')->firstOrFail()->id]);
            $this->actingAs($user)->get($url)->assertForbidden();

            $site->sqliteDatabases()->create(['relative_path' => 'database/database.sqlite']);
            $this->actingAs($user)->get($url)->assertOk()->assertSee('Adminer test page');

            $this->actingAs($user)->get(route('adminer').'?sqlite='.rawurlencode($site->localRoot().'/public/missing.sqlite'))
                ->assertForbidden();
        } finally {
            if ($original === null) {
                File::delete($source);
            } else {
                File::put($source, $original);
            }
        }
    }
}
