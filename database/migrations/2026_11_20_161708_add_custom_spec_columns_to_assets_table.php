<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->string('asset_type')->nullable()->change();
            $table->string('item')->nullable()->after('asset_tag');
            $table->string('make')->nullable()->after('item');
            $table->string('processor')->nullable()->after('model');
            $table->string('ram')->nullable()->after('processor');
            $table->string('rom')->nullable()->after('ram');
            $table->string('release_year', 50)->nullable()->after('rom');
            $table->string('user_with_designation')->nullable()->after('assigned_user_id');
            $table->text('repair_history')->nullable()->after('warranty_expiry');
            $table->date('repair_date')->nullable()->after('repair_history');
            $table->text('remarks')->nullable()->after('repair_date');
            $table->text('description')->nullable()->after('remarks');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn([
                'item',
                'make',
                'processor',
                'ram',
                'rom',
                'release_year',
                'user_with_designation',
                'repair_history',
                'repair_date',
                'remarks',
                'description',
            ]);
        });
    }
};
