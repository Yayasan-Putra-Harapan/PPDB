<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_siakad_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->unique()->constrained('registrations')->cascadeOnDelete();
            $table->string('siakad_email', 150)->unique();
            $table->string('password_hash');
            $table->string('initial_password_hint', 120);
            $table->timestamp('synced_to_mdm_at')->nullable();
            $table->unsignedBigInteger('mdm_student_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_siakad_accounts');
    }
};
