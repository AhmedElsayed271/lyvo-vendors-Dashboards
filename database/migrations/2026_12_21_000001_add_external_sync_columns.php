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
    public function up()
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->string('external_id', 100)->nullable()->unique()->after('id');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('external_id', 100)->nullable()->unique()->after('id');
            $table->string('external_sku', 100)->nullable()->unique()->after('sku');
        });

        Schema::table('product_imports', function (Blueprint $table) {
            if (!Schema::hasColumn('product_imports', 'mode')) {
                $table->string('mode', 20)->default('standard')->after('vendor_id');
            }
        });

        // External product sync spans multiple vendors, so the import-level
        // vendor is optional. The column is already nullable on fresh installs;
        // existing MySQL databases need an explicit alteration.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE product_imports DROP FOREIGN KEY product_imports_vendor_id_foreign');
            DB::statement('ALTER TABLE product_imports MODIFY vendor_id BIGINT UNSIGNED NULL');
            DB::statement('ALTER TABLE product_imports ADD CONSTRAINT product_imports_vendor_id_foreign FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        Schema::table('product_imports', function (Blueprint $table) {
            if (Schema::hasColumn('product_imports', 'mode')) {
                $table->dropColumn('mode');
            }
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['external_id']);
            $table->dropUnique(['external_sku']);
            $table->dropColumn(['external_id', 'external_sku']);
        });

        Schema::table('vendors', function (Blueprint $table) {
            $table->dropUnique(['external_id']);
            $table->dropColumn('external_id');
        });
    }
};
