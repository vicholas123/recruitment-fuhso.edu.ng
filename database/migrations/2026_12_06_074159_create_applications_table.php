<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->string('application_number')->nullable()->unique();
            $table->foreignId('vacancy_id')->constrained()->restrictOnDelete();
            $table->string('title', 20);
            $table->string('surname');
            $table->string('first_name');
            $table->string('other_names')->nullable();
            $table->string('email');
            $table->string('phone', 30);
            $table->string('gender', 10);
            $table->date('date_of_birth');
            $table->string('marital_status', 20)->nullable();
            $table->string('nationality')->default('Nigerian');
            $table->string('state_of_origin');
            $table->string('lga');
            $table->text('address');
            $table->string('highest_qualification');
            $table->string('discipline');
            $table->string('institution');
            $table->unsignedSmallInteger('graduation_year');
            $table->unsignedTinyInteger('years_of_experience')->default(0);
            $table->string('current_employer')->nullable();
            $table->string('current_position')->nullable();
            $table->string('professional_body')->nullable();
            $table->text('cover_letter')->nullable();
            $table->string('cv_path');
            $table->string('credentials_path');
            $table->string('photo_path');
            $table->string('status', 20)->default('submitted')->index();
            $table->text('admin_note')->nullable();
            $table->decimal('cbt_score', 5, 2)->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->timestamps();

            $table->unique(['vacancy_id', 'email']);
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
