<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['skills', 'education', 'work_experiences', 'hobbies'] as $table) {
            if (!Schema::hasColumn($table, 'user_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->foreignId('user_id')->nullable()->after('id')->constrained()->onDelete('cascade');
                });
            }
        }

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'slug')) {
                $table->string('slug')->nullable()->unique()->after('no_tvq');
            }
            if (!Schema::hasColumn('users', 'headline')) {
                $table->string('headline')->nullable()->after('slug');
            }
            if (!Schema::hasColumn('users', 'bio')) {
                $table->text('bio')->nullable()->after('headline');
            }
            if (!Schema::hasColumn('users', 'freelancer_location')) {
                $table->string('freelancer_location')->nullable()->after('bio');
            }
            if (!Schema::hasColumn('users', 'profile_visible')) {
                $table->boolean('profile_visible')->default(false)->after('freelancer_location');
            }
        });
    }

    public function down(): void
    {
        foreach (['skills', 'education', 'work_experiences', 'hobbies'] as $table) {
            if (Schema::hasColumn($table, 'user_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropForeign(['user_id']);
                    $t->dropColumn('user_id');
                });
            }
        }

        Schema::table('users', function (Blueprint $table) {
            $cols = ['slug', 'headline', 'bio', 'freelancer_location', 'profile_visible'];
            $table->dropColumn(array_filter($cols, fn($c) => Schema::hasColumn('users', $c)));
        });
    }
};
