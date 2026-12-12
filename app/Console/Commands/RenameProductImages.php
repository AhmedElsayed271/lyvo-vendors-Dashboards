<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\ProductImageRenamer;
use Illuminate\Console\Command;

class RenameProductImages extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:images:rename
                            {--dry-run : Show what would be renamed without touching any file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Rename old product image files so they follow the product SKU (SKU.jpg, SKU_1.jpg ...)';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(ProductImageRenamer $renamer)
    {
        $dryRun = (bool) $this->option('dry-run');
        $totals = ['renamed' => 0, 'skipped' => 0, 'missing' => 0];
        $missingProducts = [];

        Product::with('images')->chunkById(100, function ($products) use ($renamer, $dryRun, &$totals, &$missingProducts) {
            foreach ($products as $product) {
                if ($product->images->isEmpty()) {
                    continue;
                }

                $summary = $renamer->renameProduct($product, $dryRun);

                $totals['renamed'] += $summary['renamed'];
                $totals['skipped'] += $summary['skipped'];
                $totals['missing'] += $summary['missing'];

                foreach ($summary['changes'] as $change) {
                    $this->line(
                        ($dryRun ? '[dry-run] ' : '')
                        . 'Product #' . $product->id . ' (SKU: ' . ($product->sku ?: '-') . '): '
                        . $change['from'] . ' -> ' . $change['to']
                    );
                }

                if ($summary['missing'] > 0) {
                    $missingProducts[] = '#' . $product->id . ' (SKU: ' . ($product->sku ?: '-') . ')';
                }
            }
        });

        if ($missingProducts) {
            $this->warn('Some image files were missing on disk and were skipped: ' . implode(', ', $missingProducts));
        }

        $this->info(
            ($dryRun ? 'Dry run' : 'Done') . ': ' . sprintf(
                '%d renamed, %d already correct, %d missing.',
                $totals['renamed'],
                $totals['skipped'],
                $totals['missing']
            )
        );

        return 0;
    }
}
