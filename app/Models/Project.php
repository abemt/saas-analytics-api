<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = ['name', 'status', 'tasks_count'];

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }
}
