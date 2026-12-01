<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('consultancy_invoices')) {
            return;
        }

        Schema::create('consultancy_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_payment_id')
                ->nullable()
                ->unique()
                ->constrained('university_payments')
                ->nullOnDelete();
            $table->string('invoice_number')->unique();
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->foreignId('application_id')->nullable()->constrained('applications')->nullOnDelete();
            $table->foreignId('university_id')->nullable()->constrained('universities')->nullOnDelete();
            $table->foreignId('course_id')->nullable()->constrained('courses')->nullOnDelete();
            $table->string('program')->nullable();
            $table->string('intake')->nullable();
            $table->decimal('university_payment_amount', 12, 2);
            $table->string('currency', 3)->default('NPR');
            $table->decimal('consultancy_percentage', 5, 2)->nullable();
            $table->decimal('invoice_amount', 12, 2);
            $table->date('invoice_date');
            $table->string('status')->default('issued');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
            $table->index('invoice_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultancy_invoices');
    }
};
