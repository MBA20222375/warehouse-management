<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('storekeeper')->change();
            $table->string('locale', 5)->default('en')->after('role');
        });

        DB::table('users')->where('role', 'staff')->update(['role' => 'storekeeper']);
    }

    public function down(): void
    {
        DB::table('users')->whereNotIn('role', ['admin'])->update(['role' => 'staff']);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('locale');
        });
    }
};
