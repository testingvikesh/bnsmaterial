<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('manage_sessions')) {
            return;
        }

        if (! Schema::hasColumn('manage_sessions', 'pdf_path')) {
            Schema::table('manage_sessions', function (Blueprint $table) {
                $table->string('pdf_path')->nullable()->after('details');
            });
        }

        if (! Schema::hasColumn('manage_sessions', 'pdf_original_name')) {
            Schema::table('manage_sessions', function (Blueprint $table) {
                $table->string('pdf_original_name')->nullable()->after('pdf_path');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('manage_sessions')) {
            return;
        }

        Schema::table('manage_sessions', function (Blueprint $table) {
            if (Schema::hasColumn('manage_sessions', 'pdf_original_name')) {
                $table->dropColumn('pdf_original_name');
            }
            if (Schema::hasColumn('manage_sessions', 'pdf_path')) {
                $table->dropColumn('pdf_path');
            }
        });
    }
};
