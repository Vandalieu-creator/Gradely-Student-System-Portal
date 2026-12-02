<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (! Schema::hasColumn('students', 'enrollment_status')) {
                $table->string('enrollment_status', 30)
                    ->default('enrolled')
                    ->after('class_id');
            }
            if (! Schema::hasColumn('students', 'status_remarks')) {
                $table->string('status_remarks', 255)
                    ->nullable()
                    ->after('enrollment_status');
            }
        });

        DB::table('students')
            ->whereNull('class_id')
            ->update(['enrollment_status' => 'dropped']);
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (Schema::hasColumn('students', 'status_remarks')) {
                $table->dropColumn('status_remarks');
            }
            if (Schema::hasColumn('students', 'enrollment_status')) {
                $table->dropColumn('enrollment_status');
            }
        });
    }
};