<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Store a before/after snapshot for every product touched by an import so
     * the whole import can be rolled back later.
     */
    public function up()
    {
        Schema::create('product_import_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_import_id')->constrained('product_imports')->cascadeOnDelete();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedInteger('row_number')->default(0);
            $table->string('action', 20);
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->string('before_hash', 64)->nullable();
            $table->string('after_hash', 64)->nullable();
            $table->timestamp('rolled_back_at')->nullable();
            $table->timestamps();

            $table->unique(['product_import_id', 'product_id'], 'product_import_changes_import_product_unique');
            $table->index('product_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('product_import_changes');
    }
};
