<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_git_repositories', function (Blueprint $table): void {
            $table->string('access_mode', 16)->default('public')->after('branch');
        });
    }

    public function down(): void
    {
        Schema::table('site_git_repositories', function (Blueprint $table): void {
            $table->dropColumn('access_mode');
        });
    }
};
