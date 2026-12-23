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
        Schema::table('settings', function (Blueprint $table) {
            if (!Schema::hasColumn('settings', 'appearance_preset')) {
                $table->string('appearance_preset', 40)->default('indigo')->after('low_stock_threshold');
            }
            if (!Schema::hasColumn('settings', 'appearance_primary')) {
                $table->string('appearance_primary', 7)->default('#4f46e5')->after('appearance_preset');
            }
            if (!Schema::hasColumn('settings', 'appearance_sidebar')) {
                $table->string('appearance_sidebar', 20)->default('dark')->after('appearance_primary');
            }
            if (!Schema::hasColumn('settings', 'appearance_style')) {
                $table->string('appearance_style', 20)->default('modern')->after('appearance_sidebar');
            }
            if (!Schema::hasColumn('settings', 'appearance_font_en')) {
                $table->string('appearance_font_en', 40)->default('inter')->after('appearance_style');
            }
            if (!Schema::hasColumn('settings', 'appearance_font_ar')) {
                $table->string('appearance_font_ar', 40)->default('cairo')->after('appearance_font_en');
            }
        });

        // Make sure the app is branded with the company name "Lyvo" unless an
        // administrator already chose a custom name.
        DB::table('settings')
            ->where(function ($query) {
                $query->whereNull('site_name')
                    ->orWhere('site_name', '')
                    ->orWhere('site_name', 'Name')
                    ->orWhere('site_name', 'name');
            })
            ->update(['site_name' => 'Lyvo']);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('settings', function (Blueprint $table) {
            foreach ([
                'appearance_preset',
                'appearance_primary',
                'appearance_sidebar',
                'appearance_style',
                'appearance_font_en',
                'appearance_font_ar',
            ] as $column) {
                if (Schema::hasColumn('settings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
