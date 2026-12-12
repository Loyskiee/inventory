<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('inventories', function (Blueprint $table) {
            $table->string('type', 20)->change();
            $table->index(['user_id', 'created_at', 'id'], 'inventories_user_created_id_idx');
            $table->index(['product_id', 'created_at', 'id'], 'inventories_product_created_id_idx');
        });

        DB::table('inventories')
            ->where('type', 'adjust')
            ->update(['type' => 'adjustment']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('inventories')
            ->where('type', 'adjustment')
            ->update(['type' => 'adjust']);

        Schema::table('inventories', function (Blueprint $table) {
            $table->dropIndex('inventories_user_created_id_idx');
            $table->dropIndex('inventories_product_created_id_idx');
            $table->enum('type', ['in', 'out', 'adjust', 'initial'])->change();
        });
    }
};
