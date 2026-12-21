<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the extra product fields used by the products listing filters.
     */
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('customer')->nullable()->after('vendor_id');
            $table->string('type', 100)->nullable()->after('sku');
            $table->tinyInteger('sale_status')->default(0)->after('status');
            $table->tinyInteger('variants')->default(0)->after('sale_status');
            $table->string('currency', 10)->default('EGP')->after('price');
            $table->integer('sort_index')->default(0)->after('variants');

            $table->index('customer', 'products_customer_index');
            $table->index('type', 'products_type_index');
            $table->index('sale_status', 'products_sale_status_index');
            $table->index('variants', 'products_variants_index');
            $table->index('currency', 'products_currency_index');
            $table->index('sort_index', 'products_sort_index_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_customer_index');
            $table->dropIndex('products_type_index');
            $table->dropIndex('products_sale_status_index');
            $table->dropIndex('products_variants_index');
            $table->dropIndex('products_currency_index');
            $table->dropIndex('products_sort_index_index');

            $table->dropColumn([
                'customer',
                'type',
                'sale_status',
                'variants',
                'currency',
                'sort_index',
            ]);
        });
    }
};
