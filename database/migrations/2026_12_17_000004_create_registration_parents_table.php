<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_parents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->unique()->constrained('registrations')->cascadeOnDelete();
            $table->string('father_name', 150);
            $table->string('father_education', 50);
            $table->string('father_occupation', 100);
            $table->string('father_income', 100);
            $table->string('father_phone', 30);
            $table->string('mother_name', 150);
            $table->string('mother_education', 50);
            $table->string('mother_occupation', 100);
            $table->string('mother_income', 100);
            $table->string('mother_phone', 30);
            $table->string('information_source', 150);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_parents');
    }
};
