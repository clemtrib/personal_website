<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('profile_reports')) { return; }
        Schema::create('profile_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('freelancer_user_id');
            $table->string('reporter_email')->nullable();
            $table->text('reason');
            $table->enum('status', ['pending', 'reviewed', 'dismissed'])->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_reports');
    }
};
