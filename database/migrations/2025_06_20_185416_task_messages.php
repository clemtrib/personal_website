<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        // Vérifier le type de la colonne users.id
        $userIdColumn = DB::select("SHOW COLUMNS FROM users WHERE Field = 'id'")[0];

        // Supprimer la table si elle existe
        Schema::dropIfExists('task_messages');

        Schema::create('task_messages', function (Blueprint $table) use ($userIdColumn) {
            $table->id();

            // Adapter le type selon la colonne users.id
            if (stripos($userIdColumn->Type, 'bigint') !== false) {
                if (stripos($userIdColumn->Type, 'unsigned') !== false) {
                    $table->unsignedBigInteger('user_id');
                } else {
                    $table->bigInteger('user_id');
                }
            } else {
                // Fallback pour INT
                if (stripos($userIdColumn->Type, 'unsigned') !== false) {
                    $table->unsignedInteger('user_id');
                } else {
                    $table->integer('user_id');
                }
            }

            $table->text('message');
            $table->timestamps();

            // Ajouter la contrainte de clé étrangère
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('task_messages');
    }
};
