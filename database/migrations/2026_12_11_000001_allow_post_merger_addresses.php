<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            $table->string('district', 100)->nullable()->change();
            $table->string('legacy_address', 255)->nullable();
        });
    }

    public function down(): void
    {
        DB::table('addresses')->whereNull('district')->update(['district' => '']);

        Schema::table('addresses', function (Blueprint $table) {
            $table->string('district', 100)->nullable(false)->change();
            $table->dropColumn('legacy_address');
        });
    }
};
