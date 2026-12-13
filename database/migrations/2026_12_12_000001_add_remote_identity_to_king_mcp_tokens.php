<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('king_mcp_tokens', function (Blueprint $table): void {
            // Existing local credentials remain local; they never gain remote access.
            $table->foreignId('issued_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('audience', 255)->nullable();
            $table->foreignId('replaced_by_token_id')->nullable()->constrained('king_mcp_tokens')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('king_mcp_tokens', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('replaced_by_token_id');
            $table->dropConstrainedForeignId('issued_by_user_id');
            $table->dropColumn('audience');
        });
    }
};
