<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            if (! Schema::hasColumn('clients', 'company_name')) {
                $table->string('company_name')->nullable()->after('name');
            }

            if (! Schema::hasColumn('clients', 'email')) {
                $table->string('email')->nullable()->after('phone');
            }

            if (! Schema::hasColumn('clients', 'address')) {
                $table->text('address')->nullable()->after('email');
            }

            if (! Schema::hasColumn('clients', 'notes')) {
                $table->text('notes')->nullable()->after('address');
            }
        });

        Schema::table('project_managers', function (Blueprint $table) {
            if (! Schema::hasColumn('project_managers', 'email')) {
                $table->string('email')->nullable()->after('name');
            }
        });

        Schema::table('projects', function (Blueprint $table) {
            if (! Schema::hasColumn('projects', 'no_penawaran')) {
                $table->string('no_penawaran')->nullable()->after('id');
            }

            if (! Schema::hasColumn('projects', 'bulan')) {
                $table->string('bulan', 50)->nullable()->after('client_id');
            }

            if (! Schema::hasColumn('projects', 'lokasi')) {
                $table->string('lokasi')->nullable()->after('bulan');
            }

            if (! Schema::hasColumn('projects', 'prefix')) {
                $table->string('prefix')->nullable()->after('lokasi');
            }

            if (! Schema::hasColumn('projects', 'jenis_pekerjaan')) {
                $table->string('jenis_pekerjaan')->nullable()->after('prefix');
            }

            if (! Schema::hasColumn('projects', 'qty')) {
                $table->unsignedInteger('qty')->default(0)->after('jenis_pekerjaan');
            }

            if (! Schema::hasColumn('projects', 'total_project')) {
                $table->decimal('total_project', 15, 2)->default(0)->after('qty');
            }

            if (! Schema::hasColumn('projects', 'payment_type')) {
                $table->string('payment_type')->default('lunas')->after('total_project');
            }
        });

        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained()->cascadeOnDelete();
                $table->decimal('amount', 15, 2);
                $table->date('payment_date');
                $table->text('note')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
