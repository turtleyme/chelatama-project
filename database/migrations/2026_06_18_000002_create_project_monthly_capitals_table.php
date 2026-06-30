<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('project_monthly_capitals')) {
            Schema::create('project_monthly_capitals', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_manager_id')->constrained()->cascadeOnDelete();
                $table->string('bulan', 20);
                $table->unsignedSmallInteger('tahun');
                $table->decimal('amount', 15, 2)->default(0);
                $table->text('note')->nullable();
                $table->timestamps();

                $table->unique(['project_manager_id', 'bulan', 'tahun'], 'pm_month_year_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('project_monthly_capitals');
    }
};
