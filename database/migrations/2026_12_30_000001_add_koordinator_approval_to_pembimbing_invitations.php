<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembimbing_invitations', function (Blueprint $table) {
            $table->string('status', 30)->default('menunggu')->change();
            $table->foreignId('decided_by_user_id')
                ->nullable()
                ->after('responded_at')
                ->constrained('users')
                ->nullOnDelete();
            $table->text('catatan_koordinator')->nullable()->after('decided_by_user_id');
            $table->timestamp('decided_at')->nullable()->after('catatan_koordinator');
        });
    }

    public function down(): void
    {
        Schema::table('pembimbing_invitations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('decided_by_user_id');
            $table->dropColumn(['catatan_koordinator', 'decided_at']);
        });
    }
};
