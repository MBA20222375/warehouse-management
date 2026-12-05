<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Arabic (RTL) is the default interface language. Users can still switch to English. */
    public function up(): void
    {
        DB::table('users')->where('locale', 'en')->update(['locale' => 'ar']);
    }

    public function down(): void
    {
        //
    }
};
