<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $mysql = Schema::getConnection()->getDriverName() === 'mysql';

        Schema::table('users', function (Blueprint $table) use ($mysql) {
            $uid = $table->string('firebase_uid', 128)->nullable()->unique();
            if ($mysql) {
                $uid->charset('utf8mb4')->collation('utf8mb4_bin');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['firebase_uid']);
            $table->dropColumn('firebase_uid');
        });
    }
};
