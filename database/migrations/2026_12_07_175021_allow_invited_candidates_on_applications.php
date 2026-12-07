<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->string('source', 20)->default('applied')->after('status');
            $table->string('phone', 30)->nullable()->change();
            $table->string('gender', 10)->nullable()->change();
            $table->date('date_of_birth')->nullable()->change();
            $table->string('state_of_origin')->nullable()->change();
            $table->string('lga')->nullable()->change();
            $table->text('address')->nullable()->change();
            $table->string('highest_qualification')->nullable()->change();
            $table->string('discipline')->nullable()->change();
            $table->string('institution')->nullable()->change();
            $table->unsignedSmallInteger('graduation_year')->nullable()->change();
            $table->string('cv_path')->nullable()->change();
            $table->string('credentials_path')->nullable()->change();
            $table->string('photo_path')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn('source');
            $table->string('phone', 30)->nullable(false)->change();
            $table->string('gender', 10)->nullable(false)->change();
            $table->date('date_of_birth')->nullable(false)->change();
            $table->string('state_of_origin')->nullable(false)->change();
            $table->string('lga')->nullable(false)->change();
            $table->text('address')->nullable(false)->change();
            $table->string('highest_qualification')->nullable(false)->change();
            $table->string('discipline')->nullable(false)->change();
            $table->string('institution')->nullable(false)->change();
            $table->unsignedSmallInteger('graduation_year')->nullable(false)->change();
            $table->string('cv_path')->nullable(false)->change();
            $table->string('credentials_path')->nullable(false)->change();
            $table->string('photo_path')->nullable(false)->change();
        });
    }
};
