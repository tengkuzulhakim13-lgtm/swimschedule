<?php

namespace App\Models;

use Database\Factories\PoolFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** A pool where class sessions take place. */
class Pool extends Model
{
    /** @use HasFactory<PoolFactory> */
    use HasFactory;

    protected $fillable = ['name', 'lane_count'];

    protected function casts(): array
    {
        return [
            'lane_count' => 'integer',
        ];
    }
}
