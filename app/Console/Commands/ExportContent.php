<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Exports the public CMS content to a JSON snapshot plus the public-disk files its rows
 * reference, for seeding previews and fresh installs. Run on demand (see
 * .scripts/pull-content.sh); the snapshot is not kept in sync with the CMS. Only content the
 * live site already shows is exported, because the snapshot is committed to a public repo:
 * never prospects, reply examples, chat queries, users or anything unpublished.
 */
#[Signature('content:export {--path= : Base directory to write to instead of database/seeders/content}')]
#[Description('Export public CMS content to database/seeders/content/snapshot.json and copy its files')]
class ExportContent extends Command
{
    /**
     * The exported tables, in an order that lets foreign keys resolve on import.
     *
     * @var list<string>
     */
    public const Tables = [
        'quotes',
        'pages',
        'spotlights',
        'gallery_photos',
        'faq_items',
        'site_settings',
    ];

    /**
     * Columns that hide a row from the live site; only visible rows are exported.
     *
     * @var array<string, string>
     */
    private const VisibleOnly = [
        'quotes' => 'is_active',
        'pages' => 'is_published',
    ];

    public function handle(): int
    {
        $base = rtrim((string) ($this->option('path') ?: database_path('seeders/content')), '/');
        $disk = Storage::disk('public');

        $snapshot = [];
        $referenced = [];

        foreach (self::Tables as $table) {
            if (! Schema::hasTable($table)) {
                $this->warn("Skipping {$table}: no such table.");

                continue;
            }

            $query = DB::table($table)->orderBy('id');

            if (isset(self::VisibleOnly[$table])) {
                $query->where(self::VisibleOnly[$table], true);
            }

            $snapshot[$table] = $query->get()->map(fn (object $row): array => (array) $row)->all();

            foreach ($snapshot[$table] as $row) {
                foreach ($row as $value) {
                    if (is_string($value) && preg_match('#^[\w.\-]+(/[\w.\-]+)+$#', $value) && ! str_contains($value, '..') && $disk->exists($value)) {
                        $referenced[$value] = true;
                    }
                }
            }
        }

        $snapshot['exported_at'] = now()->toIso8601String();

        File::ensureDirectoryExists($base);

        foreach (array_keys($referenced) as $file) {
            File::ensureDirectoryExists(dirname("{$base}/{$file}"));
            File::put("{$base}/{$file}", $disk->get($file));
        }

        $removed = 0;

        foreach (File::directories($base) as $directory) {
            foreach (File::allFiles($directory) as $file) {
                $relative = basename($directory).'/'.$file->getRelativePathname();

                if (! isset($referenced[$relative])) {
                    File::delete($file->getPathname());
                    $removed++;
                }
            }

            if (File::allFiles($directory) === []) {
                File::deleteDirectory($directory);
            }
        }

        File::put("{$base}/snapshot.json", json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n");

        $this->info(sprintf('Exported %d tables and %d files to %s (%d stale files removed).', count($snapshot) - 1, count($referenced), $base, $removed));

        return self::SUCCESS;
    }
}
