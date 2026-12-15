<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('king_mcp_page_drafts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('page_id')->unique()->constrained('pages')->cascadeOnDelete();
            $table->foreignId('source_page_id')->nullable()->constrained('pages')->nullOnDelete();
            $table->string('source_fingerprint', 64)->nullable();
            $table->string('installation_id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('authority', 64);
            $table->timestamps();
            $table->index(['installation_id', 'user_id', 'authority'], 'king_mcp_draft_owner');
        });
        Schema::create('king_mcp_page_operations', function (Blueprint $table): void {
            $table->string('id', 64)->primary();
            $table->string('request_hash', 64);
            $table->json('result')->nullable();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('king_mcp_page_operations');
        Schema::dropIfExists('king_mcp_page_drafts');
    }
};
