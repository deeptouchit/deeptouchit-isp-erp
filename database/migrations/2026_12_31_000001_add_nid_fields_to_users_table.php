<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'father_name')) {
                $table->string('father_name', 191)->nullable()->after('address');
            }
            if (!Schema::hasColumn('users', 'mother_name')) {
                $table->string('mother_name', 191)->nullable()->after('father_name');
            }
            if (!Schema::hasColumn('users', 'date_of_birth')) {
                $table->date('date_of_birth')->nullable()->after('mother_name');
            }
            if (!Schema::hasColumn('users', 'nid_number')) {
                $table->string('nid_number', 50)->nullable()->after('date_of_birth');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = array_values(array_filter(
                ['father_name', 'mother_name', 'date_of_birth', 'nid_number'],
                fn (string $column) => Schema::hasColumn('users', $column)
            ));

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
