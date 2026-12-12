<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('king_mcp_tokens', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('installation_id', 100)->index();
            $table->string('name', 100);
            $table->char('token_hash', 64)->unique();
            $table->json('scopes');
            $table->json('allowed_tools');
            // null = all records permitted by scopes; [] = no records.
            $table->json('record_grants')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('king_mcp_tokens');
    }
};
