<?php

namespace App\Http\Controllers\Books;

use App\Http\Controllers\Controller;
use App\Http\Requests\Books\AddBookRequest;
use App\Http\Requests\Books\UpdateBookRequest;
use App\Services\ApiResponseService;
use App\Services\Books\BookService;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Exception;


class BookController extends Controller
{
    public function __construct(
        private BookService $bookService,
        private ApiResponseService $apiResponseService
    ) 
    {
    }


    

    public function index(Request $request)
    {
        try {
            $filters = $request->only(['title', 'author', 'genre']);
            $perPage = (int) $request->get('per_page', 15);
            
            // Validate per_page range
            $perPage = min(max($perPage, 1), 100); // Between 1-100

            $books = $this->bookService->list($filters, $perPage);

            return $this->apiResponseService->successResponse(
                "Books fetched successfully", 
                $books
            );
            
        } catch (Exception $e) {
            return $this->apiResponseService->errorResponse(
                "Failed to fetch books",
                null,
                500
            );
        }
    }

    public function store(AddBookRequest $request)
    {
        try {
            $book = $this->bookService->create($request->validated());

            return $this->apiResponseService->successResponse(
                "Book added successfully", 
                $book, 
                201
            );
            
        } catch (Exception $e) {
            return $this->apiResponseService->errorResponse(
                "Failed to add book",
                null,
                500
            );
        }
    }

    public function show($id)
    {
        try {
            $book = $this->bookService->find($id);
            
            return $this->apiResponseService->successResponse(
                "Book details", 
                $book
            );
            
        } catch (ModelNotFoundException $e) {
            return $this->apiResponseService->notFoundResponse(
                "Book not found"
            );
            
        } catch (Exception $e) {
            return $this->apiResponseService->errorResponse(
                "Failed to fetch book details",
                null,
                500
            );
        }
    }

    public function update(UpdateBookRequest $request, $id)
    {
        try {
            $book = $this->bookService->find($id);
            $updated = $this->bookService->update($book, $request->validated());

            return $this->apiResponseService->successResponse(
                "Book updated successfully", 
                $updated
            );
            
        } catch (ModelNotFoundException $e) {
            return $this->apiResponseService->notFoundResponse(
                "Book not found"
            );
            
        } catch (Exception $e) {
            return $this->apiResponseService->errorResponse(
                "Failed to update book",
                null,
                500
            );
        }
    }

    public function destroy($id)
    {
        try {
            $book = $this->bookService->find($id);
            $this->bookService->delete($book);

            return $this->apiResponseService->successResponse(
                "Book deleted successfully"
            );
            
        } catch (ModelNotFoundException $e) {
            return $this->apiResponseService->notFoundResponse(
                "Book not found"
            );
            
        } catch (Exception $e) {
            return $this->apiResponseService->errorResponse(
                "Failed to delete book",
                null,
                500
            );
        }
    }
}


