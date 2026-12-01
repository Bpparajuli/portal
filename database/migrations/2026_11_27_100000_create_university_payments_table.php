<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('university_payments')) {
            return;
        }

        Schema::create('university_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('application_id')->nullable()->constrained('applications')->nullOnDelete();
            $table->foreignId('university_id')->nullable()->constrained('universities')->nullOnDelete();
            $table->foreignId('course_id')->nullable()->constrained('courses')->nullOnDelete();
            $table->string('program')->nullable();
            $table->string('intake')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('NPR');
            $table->date('payment_date');
            $table->string('reference_number')->nullable();
            $table->text('description')->nullable();
            $table->string('receipt_file')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('student_id');
            $table->index('currency');
            $table->index('payment_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('university_payments');
    }
};
