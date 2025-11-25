<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Book;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class BookBorrowingDetails extends Model
{
    use HasFactory;

    protected $table = 'book_borrowing_details';
    
    protected $fillable = [
        'user_id',
        'book_id',
        'borrowed_at',
        'due_at',
        'returned_at',
        'status',
    ];
    protected $casts = [
        'borrowed_at' => 'datetime',
        'due_at' => 'datetime',
        'returned_at' => 'datetime',
    ];


    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    
    // Accessors
    public function getIsOverdueAttribute(): bool
    {
        return $this->status === 'borrowed' && now()->isAfter($this->due_at);
    }
}
