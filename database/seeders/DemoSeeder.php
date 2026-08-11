<?php

namespace Database\Seeders;

use App\Models\DailyStat;
use App\Models\Event;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'demo@abemt.dev'],
            ['name' => 'Demo User', 'password' => Hash::make('password')]
        );

        $projects = collect([
            ['name' => 'Phoenix', 'tasks_count' => 45],
            ['name' => 'Godzilla', 'tasks_count' => 89],
            ['name' => 'Hermes', 'tasks_count' => 32],
            ['name' => 'Atlas', 'tasks_count' => 64],
            ['name' => 'Nova', 'tasks_count' => 27],
        ])->map(fn ($p) => Project::updateOrCreate(['name' => $p['name']], $p + ['status' => 'active']));

        $actors = ['Alex Johnson', 'Maria Garcia', 'James Smith', 'Priya Patel', 'Daniel Kim', 'Sara Ahmed'];
        $types = [
            'login' => ':actor signed in',
            'signup' => ':actor created an account',
            'report_generated' => ':actor generated a quarterly report',
            'task_created' => ':actor added a task to :project',
            'project_updated' => ':actor updated project :project',
        ];

        // 90 days of daily stats with a gentle upward trend + weekday seasonality
        foreach (range(89, 0) as $daysAgo) {
            $date = now()->subDays($daysAgo);
            $growth = 1 + (89 - $daysAgo) * 0.004;
            $weekday = $date->isWeekend() ? 0.6 : 1.0;

            DailyStat::updateOrCreate(['date' => $date->toDateString()], [
                'logins' => (int) round(rand(90, 140) * $growth * $weekday),
                'signups' => (int) round(rand(3, 12) * $growth * $weekday),
                'reports_generated' => (int) round(rand(8, 20) * $growth * $weekday),
                'active_projects' => $projects->count(),
            ]);
        }

        // ~350 raw events across the same window for the activity feed
        if (Event::count() === 0) {
            foreach (range(1, 350) as $i) {
                $type = array_rand($types);
                $actor = $actors[array_rand($actors)];
                $project = $projects->random();

                Event::create([
                    'actor_name' => $actor,
                    'project_id' => in_array($type, ['task_created', 'project_updated']) ? $project->id : null,
                    'type' => $type,
                    'description' => strtr($types[$type], [':actor' => $actor, ':project' => $project->name]),
                    'occurred_at' => now()->subMinutes(rand(1, 90 * 24 * 60)),
                ]);
            }
        }
    }
}
