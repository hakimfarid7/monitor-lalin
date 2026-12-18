<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Camera extends Model
{
    protected $fillable = ['name', 'location', 'latitude', 'longitude', 'source_url', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];

    public function readings()
    {
        return $this->hasMany(Reading::class);
    }

    public function latestReading()
    {
        return $this->hasOne(Reading::class)->latestOfMany();
    }
}
