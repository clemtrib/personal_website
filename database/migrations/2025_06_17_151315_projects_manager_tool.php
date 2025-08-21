<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        //
        Schema::dropIfExists('contacts');
        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('position')->nullable();
            $table->timestamps();
        });

        //
        Schema::dropIfExists('task_projects');
        Schema::create('task_projects', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contract_number')->unique();
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            $table->foreignId('contact_id')->constrained()->onDelete('cascade');
            $table->text('description')->nullable();
            $table->enum('status', ['active', 'completed', 'on_hold', 'cancelled'])->default('active');
            $table->decimal('total_budget', 10, 2)->nullable();
            $table->timestamps();
        });

        //
        Schema::dropIfExists('tasks');
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('task_projects')->onDelete('cascade');
            $table->string('name');
            $table->longText('details')->nullable();
            $table->decimal('estimated_hours', 8, 2);
            $table->decimal('hourly_rate', 8, 2);
            $table->decimal('total_amount', 10, 2);
            $table->date('due_date');
            $table->boolean('invoice_generated')->default(false);
            $table->enum('status', ['pending', 'in_progress', 'completed', 'cancelled'])->default('pending');
            $table->timestamps();
        });

        //
        Schema::dropIfExists('task_users');
        Schema::create('task_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('role', ['responsible', 'collaborator'])->default('collaborator');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
        Schema::dropIfExists('task_users');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('task_projects');
        Schema::dropIfExists('contacts');
    }
};
