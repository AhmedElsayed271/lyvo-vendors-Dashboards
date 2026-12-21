<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Allow long product names (English and Arabic) that exceed 255 characters.
     */
    public function up()
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE products MODIFY title TEXT NOT NULL');
            DB::statement('ALTER TABLE product_translations MODIFY title TEXT NULL');
            DB::statement('ALTER TABLE product_import_items MODIFY title TEXT NULL');
        }
    }

    /**
     * Reverse the migration.
     */
    public function down()
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE products MODIFY title VARCHAR(255) NOT NULL');
            DB::statement('ALTER TABLE product_translations MODIFY title VARCHAR(255) NULL');
            DB::statement('ALTER TABLE product_import_items MODIFY title VARCHAR(255) NULL');
        }
    }
};
