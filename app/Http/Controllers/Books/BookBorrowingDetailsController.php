<?php

namespace App\Http\Controllers\Books;

use App\Http\Controllers\Controller;
use App\Http\Requests\Books\BorrowBookRequest;
use App\Http\Requests\Books\ReturnBookRequest;
use App\Services\ApiResponseService;
use App\Services\Books\BookBorrowingDetailsService;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Exception;

class BookBorrowingDetailsController extends Controller
{
    public function __construct(
        private BookBorrowingDetailsService $service,
        private ApiResponseService $response
    ) {}

    public function borrow(BorrowBookRequest $request)
    {
        try {
            $record = $this->service->borrow(
                auth()->id(),
                $request->validated()['book_id']
            );

            Log::info('Book borrowed successfully', [
                'user_id' => auth()->id(),
                'book_id' => $request->validated()['book_id'],
                'borrowing_id' => $record->id,
                'due_at' => $record->due_at->toDateTimeString(),
            ]);

            return $this->response->successResponse(
                "Book borrowed successfully",
                [
                    'borrowing_id' => $record->id,
                    'book_id' => $record->book_id,
                    'borrowed_at' => $record->borrowed_at->toDateTimeString(),
                    'due_at' => $record->due_at->toDateTimeString(),
                    'status' => $record->status,
                ]
            );

        } catch (ModelNotFoundException $e) {
            return $this->response->notFoundResponse("Book not found");

        } catch (Exception $e) {
            Log::warning('Book borrow failed', [
                'user_id' => auth()->id(),
                'book_id' => $request->validated()['book_id'],
                'error' => $e->getMessage(),
            ]);

            return $this->response->errorResponse($e->getMessage(), null, 422);
        }
    }

    public function return(ReturnBookRequest $request)
    {
        try {
            $record = $this->service->returnBook(
                auth()->id(),
                $request->validated()['borrowing_id']
            );

            Log::info('Book returned successfully', [
                'user_id' => auth()->id(),
                'book_id' => $record->book_id,
                'borrowing_id' => $record->id,
                'borrowed_at' => $record->borrowed_at->toDateTimeString(),
                'returned_at' => $record->returned_at->toDateTimeString(),
            ]);

            return $this->response->successResponse(
                "Book returned successfully",
                [
                    'borrowing_id' => $record->id,
                    'book_id' => $record->book_id,
                    'borrowed_at' => $record->borrowed_at->toDateTimeString(),
                    'returned_at' => $record->returned_at->toDateTimeString(),
                    'status' => $record->status,
                ]
            );

        } catch (ModelNotFoundException $e) {
            return $this->response->notFoundResponse("Borrowing record not found");

        } catch (Exception $e) {
            Log::warning('Book return failed', [
                'user_id' => auth()->id(),
                'borrowing_id' => $request->validated()['borrowing_id'],
                'error' => $e->getMessage(),
            ]);

            return $this->response->errorResponse($e->getMessage(), null, 422);
        }
    }



      public function myBorrowedBooks()
    {
        try {
            $userId = auth()->id();
            $borrowedBooks = $this->service->getUserBorrowedBooks($userId);

            return $this->response->successResponse(
                "Borrowed books fetched successfully",
                $borrowedBooks
            );

        } catch (Exception $e) {
            Log::error('Failed to fetch borrowed books', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);

            return $this->response->errorResponse(
                "Failed to fetch borrowed books",
                null,
                500
            );
        }
    }

}


