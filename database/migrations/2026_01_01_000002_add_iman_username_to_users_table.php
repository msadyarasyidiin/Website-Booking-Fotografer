<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'iman_username')) {
            Schema::table('users', fn (Blueprint $t) => $t->string('iman_username', 40)->nullable()->unique());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'iman_username')) {
            Schema::table('users', fn (Blueprint $t) => $t->dropColumn('iman_username'));
        }
    }
};
