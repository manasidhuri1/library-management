<?php
namespace App\Services\Books;

use App\Models\Book;
use App\Repositories\Books\BookBorrowingDetailsRepository;
use Illuminate\Support\Facades\DB;
use Exception;

class BookBorrowingDetailsService
{
    protected BookBorrowingDetailsRepository $repository;

    public function __construct(BookBorrowingDetailsRepository $repository)
    {
        $this->repository = $repository;
    }

    public function borrow(int $userId, int $bookId)
    {
        return DB::transaction(function () use ($userId, $bookId) {
            // Lock book row for atomic operation
            $book = Book::where('id', $bookId)->lockForUpdate()->firstOrFail();

            // Check if copies available
            if ($book->copies_available < 1) {
                throw new Exception("No copies available for this book");
            }

            // Check if user already borrowed this book
            $alreadyBorrowed = $this->repository->findActiveBorrow($userId, $bookId);
            if ($alreadyBorrowed) {
                throw new Exception("You have already borrowed this book");
            }

            $maxBorrows = (int) env('MAX_ACTIVE_BORROWS', 5);
            $activeCount = $this->repository->activeBorrowCount($userId);

            if ($activeCount >= $maxBorrows) {
                throw new Exception("Maximum borrow limit reached ({$maxBorrows} books)");
            }

            // Decrement copies atomically
            $book->decrement('copies_available');

            $durationDays = (int) env('BORROW_DURATION_DAYS', 14);

            // Create borrowing record
            return $this->repository->create([
                'user_id'     => $userId,
                'book_id'     => $bookId,
                'borrowed_at' => now(),
                'due_at'      => now()->addDays($durationDays),
                'status'      => 'borrowed'
            ]);
        });
    }

    public function returnBook(int $userId, int $borrowId)
    {
        return DB::transaction(function () use ($userId, $borrowId) {
            $record = $this->repository->findById($borrowId);

            // Check ownership
            if ($record->user_id !== $userId) {
                throw new Exception("You can only return books that you borrowed");
            }

            // Check if already returned
            if ($record->status === 'returned') {
                throw new Exception("This book has already been returned");
            }

            // Mark as returned
            $updated = $this->repository->markReturned($record);

            // Increment copies available
            $record->book->increment('copies_available');

            return $updated;
        });
    }


    public function getUserBorrowedBooks(int $userId)
    {
        return $this->repository->getUserActiveBorrowings($userId);
    }
}
