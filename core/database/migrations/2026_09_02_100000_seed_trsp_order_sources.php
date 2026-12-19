<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $timestamp = now();
        $sources = [
            [
                'name' => 'TRSP Website',
                'slug' => 'website',
                'code' => 'TRSP_WEB',
                'description' => 'Orders placed from the TRSP website storefront.',
                'status' => 1,
                'sort_order' => 1,
                'is_system' => true,
            ],
            [
                'name' => 'TRSP POS',
                'slug' => 'pos',
                'code' => 'TRSP_POS',
                'description' => 'Orders created from the TRSP backend POS flow.',
                'status' => 1,
                'sort_order' => 2,
                'is_system' => true,
            ],
            [
                'name' => 'TRSP App',
                'slug' => 'app',
                'code' => 'TRSP_APP',
                'description' => 'Orders received through the TRSP mobile application API.',
                'status' => 1,
                'sort_order' => 3,
                'is_system' => true,
            ],
            [
                'name' => 'Knowledge Drive Website',
                'slug' => 'knowledge_drive_website',
                'code' => 'KDW',
                'description' => 'Orders received from the Knowledge Drive website integration.',
                'status' => 1,
                'sort_order' => 4,
                'is_system' => true,
            ],
            [
                'name' => 'Knowledge Drive App',
                'slug' => 'knowledge_drive_app',
                'code' => 'KDA',
                'description' => 'Orders received from the Knowledge Drive application integration.',
                'status' => 1,
                'sort_order' => 5,
                'is_system' => true,
            ],
            [
                'name' => 'Kids',
                'slug' => 'kids',
                'code' => 'KIDS',
                'description' => 'Orders received from the Kids platform.',
                'status' => 1,
                'sort_order' => 6,
                'is_system' => true,
            ],
        ];

        foreach ($sources as $source) {
            $existingSource = DB::table('order_sources')
                ->where('slug', $source['slug'])
                ->first();

            if ($existingSource) {
                DB::table('order_sources')
                    ->where('id', $existingSource->id)
                    ->update(array_merge($source, ['updated_at' => $timestamp]));

                continue;
            }

            DB::table('order_sources')->insert(
                array_merge($source, ['created_at' => $timestamp, 'updated_at' => $timestamp])
            );
        }

        $sourceIds = DB::table('order_sources')->pluck('id', 'slug');
        $legacySourceValues = [
            'website' => ['website', 'web', 'trsp website', 'trsp_web'],
            'pos' => ['pos', 'trsp pos', 'trsp_pos'],
            'app' => ['app', 'trsp app', 'trsp_app'],
            'knowledge_drive_website' => ['knowledge drive website', 'knowledge_drive_website', 'kdw'],
            'knowledge_drive_app' => ['knowledge drive app', 'knowledge_drive_app', 'kda'],
            'kids' => ['kids'],
        ];

        foreach ($legacySourceValues as $slug => $values) {
            if (! isset($sourceIds[$slug])) {
                continue;
            }

            DB::table('orders')
                ->whereNull('order_source_id')
                ->whereIn(DB::raw('LOWER(TRIM(source))'), $values)
                ->update(['order_source_id' => $sourceIds[$slug]]);
        }
    }

    public function down(): void
    {
        // Source history must remain intact; this migration is intentionally non-destructive.
    }
};
