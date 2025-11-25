<?php
// tests/Feature/Books/BookSearchTest.php

namespace Tests\Feature\Books;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Book;
use Laravel\Sanctum\Sanctum;

class BookSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        Sanctum::actingAs($user);
    }

    /** @test */
    public function can_search_books_by_title()
    {
        Book::factory()->create(['title' => 'The Great Gatsby']);
        Book::factory()->create(['title' => 'To Kill a Mockingbird']);
        Book::factory()->create(['title' => 'Great Expectations']);

        $response = $this->getJson('/api/books?title=Great');

        $response->assertStatus(200);
        $data = $response->json('data.data');

        $this->assertCount(2, $data);
        $this->assertTrue(
            collect($data)->contains('title', 'The Great Gatsby')
        );
    }

    /** @test */
    public function can_search_books_by_author()
    {
        Book::factory()->create(['author' => 'F. Scott Fitzgerald']);
        Book::factory()->create(['author' => 'Harper Lee']);
        Book::factory()->create(['author' => 'Scott Adams']);

        $response = $this->getJson('/api/books?author=Scott');

        $response->assertStatus(200);
        $data = $response->json('data.data');

        $this->assertCount(2, $data);
    }

    /** @test */
    public function can_search_books_by_genre()
    {
        Book::factory()->create(['genre' => 'Fiction']);
        Book::factory()->create(['genre' => 'Science Fiction']);
        Book::factory()->create(['genre' => 'Mystery']);

        $response = $this->getJson('/api/books?genre=Fiction');

        $response->assertStatus(200);
        $data = $response->json('data.data');

        $this->assertCount(2, $data);
    }

    /** @test */
    public function can_combine_multiple_search_filters()
    {
        Book::factory()->create([
            'title' => 'The Great Gatsby',
            'author' => 'F. Scott Fitzgerald',
            'genre' => 'Fiction'
        ]);
        Book::factory()->create([
            'title' => 'Great Expectations',
            'author' => 'Charles Dickens',
            'genre' => 'Fiction'
        ]);
        Book::factory()->create([
            'title' => 'The Catcher in the Rye',
            'author' => 'J.D. Salinger',
            'genre' => 'Fiction'
        ]);

        $response = $this->getJson('/api/books?title=Great&genre=Fiction');

        $response->assertStatus(200);
        $data = $response->json('data.data');

        $this->assertCount(2, $data);
    }

    /** @test */
    public function pagination_returns_default_15_items()
    {
        Book::factory()->count(20)->create();

        $response = $this->getJson('/api/books');

        $response->assertStatus(200);

        $this->assertEquals(15, $response->json('data.per_page'));
        $this->assertCount(15, $response->json('data.data'));
    }

    /** @test */
    public function can_customize_items_per_page()
    {
        Book::factory()->count(20)->create();

        $response = $this->getJson('/api/books?per_page=5');

        $response->assertStatus(200);

        $this->assertEquals(5, $response->json('data.per_page'));
        $this->assertCount(5, $response->json('data.data'));
    }

    /** @test */
    public function pagination_includes_correct_metadata()
    {
        Book::factory()->count(25)->create();

        $response = $this->getJson('/api/books?per_page=10');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'current_page',
                    'data',
                    'first_page_url',
                    'from',
                    'last_page',
                    'last_page_url',
                    'next_page_url',
                    'path',
                    'per_page',
                    'prev_page_url',
                    'to',
                    'total'
                ]
            ]);

        $this->assertEquals(25, $response->json('data.total'));
        $this->assertEquals(3, $response->json('data.last_page'));
    }

    /** @test */
    public function can_navigate_to_different_pages()
    {
        Book::factory()->count(25)->create();

        $response = $this->getJson('/api/books?per_page=10&page=2');

        $response->assertStatus(200);

        $this->assertEquals(2, $response->json('data.current_page'));
        $this->assertCount(10, $response->json('data.data'));
    }

    /** @test */
    public function search_with_no_results_returns_empty_array()
    {
        Book::factory()->create(['title' => 'The Great Gatsby']);

        $response = $this->getJson('/api/books?title=NonexistentBook');

        $response->assertStatus(200);
        $this->assertCount(0, $response->json('data.data'));
    }

    /** @test */
    public function book_list_includes_copies_available()
    {
        Book::factory()->create([
            'title' => 'Test Book',
            'copies_total' => 10,
            'copies_available' => 7,
        ]);

        $response = $this->getJson('/api/books');

        $response->assertStatus(200);

        $book = $response->json('data.data')[0];
        $this->assertArrayHasKey('copies_available', $book);
        $this->assertEquals(7, $book['copies_available']);
        $this->assertEquals(10, $book['copies_total']);
    }
}