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
        Schema::create('enrollment_applications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('program');

            // Student fields
            $table->string('surname');
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('gender');
            $table->date('dob');
            $table->string('place_of_birth')->nullable();
            $table->text('address');
            $table->string('state_of_origin')->nullable();
            $table->string('lga')->nullable();
            $table->string('religion')->nullable();
            $table->string('previous_school')->nullable();
            $table->string('last_class_passed')->nullable();
            $table->string('blood_group')->nullable();
            $table->string('genotype')->nullable();
            $table->text('medical_conditions')->nullable();
            $table->text('allergies')->nullable();

            // Parent / Guardian fields
            $table->string('parent_name');
            $table->string('parent_email');
            $table->string('parent_phone');
            $table->string('occupation')->nullable();
            $table->string('relationship')->nullable();
            $table->text('parent_address')->nullable();

            // Review & lifecycle fields
            $table->string('status')->default('pending');
            $table->uuid('reviewed_by')->nullable()->index();
            $table->string('reviewed_by_type')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignUuid('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['branch_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enrollment_applications');
    }
};
