<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Tabel dari Tahap 2: client_name, content, rating, is_published. */
class Testimonial extends Model
{
    protected $fillable = ['client_name', 'content', 'rating', 'is_published'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'rating' => 'integer'];
    }
}
