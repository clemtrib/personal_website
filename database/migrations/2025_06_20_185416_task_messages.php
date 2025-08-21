<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::dropIfExists('task_messages');
        Schema::create('task_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('task_id');
            $table->foreign('task_id')->references('id')->on('tasks')->onDelete('cascade');

            // Solution pour table users avec id de type INT
            $table->unsignedInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');

            $table->text('content');
            $table->timestamps();

            // Index pour optimiser les requêtes
            $table->index(['task_id', 'created_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('task_messages');
    }
};
