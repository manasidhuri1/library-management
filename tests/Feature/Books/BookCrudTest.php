<?php

namespace Tests\Feature\Books;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Book;
use Laravel\Sanctum\Sanctum;

class BookCrudTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function librarian_can_create_book()
    {
        $librarian = User::factory()->create(['role' => 'librarian']);
        Sanctum::actingAs($librarian);

        $response = $this->postJson('/api/books', [
            'title' => 'The Great Gatsby',
            'author' => 'F. Scott Fitzgerald',
            'genre' => 'Fiction',
            'isbn' => '9780743273565',
            'published_at' => '1925-04-10',
            'copies_total' => 5,
            'copies_available' => 5,
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'code' => 201,
            ])
            ->assertJsonStructure([
                'data' => ['id', 'title', 'author', 'isbn']
            ]);

        $this->assertDatabaseHas('books', [
            'title' => 'The Great Gatsby',
            'isbn' => '9780743273565',
        ]);
    }

    /** @test */
    public function regular_user_cannot_create_book()
    {
        $user = User::factory()->create(['role' => 'user']);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/books', [
            'title' => 'Test Book',
            'author' => 'Test Author',
            'isbn' => '1234567890',
            'copies_total' => 5,
            'copies_available' => 5,
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'code' => 403,
            ]);
    }

    /** @test */
    public function unauthenticated_user_cannot_create_book()
    {
        $response = $this->postJson('/api/books', [
            'title' => 'Test Book',
            'author' => 'Test Author',
            'isbn' => '1234567890',
            'copies_total' => 5,
            'copies_available' => 5,
        ]);

        $response->assertStatus(401);
    }

    /** @test */
    public function book_creation_fails_with_missing_required_fields()
    {
        $librarian = User::factory()->create(['role' => 'librarian']);
        Sanctum::actingAs($librarian);

        $response = $this->postJson('/api/books', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'author', 'isbn', 'copies_total', 'copies_available']);
    }

    /** @test */
    public function book_creation_fails_with_duplicate_isbn()
    {
        Book::factory()->create(['isbn' => '9780743273565']);

        $librarian = User::factory()->create(['role' => 'librarian']);
        Sanctum::actingAs($librarian);

        $response = $this->postJson('/api/books', [
            'title' => 'Different Book',
            'author' => 'Different Author',
            'isbn' => '9780743273565', // Duplicate
            'copies_total' => 5,
            'copies_available' => 5,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['isbn']);
    }

    /** @test */
    public function book_creation_fails_when_copies_available_exceeds_total()
    {
        $librarian = User::factory()->create(['role' => 'librarian']);
        Sanctum::actingAs($librarian);

        $response = $this->postJson('/api/books', [
            'title' => 'Test Book',
            'author' => 'Test Author',
            'isbn' => '1234567890',
            'copies_total' => 5,
            'copies_available' => 10, // Exceeds total
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['copies_available']);
    }

    /** @test */
    public function authenticated_user_can_view_book_list()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        Book::factory()->count(3)->create();

        $response = $this->getJson('/api/books');

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'data' => [
                    'data' => [
                        '*' => ['id', 'title', 'author', 'copies_available']
                    ]
                ]
            ]);
    }

    /** @test */
    public function authenticated_user_can_view_single_book()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $book = Book::factory()->create();

        $response = $this->getJson("/api/books/{$book->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $book->id,
                    'title' => $book->title,
                ]
            ]);
    }

    /** @test */
    public function viewing_nonexistent_book_returns_404()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/books/99999');

        $response->assertStatus(404);
    }

    /** @test */
    public function librarian_can_update_book()
    {
        $librarian = User::factory()->create(['role' => 'librarian']);
        Sanctum::actingAs($librarian);

        $book = Book::factory()->create(['title' => 'Old Title']);

        $response = $this->putJson("/api/books/{$book->id}", [
            'title' => 'New Title',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => ['title' => 'New Title']
            ]);

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => 'New Title',
        ]);
    }

    /** @test */
    public function regular_user_cannot_update_book()
    {
        $user = User::factory()->create(['role' => 'user']);
        Sanctum::actingAs($user);

        $book = Book::factory()->create();

        $response = $this->putJson("/api/books/{$book->id}", [
            'title' => 'New Title',
        ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function librarian_can_delete_book()
    {
        $librarian = User::factory()->create(['role' => 'librarian']);
        Sanctum::actingAs($librarian);

        $book = Book::factory()->create();

        $response = $this->deleteJson("/api/books/{$book->id}");

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertSoftDeleted('books', ['id' => $book->id]);
    }

    /** @test */
    public function regular_user_cannot_delete_book()
    {
        $user = User::factory()->create(['role' => 'user']);
        Sanctum::actingAs($user);

        $book = Book::factory()->create();

        $response = $this->deleteJson("/api/books/{$book->id}");

        $response->assertStatus(403);

        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }
}