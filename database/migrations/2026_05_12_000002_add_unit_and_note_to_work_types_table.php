<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_types', function (Blueprint $table) {
            if (! Schema::hasColumn('work_types', 'unit')) {
                $table->string('unit', 50)->nullable()->after('category');
            }

            if (! Schema::hasColumn('work_types', 'note')) {
                $table->text('note')->nullable()->after('unit');
            }
        });
    }

    public function down(): void
    {
        Schema::table('work_types', function (Blueprint $table) {
            if (Schema::hasColumn('work_types', 'note')) {
                $table->dropColumn('note');
            }

            if (Schema::hasColumn('work_types', 'unit')) {
                $table->dropColumn('unit');
            }
        });
    }
};
