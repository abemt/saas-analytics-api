<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ActivityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->create());
    }

    public function test_activities_are_paginated_and_sorted_newest_first(): void
    {
        foreach (range(1, 15) as $i) {
            Event::create([
                'actor_name' => "User $i",
                'type' => 'login',
                'description' => "User $i signed in",
                'occurred_at' => now()->subMinutes($i),
            ]);
        }

        $response = $this->getJson('/api/activities?per_page=10')->assertOk();

        $this->assertSame(15, $response->json('total'));
        $this->assertCount(10, $response->json('data'));
        $this->assertSame('User 1 signed in', $response->json('data.0.description'));
    }

    public function test_activities_search_filters_by_actor_and_description(): void
    {
        Event::create(['actor_name' => 'Maria Garcia', 'type' => 'login', 'description' => 'Maria Garcia signed in', 'occurred_at' => now()]);
        Event::create(['actor_name' => 'James Smith', 'type' => 'login', 'description' => 'James Smith signed in', 'occurred_at' => now()]);

        $response = $this->getJson('/api/activities?search=Maria')->assertOk();

        $this->assertSame(1, $response->json('total'));
        $this->assertSame('Maria Garcia', $response->json('data.0.actor_name'));
    }

    public function test_invalid_sort_column_is_rejected(): void
    {
        $this->getJson('/api/activities?sort=password')->assertUnprocessable();
    }

    public function test_project_stats_only_include_active_projects(): void
    {
        Project::create(['name' => 'Active One', 'status' => 'active', 'tasks_count' => 5]);
        Project::create(['name' => 'Old One', 'status' => 'archived', 'tasks_count' => 99]);

        $projects = $this->getJson('/api/projects/stats')->assertOk()->json('projects');

        $this->assertCount(1, $projects);
        $this->assertSame('Active One', $projects[0]['name']);
    }
}
