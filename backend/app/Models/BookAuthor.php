<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookAuthor extends Model
{
    protected $fillable = ['name', 'bio'];

    public function books(): HasMany
    {
        return $this->hasMany(Book::class, 'author_id');
    }
}
