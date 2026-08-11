<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyStat extends Model
{
    protected $fillable = ['date', 'logins', 'signups', 'reports_generated', 'active_projects'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }
}
