<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value', 'is_public'])]
class SiteSetting extends Model
{
    use HasFactory, HasUuids;

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
        ];
    }
}
