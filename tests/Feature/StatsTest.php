<?php

namespace Tests\Feature;

use App\Models\DailyStat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StatsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->create());
    }

    public function test_overview_sums_the_selected_range_and_computes_change(): void
    {
        // Previous 7-day window: 10 logins/day; current window: 20/day → +100%
        foreach (range(13, 7) as $daysAgo) {
            DailyStat::create(['date' => now()->subDays($daysAgo)->toDateString(), 'logins' => 10, 'signups' => 1, 'reports_generated' => 2, 'active_projects' => 3]);
        }
        foreach (range(6, 0) as $daysAgo) {
            DailyStat::create(['date' => now()->subDays($daysAgo)->toDateString(), 'logins' => 20, 'signups' => 2, 'reports_generated' => 4, 'active_projects' => 3]);
        }

        $response = $this->getJson('/api/stats/overview?range=7')->assertOk();

        $logins = $response->json('metrics.logins');
        $this->assertSame(140, $logins['value']);
        // change_pct round-trips through JSON: whole floats decode as int, so compare loosely
        $this->assertEquals(100, $logins['change_pct']);
        $this->assertSame(3, $response->json('metrics.active_projects.value'));
    }

    public function test_overview_change_is_null_when_previous_period_is_empty(): void
    {
        DailyStat::create(['date' => now()->toDateString(), 'logins' => 5, 'signups' => 1, 'reports_generated' => 1, 'active_projects' => 1]);

        $this->getJson('/api/stats/overview?range=7')
            ->assertOk()
            ->assertJsonPath('metrics.logins.change_pct', null);
    }

    public function test_activity_series_respects_range_and_is_ordered(): void
    {
        foreach (range(40, 0) as $daysAgo) {
            DailyStat::create(['date' => now()->subDays($daysAgo)->toDateString(), 'logins' => $daysAgo, 'signups' => 1, 'reports_generated' => 0, 'active_projects' => 1]);
        }

        $series = $this->getJson('/api/stats/activity?range=7')->assertOk()->json('series');

        $this->assertCount(8, $series); // 7 past days + today
        $dates = array_column($series, 'date');
        $sorted = $dates;
        sort($sorted);
        $this->assertSame($sorted, $dates);
    }

    public function test_invalid_range_falls_back_to_thirty_days(): void
    {
        $this->getJson('/api/stats/activity?range=999')
            ->assertOk()
            ->assertJsonPath('range_days', 30);
    }
}
