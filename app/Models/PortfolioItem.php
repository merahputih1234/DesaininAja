<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Tabel dari Tahap 2: title, category, image_path, description, is_published (default 1), sort_order. */
class PortfolioItem extends Model
{
    protected $fillable = ['title', 'category', 'image_path', 'description', 'is_published', 'sort_order'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }
}
