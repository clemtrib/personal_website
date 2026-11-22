<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->timestamp('sent_at')->nullable()->after('is_send');
            $table->timestamp('first_reminder_sent_at')->nullable()->after('sent_at');
            $table->timestamp('second_reminder_sent_at')->nullable()->after('first_reminder_sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn(['sent_at', 'first_reminder_sent_at', 'second_reminder_sent_at']);
        });
    }
};
