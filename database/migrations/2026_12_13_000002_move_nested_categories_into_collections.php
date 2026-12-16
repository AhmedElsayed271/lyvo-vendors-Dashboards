<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Move the legacy nested `categories` rows into the explicit taxonomy:
     * depth 1 stays in `categories`, depth 2 becomes `collections`,
     * depth 3+ becomes `parent_collections` under their depth-2 ancestor.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('categories', 'parent_id')) {
            return;
        }

        $categories = DB::table('categories')->orderBy('id')->get();
        $byId = $categories->keyBy('id');

        $depthOf = function ($id) use ($byId) {
            $depth = 0;
            $current = $id;
            $seen = [];

            while ($current && isset($byId[$current]) && !isset($seen[$current])) {
                $seen[$current] = true;
                $depth++;
                $current = $byId[$current]->parent_id;
            }

            return $depth;
        };

        $ancestorAtDepth = function ($id, $targetDepth) use ($byId, $depthOf) {
            $current = $id;

            while ($current && isset($byId[$current])) {
                if ($depthOf($current) === $targetDepth) {
                    return $current;
                }

                $current = $byId[$current]->parent_id;
            }

            return null;
        };

        $copyTranslations = function ($fromTable, $fromKey, $fromId, $toTable, $toKey, $toId) {
            $rows = DB::table($fromTable)->where($fromKey, $fromId)->get();

            foreach ($rows as $row) {
                DB::table($toTable)->insert([
                    $toKey       => $toId,
                    'locale'      => $row->locale,
                    'name'        => $row->name,
                    'created_at'  => $row->created_at ?? null,
                    'updated_at'  => $row->updated_at ?? null,
                ]);
            }
        };

        $collectionMap = [];
        $movedIds = [];

        foreach ($categories as $category) {
            if ($depthOf($category->id) !== 2) {
                continue;
            }

            $rootId = $ancestorAtDepth($category->id, 1) ?: $category->parent_id;

            $newId = DB::table('collections')->insertGetId([
                'category_id' => $rootId,
                'status'      => $category->status,
                'deleted_at'  => $category->deleted_at ?? null,
                'created_at'  => $category->created_at,
                'updated_at'  => $category->updated_at,
            ]);

            $collectionMap[$category->id] = $newId;
            $movedIds[] = $category->id;

            $copyTranslations(
                'categories_translations', 'category_id', $category->id,
                'collections_translations', 'collection_id', $newId
            );
        }

        foreach ($categories as $category) {
            if ($depthOf($category->id) < 3) {
                continue;
            }

            $collectionAncestorId = $ancestorAtDepth($category->id, 2);

            if (!$collectionAncestorId || !isset($collectionMap[$collectionAncestorId])) {
                continue;
            }

            $newId = DB::table('parent_collections')->insertGetId([
                'collection_id' => $collectionMap[$collectionAncestorId],
                'status'        => $category->status,
                'deleted_at'    => $category->deleted_at ?? null,
                'created_at'    => $category->created_at,
                'updated_at'    => $category->updated_at,
            ]);

            $movedIds[] = $category->id;

            $copyTranslations(
                'categories_translations', 'category_id', $category->id,
                'parent_collections_translations', 'parent_collection_id', $newId
            );
        }

        if ($movedIds) {
            DB::table('categories_translations')->whereIn('category_id', $movedIds)->delete();
            DB::table('categories')->whereIn('id', $movedIds)->delete();
        }

        DB::table('categories')->update(['parent_id' => null]);

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('parent_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * Restores the moved rows back into `categories` as a nested tree.
     * Note: product links stored in `parent_collection_product` are not
     * restored (the legacy schema had no product-category relation).
     *
     * @return void
     */
    public function down()
    {
        if (!Schema::hasColumn('categories', 'parent_id')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->integer('parent_id')->nullable()->after('id');
            });
        }

        $copyTranslations = function ($fromTable, $fromKey, $fromId, $toTable, $toKey, $toId) {
            $rows = DB::table($fromTable)->where($fromKey, $fromId)->get();

            foreach ($rows as $row) {
                DB::table($toTable)->insert([
                    $toKey       => $toId,
                    'locale'      => $row->locale,
                    'name'        => $row->name,
                    'created_at'  => $row->created_at ?? null,
                    'updated_at'  => $row->updated_at ?? null,
                ]);
            }
        };

        $collectionToCategory = [];

        foreach (DB::table('collections')->orderBy('id')->get() as $collection) {
            $newId = DB::table('categories')->insertGetId([
                'parent_id'  => $collection->category_id,
                'status'     => $collection->status,
                'deleted_at' => $collection->deleted_at ?? null,
                'created_at' => $collection->created_at,
                'updated_at' => $collection->updated_at,
            ]);

            $collectionToCategory[$collection->id] = $newId;

            $copyTranslations(
                'collections_translations', 'collection_id', $collection->id,
                'categories_translations', 'category_id', $newId
            );
        }

        foreach (DB::table('parent_collections')->orderBy('id')->get() as $parentCollection) {
            if (!isset($collectionToCategory[$parentCollection->collection_id])) {
                continue;
            }

            $newId = DB::table('categories')->insertGetId([
                'parent_id'  => $collectionToCategory[$parentCollection->collection_id],
                'status'     => $parentCollection->status,
                'deleted_at' => $parentCollection->deleted_at ?? null,
                'created_at' => $parentCollection->created_at,
                'updated_at' => $parentCollection->updated_at,
            ]);

            $copyTranslations(
                'parent_collections_translations', 'parent_collection_id', $parentCollection->id,
                'categories_translations', 'category_id', $newId
            );
        }

        if (Schema::hasTable('parent_collection_product')) {
            DB::table('parent_collection_product')->delete();
        }

        DB::table('parent_collections_translations')->delete();
        DB::table('parent_collections')->delete();
        DB::table('collections_translations')->delete();
        DB::table('collections')->delete();
    }
};
