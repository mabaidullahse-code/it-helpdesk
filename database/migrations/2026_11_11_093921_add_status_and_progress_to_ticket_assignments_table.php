<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_assignments', function (Blueprint $table) {
            $table->string('status')->default('in_progress')->after('notes');
            $table->text('remarks')->nullable()->after('status');
            $table->timestamp('started_at')->nullable()->after('remarks');
            $table->timestamp('completed_at')->nullable()->after('started_at');
            $table->boolean('is_active')->default(true)->after('completed_at');

            $table->index(['ticket_id', 'is_active']);
            $table->index(['assigned_to_user_id', 'is_active']);
            $table->index(['status', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::table('ticket_assignments', function (Blueprint $table) {
            $table->dropIndex(['ticket_id', 'is_active']);
            $table->dropIndex(['assigned_to_user_id', 'is_active']);
            $table->dropIndex(['status', 'is_active']);

            $table->dropColumn([
                'status',
                'remarks',
                'started_at',
                'completed_at',
                'is_active',
            ]);
        });
    }
};
