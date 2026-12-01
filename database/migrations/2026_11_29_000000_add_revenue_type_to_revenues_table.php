<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('revenues', 'revenue_type')) {
            Schema::table('revenues', function (Blueprint $table) {
                $table->string('revenue_type', 50)->nullable()->after('method');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('revenues', 'revenue_type')) {
            Schema::table('revenues', function (Blueprint $table) {
                $table->dropColumn('revenue_type');
            });
        }
    }
};
