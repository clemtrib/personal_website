<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('reminder_delay_1')->nullable();
            $table->unsignedInteger('reminder_delay_2')->nullable();
            $table->text('reminder_message_fr')->nullable();
            $table->text('reminder_message_en')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['reminder_delay_1', 'reminder_delay_2', 'reminder_message_fr', 'reminder_message_en']);
        });
    }
};
