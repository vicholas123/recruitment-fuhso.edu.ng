<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vacancies', function (Blueprint $table) {
            $table->json('department_choices')->nullable()->after('department_id');
            $table->unsignedInteger('positions')->nullable()->default(null)->change();
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->string('department_applied')->nullable()->after('vacancy_id');
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->string('section', 100)->nullable()->after('exam_id');
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn('section');
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn('department_applied');
        });

        Schema::table('vacancies', function (Blueprint $table) {
            $table->dropColumn('department_choices');
            $table->unsignedInteger('positions')->default(1)->change();
        });
    }
};
