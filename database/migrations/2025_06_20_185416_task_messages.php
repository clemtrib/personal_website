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
			$table->foreignId('task_id')->constrained()->onDelete('cascade');
			$table->foreignId('user_id')->constrained()->onDelete('cascade');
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
