<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkforceData;
use Tests\TestCase;

class DeploymentTest extends TestCase
{
    use RefreshDatabase, CreatesWorkforceData;

    public function test_seed_if_empty_seeds_a_fresh_database(): void
    {
        $this->artisan('app:seed-if-empty')->assertSuccessful();

        $this->assertSame(22, User::count());
    }

    public function test_seed_if_empty_leaves_existing_data_alone(): void
    {
        $this->makeAdmin();

        $this->artisan('app:seed-if-empty')
            ->expectsOutputToContain('seeding skipped')
            ->assertSuccessful();

        $this->assertSame(1, User::count());
    }

    public function test_links_use_https_behind_the_hosting_proxy(): void
    {
        $html = $this->get('/login', [
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'demo.example.app',
            'X-Forwarded-Port' => '443',
        ])->assertOk()->getContent();

        $this->assertStringContainsString('action="https://demo.example.app/login"', $html);
    }
}
