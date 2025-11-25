<?php

namespace App\Repositories\Books;

use App\Models\Book;

class BookRepository
{
    public function create(array $data): Book
    {
        return Book::create($data);
    }

    public function update(Book $book, array $data): Book
    {
        $book->update($data);
        return $book->fresh();
    }

    public function delete(Book $book): bool
    {
        return $book->delete();
    }

    public function find(int $id): Book
    {
        return Book::select(['id', 'title', 'author', 'genre', 'copies_available'])
            ->where('id', $id)
            ->firstOrFail();
    }


    public function paginate(array $filters, int $perPage = 15)
    {
        $query = Book::query()
            ->select(['id', 'title', 'author', 'genre', 'copies_available', 'copies_total']);//, 'published_at'

        if (!empty($filters['title'])) {
            $query->where('title', 'LIKE', "%{$filters['title']}%");
        }

        if (!empty($filters['author'])) {
            $query->where('author', 'LIKE', "%{$filters['author']}%");
        }

        if (!empty($filters['genre'])) {
            $query->where('genre', 'LIKE', "%{$filters['genre']}%");
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }
}
