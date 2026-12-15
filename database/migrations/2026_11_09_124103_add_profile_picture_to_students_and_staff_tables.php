<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('profile_picture')->nullable()->after('gender');
        });

        Schema::table('staff', function (Blueprint $table) {
            $table->string('profile_picture')->nullable()->after('gender');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('profile_picture');
        });

        Schema::table('staff', function (Blueprint $table) {
            $table->dropColumn('profile_picture');
        });
    }
};
