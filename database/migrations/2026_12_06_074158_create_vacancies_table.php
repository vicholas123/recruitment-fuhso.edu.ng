<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vacancies', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('title');
            $table->string('slug')->unique();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->string('category', 30);
            $table->string('employment_type', 30);
            $table->string('grade_level')->nullable();
            $table->unsignedInteger('positions')->default(1);
            $table->text('summary');
            $table->longText('description');
            $table->longText('responsibilities')->nullable();
            $table->longText('requirements');
            $table->longText('how_to_apply')->nullable();
            $table->date('opens_at');
            $table->date('closes_at');
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'closes_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacancies');
    }
};
