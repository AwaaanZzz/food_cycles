<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recipes', function (Blueprint $table) {
            // Shown in the community feed (owner can opt out per recipe)
            $table->boolean('is_community')->default(true)->after('share_token');
            // Set when this recipe is a copy saved from another user's community recipe
            $table->foreignId('saved_from_id')->nullable()->after('is_community')
                ->constrained('recipes')->nullOnDelete();

            $table->index(['is_community', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('recipes', function (Blueprint $table) {
            $table->dropIndex(['is_community', 'created_at']);
            $table->dropConstrainedForeignId('saved_from_id');
            $table->dropColumn('is_community');
        });
    }
};
