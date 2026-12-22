<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Register the permissions used by the import history and rollback feature.
     */
    public function up()
    {
        if (!Schema::hasTable('permissions')) {
            return;
        }

        $now = now();

        foreach (['read-product-imports', 'rollback-product-imports'] as $name) {
            $exists = DB::table('permissions')->where('name', $name)->exists();

            if (!$exists) {
                DB::table('permissions')->insert([
                    'name'         => $name,
                    'display_name' => str_replace('-', ' ', $name),
                    'description'  => str_replace('-', ' ', $name),
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);
            }
        }
    }

    public function down()
    {
        if (!Schema::hasTable('permissions')) {
            return;
        }

        DB::table('permissions')
            ->whereIn('name', ['read-product-imports', 'rollback-product-imports'])
            ->delete();
    }
};
