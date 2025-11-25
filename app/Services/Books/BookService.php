<?php

namespace App\Services\Books;

use App\Models\Book;
use App\Repositories\Books\BookRepository;
use Illuminate\Support\Facades\Log;
use Exception;

class BookService
{
    private BookRepository $bookRepository;

    public function __construct(BookRepository $bookRepository)
    {
        $this->bookRepository = $bookRepository;
    }

    public function create(array $data): Book
    {
        return $this->bookRepository->create($data);
    }

    public function update(Book $book, array $data): Book
    {
        return $this->bookRepository->update($book, $data);
    }

    public function delete(Book $book): void
    {
        $this->bookRepository->delete($book);
    }

    public function find(int $id): Book
    {
        return $this->bookRepository->find($id);
    }

    public function list(array $filters, int $perPage = 15)
    {
        return $this->bookRepository->paginate($filters, $perPage);
    }
}
