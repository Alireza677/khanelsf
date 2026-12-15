<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('king_ai_connections', fn (Blueprint $table) => $table->timestamp('expires_at')->nullable()->change());
        Schema::table('king_oauth_artifacts', fn (Blueprint $table) => $table->timestamp('expires_at')->nullable()->change());
    }

    public function down(): void
    {
        // A downgrade expires persistent families instead of silently turning them into long-lived grants.
        DB::table('king_ai_connections')->whereNull('expires_at')->update(['expires_at' => now(), 'revoked_at' => now()]);
        DB::table('king_oauth_artifacts')->whereNull('expires_at')->update(['expires_at' => now()]);
        Schema::table('king_ai_connections', fn (Blueprint $table) => $table->timestamp('expires_at')->nullable(false)->change());
        Schema::table('king_oauth_artifacts', fn (Blueprint $table) => $table->timestamp('expires_at')->nullable(false)->change());
    }
};
