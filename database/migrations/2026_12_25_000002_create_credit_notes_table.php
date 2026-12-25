<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notes de crédit : document distinct, lié à une facture émise qui n'est jamais modifiée.
 * Numérotation propre à l'utilisateur (NC-0001), montants et lignes figés à l'émission.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credit_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bill_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('sequence');
            $table->string('number', 40);
            $table->string('hash', 64)->unique();
            $table->string('locale', 10)->nullable();
            $table->date('issued_at');
            $table->text('reason');
            $table->json('lines');
            $table->decimal('subtotal', 10, 2);
            $table->decimal('tps', 10, 2)->nullable();
            $table->decimal('tvq', 10, 2)->nullable();
            $table->decimal('total', 10, 2);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'number']);
            $table->unique(['user_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_notes');
    }
};
