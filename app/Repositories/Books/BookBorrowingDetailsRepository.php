<?php

namespace App\Repositories\Books;

use App\Models\BookBorrowingDetails;

class BookBorrowingDetailsRepository
{
    public function create(array $data): BookBorrowingDetails
    {
        return BookBorrowingDetails::create($data);
    }

    public function findActiveBorrow(int $userId, int $bookId): ?BookBorrowingDetails
    {
        return BookBorrowingDetails::where('user_id', $userId)
            ->where('book_id', $bookId)
            ->where('status', 'borrowed')
            ->first();
    }

    public function activeBorrowCount(int $userId): int
    {
        return BookBorrowingDetails::where('user_id', $userId)
            ->where('status', 'borrowed')
            ->count();
    }

    public function findById(int $id): BookBorrowingDetails
    {
        return BookBorrowingDetails::findOrFail($id);
    }

    public function markReturned(BookBorrowingDetails $record): BookBorrowingDetails
    {
        $record->update([
            'status'      => 'returned',
            'returned_at' => now(),
        ]);

        return $record->fresh();
    }


     public function getUserActiveBorrowings(int $userId)
    {
        return BookBorrowingDetails::with('book')
            ->where('user_id', $userId)
            ->where('status', 'borrowed')
            ->orderBy('borrowed_at', 'desc')
            ->get()
            ->map(function ($borrowing) {
                return [
                    'id' => $borrowing->id,
                    'borrowing_id' => $borrowing->id,
                    'book_id' => $borrowing->book_id,
                    'borrowed_at' => $borrowing->borrowed_at->toIso8601String(),
                    'due_at' => $borrowing->due_at->toIso8601String(),
                    'status' => $borrowing->status,
                    'book' => [
                        'id' => $borrowing->book->id,
                        'title' => $borrowing->book->title,
                        'author' => $borrowing->book->author,
                        'genre' => $borrowing->book->genre,
                        'isbn' => $borrowing->book->isbn,
                    ]
                ];
            });
    }
}

