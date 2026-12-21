<?php

declare(strict_types=1);

namespace Tests\Feature\Persistence;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UnusedSkeletonTablesTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_keeps_auth_queue_failure_and_product_tables(): void
    {
        foreach ([
            'users',
            'password_reset_tokens',
            'failed_jobs',
            'households',
            'household_members',
            'household_invitations',
            'profiles',
            'body_snapshots',
            'food_preferences',
            'diet_plans',
            'diet_plan_servings',
            'progress_analyses',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
    }

    public function test_it_omits_unused_laravel_and_neuron_driver_tables(): void
    {
        foreach ([
            'sessions',
            'cache',
            'cache_locks',
            'jobs',
            'job_batches',
            'chat_messages',
            'workflow_store',
        ] as $table) {
            $this->assertFalse(Schema::hasTable($table), $table);
        }
    }
}
