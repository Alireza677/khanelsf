<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('king_mcp_post_drafts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->unique()->constrained('posts')->cascadeOnDelete();
            $table->string('installation_id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('authority', 64);
            $table->timestamps();
            $table->index(['installation_id', 'user_id', 'authority'], 'king_mcp_post_draft_owner');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('king_mcp_post_drafts');
    }
};
