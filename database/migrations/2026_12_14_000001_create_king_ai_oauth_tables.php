<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('king_oauth_clients', function (Blueprint $table): void {
            $table->string('id', 64)->primary();
            $table->string('installation_id', 100)->index();
            $table->string('name', 100);
            $table->json('redirect_uris');
            $table->timestamps();
        });
        Schema::create('king_ai_connections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('installation_id', 100);
            $table->string('provider', 50);
            $table->string('client_id', 64)->nullable();
            $table->string('resource', 255);
            $table->json('scopes');
            $table->json('allowed_tools');
            $table->json('record_grants')->nullable();
            $table->timestamp('pending_until');
            $table->timestamp('expires_at');
            $table->timestamp('authorized_at')->nullable();
            $table->timestamp('connected_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['installation_id', 'user_id', 'provider']);
        });
        Schema::create('king_oauth_artifacts', function (Blueprint $table): void {
            $table->id();
            $table->char('secret_hash', 64)->unique();
            $table->string('kind', 10);
            $table->foreignId('connection_id')->constrained('king_ai_connections')->cascadeOnDelete();
            $table->string('client_id', 64);
            $table->string('resource', 255);
            $table->json('scopes');
            $table->string('redirect_uri', 2048)->nullable();
            $table->string('challenge', 43)->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });
        Schema::table('king_mcp_tokens', function (Blueprint $table): void {
            // Legacy bearer credentials retain exactly their existing interpretation.
            $table->foreignId('oauth_connection_id')->nullable()->constrained('king_ai_connections')->cascadeOnDelete();
            $table->string('oauth_resource', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('king_mcp_tokens', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('oauth_connection_id');
            $table->dropColumn('oauth_resource');
        });
        Schema::dropIfExists('king_oauth_artifacts');
        Schema::dropIfExists('king_ai_connections');
        Schema::dropIfExists('king_oauth_clients');
    }
};
