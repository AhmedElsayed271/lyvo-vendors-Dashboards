<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->string('code', 50)->nullable()->unique()->after('id');
        });

        // Backfill existing vendors with sequential codes starting at 1001.
        $code = 1001;

        foreach (DB::table('vendors')->orderBy('id')->pluck('id') as $id) {
            DB::table('vendors')->where('id', $id)->update(['code' => (string) $code]);
            $code++;
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
    }
};
