<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $topLevel = fn (string $path) => DB::table('pages')->whereNull('parent_id')->where('path', $path);

        if (DB::table('pages')->where('path', 'latest-news')->exists()) {
            return;
        }

        $about = $topLevel('about')->first();
        $services = $topLevel('services')->first();

        if ($about === null || $services === null) {
            return;
        }

        $position = max($about->sort_order, $services->sort_order);

        DB::transaction(function () use ($topLevel, $position): void {
            DB::table('pages')
                ->whereNull('parent_id')
                ->where('sort_order', '>=', $position)
                ->increment('sort_order');

            DB::table('pages')->insert([
                'parent_id' => null,
                'title' => 'Latest News',
                'slug' => 'latest-news',
                'path' => 'latest-news',
                'template' => 'news',
                'sort_order' => $position,
                'is_published' => false,
                'show_in_nav' => true,
                'nav_anchor' => null,
                'meta_title' => 'Latest News | Dream World Cirque',
                'meta_description' => 'News, recent shows and behind-the-scenes updates from Dream World Cirque, a Los Angeles boutique aerial and cirque company.',
                'hero_heading' => 'Latest News',
                'hero_subheading' => 'Updates from under the big top',
                'hero_image' => $topLevel('gallery')->value('hero_image'),
                'section_eyebrow' => 'From the ring',
                'section_heading' => 'Latest news',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $page = DB::table('pages')->where('path', 'latest-news')->first();

        if ($page === null) {
            return;
        }

        DB::transaction(function () use ($page): void {
            DB::table('pages')->where('id', $page->id)->delete();

            DB::table('pages')
                ->whereNull('parent_id')
                ->where('sort_order', '>', $page->sort_order)
                ->decrement('sort_order');
        });
    }
};
