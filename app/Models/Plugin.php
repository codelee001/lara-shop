<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class Plugin extends Model
{
    protected $table = 'gm_plugins';

    protected $fillable = ['name', 'class_name', 'is_active', 'config'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'config'    => 'array',
        ];
    }
}
