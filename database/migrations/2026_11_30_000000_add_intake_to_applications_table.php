<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('applications', 'intake')) {
            Schema::table('applications', function (Blueprint $table) {
                $table->string('intake')->nullable()->after('course_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('applications', 'intake')) {
            Schema::table('applications', function (Blueprint $table) {
                $table->dropColumn('intake');
            });
        }
    }
};
