<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InterventionCatalog extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'category',
        'target_group',
        'default_frequency',
        'description',
    ];
}
