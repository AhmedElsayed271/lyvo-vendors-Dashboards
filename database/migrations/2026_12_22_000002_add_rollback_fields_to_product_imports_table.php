<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Track the rollback state of an import.
     */
    public function up()
    {
        Schema::table('product_imports', function (Blueprint $table) {
            $table->string('rollback_status', 20)->default('none')->after('status');
            $table->timestamp('rolled_back_at')->nullable()->after('finished_at');
            $table->foreignId('rolled_back_by')->nullable()->after('rolled_back_at')->constrained('users')->nullOnDelete();
            $table->json('rollback_report')->nullable()->after('rolled_back_by');
        });
    }

    public function down()
    {
        Schema::table('product_imports', function (Blueprint $table) {
            $table->dropForeign(['rolled_back_by']);
            $table->dropColumn(['rollback_status', 'rolled_back_at', 'rolled_back_by', 'rollback_report']);
        });
    }
};
