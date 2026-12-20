<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\ProductImageNaming;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ResetSystem extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'system:reset
                            {--force : Skip the confirmation prompt}
                            {--dry-run : Show what would be deleted without deleting anything}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Wipe all application data (vendors, products, catalog, imports, logs, ...) and keep only superadmin accounts';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $superAdminIds = User::withTrashed()
            ->where(function ($query) {
                $query->where('super', 1)
                    ->orWhereHas('roles', function ($role) {
                        $role->where('name', 'superadmin');
                    });
            })
            ->pluck('id')
            ->map(function ($id) {
                return (int) $id;
            })
            ->unique()
            ->values()
            ->all();

        if (empty($superAdminIds)) {
            $this->error('No superadmin account found. Aborting: the system will not be wiped without a superadmin.');

            return 1;
        }

        $dryRun = (bool) $this->option('dry-run');

        if (!$dryRun && !$this->option('force')
            && !$this->confirm('This will permanently delete all data except superadmin accounts. Continue?')) {
            $this->warn('Aborted.');

            return 0;
        }

        $counts = [];
        $mediaToDelete = collect();

        DB::transaction(function () use (&$counts, &$mediaToDelete, $superAdminIds, $dryRun) {
            // Child tables first so foreign keys never block the wipe.
            $tables = [
                'product_import_items',
                'product_imports',
                'product_videos',
                'product_images',
                'product_translations',
                'parent_collection_product',
                'parent_collections_translations',
                'parent_collections',
                'collections_translations',
                'collections',
                'categories_translations',
                'categories',
                'products',
                'vendors',
                'activity_log',
                'notifications',
                'password_resets',
                'jobs',
                'failed_jobs',
                'websockets_statistics_entries',
            ];

            foreach ($tables as $table) {
                if (!Schema::hasTable($table)) {
                    continue;
                }

                $counts[$table] = DB::table($table)->count();

                if (!$dryRun) {
                    DB::table($table)->delete();
                }
            }

            // User-owned pivot rows: keep only the superadmin ones.
            foreach (['role_user', 'permission_user'] as $table) {
                if (!Schema::hasTable($table)) {
                    continue;
                }

                $query = DB::table($table)->whereNotIn('user_id', $superAdminIds);
                $counts[$table] = (clone $query)->count();

                if (!$dryRun) {
                    $query->delete();
                }
            }

            // Temporary login tokens: keep the superadmin tokens.
            if (Schema::hasTable('personal_access_tokens')) {
                $query = DB::table('personal_access_tokens')->where(function ($query) use ($superAdminIds) {
                    $query->where('tokenable_type', '!=', User::class)
                        ->orWhereNull('tokenable_type')
                        ->orWhereNotIn('tokenable_id', $superAdminIds);
                });

                $counts['personal_access_tokens'] = (clone $query)->count();

                if (!$dryRun) {
                    $query->delete();
                }
            }

            // Legacy polymorphic images: keep the superadmin ones.
            if (Schema::hasTable('images')) {
                $query = DB::table('images')->where(function ($query) use ($superAdminIds) {
                    $query->where('imageable_type', '!=', User::class)
                        ->orWhereNull('imageable_type')
                        ->orWhereNotIn('imageable_id', $superAdminIds);
                });

                $counts['images'] = (clone $query)->count();

                if (!$dryRun) {
                    $query->delete();
                }
            }

            // Spatie media: keep the superadmin files/records.
            if (Schema::hasTable('media')) {
                $mediaToDelete = DB::table('media')->get()->reject(function ($media) use ($superAdminIds) {
                    return $this->isSuperAdminOwned($media->model_type, $media->model_id, $superAdminIds);
                })->values();

                $counts['media'] = $mediaToDelete->count();

                if (!$dryRun && $mediaToDelete->isNotEmpty()) {
                    DB::table('media')->whereIn('id', $mediaToDelete->pluck('id')->all())->delete();
                }
            }

            // Finally remove every user except superadmins.
            $usersQuery = DB::table('users')->whereNotIn('id', $superAdminIds);
            $counts['users'] = (clone $usersQuery)->count();

            if (!$dryRun) {
                $usersQuery->delete();
            }
        });

        if ($dryRun) {
            $this->info('Dry run: nothing was deleted.');
        } else {
            $this->info('System reset completed. Kept superadmin user id(s): ' . implode(', ', $superAdminIds));

            $this->deleteFiles($mediaToDelete);
        }

        $this->table(
            ['Table', $dryRun ? 'Rows to delete' : 'Rows deleted'],
            collect($counts)->map(function ($count, $table) {
                return [$table, $count];
            })->values()->all()
        );

        return 0;
    }

    /**
     * Check whether a polymorphic record belongs to a superadmin user.
     */
    private function isSuperAdminOwned(?string $type, $id, array $superAdminIds): bool
    {
        return $type === User::class && in_array((int) $id, $superAdminIds, true);
    }

    /**
     * Delete product images, vendor logos, user avatars and media files.
     */
    private function deleteFiles($mediaToDelete): void
    {
        $files = [
            'product_images' => $this->clearDirectory(
                Storage::disk('public')->path(ProductImageNaming::DIRECTORY),
                ['.gitignore']
            ),
            'vendor_logos'   => $this->clearDirectory(public_path('uploads/vendors'), ['.gitignore']),
            'user_avatars'   => $this->clearDirectory(public_path('uploads/users'), ['default.jpg', '.gitignore']),
            'media_files'    => 0,
        ];

        foreach ($mediaToDelete as $media) {
            $disk = $media->disk ?: 'public';

            if (Storage::disk($disk)->deleteDirectory((string) $media->id)) {
                $files['media_files']++;
            }

            if (!empty($media->conversions_disk) && $media->conversions_disk !== $disk) {
                Storage::disk($media->conversions_disk)->deleteDirectory((string) $media->id);
            }
        }

        $this->table(
            ['Files', 'Deleted'],
            collect($files)->map(function ($count, $group) {
                return [$group, $count];
            })->values()->all()
        );
    }

    /**
     * Recursively delete the contents of a directory while keeping the given root files.
     */
    private function clearDirectory(string $path, array $keepFiles = []): int
    {
        if (!File::isDirectory($path)) {
            return 0;
        }

        $deleted = 0;

        foreach (File::files($path) as $file) {
            if (in_array($file->getFilename(), $keepFiles, true)) {
                continue;
            }

            if (File::delete($file->getPathname())) {
                $deleted++;
            }
        }

        foreach (File::directories($path) as $directory) {
            $deleted += $this->clearDirectory($directory);
            File::deleteDirectory($directory);
        }

        return $deleted;
    }
}
