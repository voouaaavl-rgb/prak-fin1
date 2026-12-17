<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Direction extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'description', 'placeholder', 'icon', 'sort'];

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function placeholderUrl(): string
    {
        return asset('images/placeholders/'.$this->placeholder);
    }
}
