<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('staff_attendances')) {
            return;
        }

        Schema::table('staff_attendances', function (Blueprint $table) {
            if (! Schema::hasColumn('staff_attendances', 'check_in_photo')) {
                $table->string('check_in_photo')->nullable()->after('check_in_at');
            }
            if (! Schema::hasColumn('staff_attendances', 'check_out_photo')) {
                $table->string('check_out_photo')->nullable()->after('check_out_at');
            }
            if (! Schema::hasColumn('staff_attendances', 'check_in_lat')) {
                $table->decimal('check_in_lat', 10, 7)->nullable()->after('check_in_photo');
            }
            if (! Schema::hasColumn('staff_attendances', 'check_in_lng')) {
                $table->decimal('check_in_lng', 10, 7)->nullable()->after('check_in_lat');
            }
            if (! Schema::hasColumn('staff_attendances', 'check_in_distance')) {
                $table->integer('check_in_distance')->nullable()->after('check_in_lng');
            }
            if (! Schema::hasColumn('staff_attendances', 'check_out_lat')) {
                $table->decimal('check_out_lat', 10, 7)->nullable()->after('check_out_photo');
            }
            if (! Schema::hasColumn('staff_attendances', 'check_out_lng')) {
                $table->decimal('check_out_lng', 10, 7)->nullable()->after('check_out_lat');
            }
            if (! Schema::hasColumn('staff_attendances', 'check_out_distance')) {
                $table->integer('check_out_distance')->nullable()->after('check_out_lng');
            }
            if (! Schema::hasColumn('staff_attendances', 'is_late')) {
                $table->boolean('is_late')->default(false)->after('status');
            }
            if (! Schema::hasColumn('staff_attendances', 'late_minutes')) {
                $table->unsignedInteger('late_minutes')->default(0)->after('is_late');
            }
            if (! Schema::hasColumn('staff_attendances', 'work_minutes')) {
                $table->unsignedInteger('work_minutes')->default(0)->after('late_minutes');
            }
            if (! Schema::hasColumn('staff_attendances', 'location_name')) {
                $table->string('location_name', 120)->nullable()->after('notes');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('staff_attendances')) {
            return;
        }

        Schema::table('staff_attendances', function (Blueprint $table) {
            $columns = [
                'check_in_photo',
                'check_out_photo',
                'check_in_lat',
                'check_in_lng',
                'check_in_distance',
                'check_out_lat',
                'check_out_lng',
                'check_out_distance',
                'is_late',
                'late_minutes',
                'work_minutes',
                'location_name',
            ];

            foreach ($columns as $col) {
                if (Schema::hasColumn('staff_attendances', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
