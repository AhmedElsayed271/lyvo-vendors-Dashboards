<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Taxonomy becomes three explicit levels:
     *   categories (existing) -> collections -> parent_collections -> products (many-to-many)
     */
    public function up()
    {
        Schema::create('collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->tinyInteger('status')->default(1)->comment('1->active, 0-> un active');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('collections_translations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('collection_id');
            $table->string('locale')->index();
            $table->string('name');
            $table->timestamps();

            $table->unique(['collection_id', 'locale']);
            $table->foreign('collection_id')->references('id')->on('collections')->onDelete('cascade');
        });

        Schema::create('parent_collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_id')->constrained('collections')->cascadeOnDelete();
            $table->tinyInteger('status')->default(1)->comment('1->active, 0-> un active');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('parent_collections_translations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('parent_collection_id');
            $table->string('locale')->index();
            $table->string('name');
            $table->timestamps();

            $table->unique(['parent_collection_id', 'locale'], 'parent_coll_trans_pc_locale_unique');
            $table->foreign('parent_collection_id')->references('id')->on('parent_collections')->onDelete('cascade');
        });

        Schema::create('parent_collection_product', function (Blueprint $table) {
            $table->foreignId('parent_collection_id')->constrained('parent_collections')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['parent_collection_id', 'product_id'], 'parent_coll_product_unique');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('parent_collection_product');
        Schema::dropIfExists('parent_collections_translations');
        Schema::dropIfExists('parent_collections');
        Schema::dropIfExists('collections_translations');
        Schema::dropIfExists('collections');
    }
};
