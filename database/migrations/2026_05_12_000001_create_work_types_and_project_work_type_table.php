<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('work_types')) {
            Schema::create('work_types', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->string('category')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('project_work_type')) {
            Schema::create('project_work_type', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained()->cascadeOnDelete();
                $table->foreignId('work_type_id')->constrained()->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['project_id', 'work_type_id']);
            });
        }

        if (Schema::hasColumn('projects', 'jenis_pekerjaan')) {
            DB::table('projects')
                ->whereNotNull('jenis_pekerjaan')
                ->where('jenis_pekerjaan', '!=', '')
                ->orderBy('id')
                ->get(['id', 'jenis_pekerjaan'])
                ->each(function ($project) {
                    collect(explode(',', $project->jenis_pekerjaan))
                        ->map(fn ($name) => trim($name))
                        ->filter()
                        ->unique(fn ($name) => Str::lower($name))
                        ->each(function ($name) use ($project) {
                            $workTypeId = DB::table('work_types')->where('name', $name)->value('id');

                            if (! $workTypeId) {
                                $workTypeId = DB::table('work_types')->insertGetId([
                                    'name' => $name,
                                    'category' => 'Umum',
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]);
                            }

                            DB::table('project_work_type')->updateOrInsert(
                                [
                                    'project_id' => $project->id,
                                    'work_type_id' => $workTypeId,
                                ],
                                [
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]
                            );
                        });
                });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('project_work_type');
        Schema::dropIfExists('work_types');
    }
};
