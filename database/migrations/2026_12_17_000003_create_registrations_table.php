<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->string('registration_number', 50)->unique();
            $table->foreignId('parent_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('registration_type', 20); // siswa_baru | alumni
            $table->unsignedBigInteger('mdm_target_unit_id');
            $table->string('unit_name', 120);
            $table->unsignedBigInteger('mdm_academic_year_id');
            $table->string('academic_year_name', 120)->nullable();
            $table->boolean('is_boarding')->default(false);
            $table->unsignedBigInteger('mdm_origin_unit_id')->nullable();
            $table->string('nis', 30)->nullable();
            $table->string('full_name', 150);
            $table->string('first_name', 100);
            $table->string('last_name', 100)->nullable();
            $table->string('birth_place', 100);
            $table->date('birth_date');
            $table->string('gender', 20);
            $table->string('previous_school', 150);
            $table->string('special_needs', 255);
            $table->text('address');
            $table->unsignedSmallInteger('child_order')->default(1);
            $table->string('student_phone', 30)->nullable();
            $table->boolean('is_kps_pkh_recipient')->default(false);
            $table->boolean('is_kip_kpb_recipient')->default(false);
            $table->boolean('is_pip_eligible')->default(false);
            $table->decimal('academic_score', 5, 2)->nullable();
            $table->foreignId('achievement_level_id')->nullable()->constrained('achievement_levels')->nullOnDelete();
            $table->string('achievement_certificate_path')->nullable();
            $table->string('status', 30)->default('menunggu_dihubungi')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
