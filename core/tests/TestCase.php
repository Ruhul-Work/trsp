<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // Fail closed rather than ever migrating the application's configured database.
        if (DB::connection()->getDriverName() !== 'sqlite'
            || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Feature tests require an isolated SQLite :memory: database.');
        }

        // Search indexes are MySQL-specific; the upgrade tests do not exercise full-text search.
        DB::connection()->setSchemaGrammar(new class(DB::connection()) extends \Illuminate\Database\Schema\Grammars\SQLiteGrammar {
            public function compileFullText(\Illuminate\Database\Schema\Blueprint $blueprint, \Illuminate\Support\Fluent $command)
            {
                return [];
            }
        });

        $fixtureTables = [
            'users', 'options', 'products', 'bundle_products', 'personal_access_tokens',
            'menus', 'countries', 'cities', 'upazilas', 'product_sections',
            'home_banner1s', 'home_banner2s', 'campaigns', 'categories',
            'authors', 'publishers', 'subjects', 'subcategories', 'home_categories',
            'payment_methods',
        ];

        foreach ($fixtureTables as $tableName) {
            $migrationPath = database_path("migrations/2026_08_25_105829_create_{$tableName}_table.php");
            (require $migrationPath)->up();
        }

        // Offers were added to the running panel without a corresponding migration.
        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_active')->default(false);
            $table->string('type')->nullable();
            $table->timestamp('start_date')->nullable();
            $table->timestamp('end_date')->nullable();
            $table->timestamp('announcement_start_at')->nullable();
            $table->timestamp('announcement_end_at')->nullable();
            $table->timestamps();
        });

        Http::preventStrayRequests();
        Mail::fake();
        Queue::fake();
    }
}
