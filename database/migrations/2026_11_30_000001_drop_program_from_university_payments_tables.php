<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('university_payments', 'program')) {
            Schema::table('university_payments', function (Blueprint $table) {
                $table->dropColumn('program');
            });
        }

        if (Schema::hasColumn('consultancy_invoices', 'program')) {
            Schema::table('consultancy_invoices', function (Blueprint $table) {
                $table->dropColumn('program');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('university_payments', 'program')) {
            Schema::table('university_payments', function (Blueprint $table) {
                $table->string('program')->nullable()->after('course_id');
            });
        }

        if (! Schema::hasColumn('consultancy_invoices', 'program')) {
            Schema::table('consultancy_invoices', function (Blueprint $table) {
                $table->string('program')->nullable()->after('course_id');
            });
        }
    }
};
