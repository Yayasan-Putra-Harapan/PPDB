<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('mdm_user_id')->nullable()->unique()->after('id');
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('password')->nullable()->change();
            $table->string('role', 30)->default('parent')->after('password');
            $table->string('auth_provider', 30)->default('local')->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['mdm_user_id']);
            $table->dropColumn(['mdm_user_id', 'phone', 'role', 'auth_provider']);
        });
    }
};
