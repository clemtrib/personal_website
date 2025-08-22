<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('task_messages');
        Schema::create('task_messages', function (Blueprint $table) {
            $table->id();

            // tasks.id est BIGINT UNSIGNED
            $table->unsignedBigInteger('task_id');
            $table->foreign('task_id')->references('id')->on('tasks')->onDelete('cascade');

            // users.id est BIGINT UNSIGNED aussi (par défaut avec ->id())
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');

            $table->text('content');
            $table->timestamps();

            // Index pour optimiser les requêtes
            $table->index(['task_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_messages');
    }
};
