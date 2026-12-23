<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The food character shown for a user, see App\Support\Character. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('character', 20)->nullable()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('character');
        });
    }
};
