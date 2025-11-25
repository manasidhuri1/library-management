<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\BookBorrowingDetails;
use Illuminate\Database\Eloquent\SoftDeletes;


class Book extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = [
        'title',
        'author',
        'genre',
        'isbn',
        'published_at',
        'copies_total',
        'copies_available',
    ];

    protected $casts = [
        'published_at' => 'date:Y-m-d',
        'copies_total' => 'integer',
        'copies_available' => 'integer',
    ];

    protected $hidden = ['created_at', 'updated_at'];

    public function borrowings()
    {
        return $this->hasMany(BookBorrowingDetails::class);
    }




}
