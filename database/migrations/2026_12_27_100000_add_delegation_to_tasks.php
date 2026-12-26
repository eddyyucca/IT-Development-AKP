<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Delegasi tugas: siapa yang melimpahkan, kapan, dan pesannya (riwayat lengkap ada di activity_logs). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $t) {
            $t->foreignId('delegated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('delegated_at')->nullable();
            $t->string('delegation_note', 300)->nullable();
            $t->index('delegated_by_id');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $t) {
            $t->dropConstrainedForeignId('delegated_by_id');
            $t->dropColumn(['delegated_at', 'delegation_note']);
        });
    }
};
