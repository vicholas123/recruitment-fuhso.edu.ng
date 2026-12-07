<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidate_invitations', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);
            $table->foreignId('vacancy_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('application_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 20)->nullable();
            $table->string('surname');
            $table->string('first_name');
            $table->string('other_names')->nullable();
            $table->string('email');
            $table->string('phone', 30)->nullable();
            $table->string('token_hash', 64)->nullable()->unique();
            $table->timestamps();

            $table->index(['vacancy_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_invitations');
    }
};
