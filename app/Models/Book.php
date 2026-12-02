<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Book extends Model
{
    use HasFactory;
    protected $fillable = [
    'user_id',
    'title',
    'author',
    'isbn',
    'published_at',
    'description',
    'image_url',
];

    public function genres()
{
    return $this->belongsToMany(Genre::class);
}

    public function favorites()
{
    return $this->hasMany(Favorite::class);
}

public function reviews()
{
    return $this->hasMany(Review::class);
}

public function favoritedByUsers()
{
    return $this->belongsToMany(User::class, 'favorites')
        ->withTimestamps();
}

}
