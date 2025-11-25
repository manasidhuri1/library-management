<?php
// tests/Feature/Borrowing/ReturnBookTest.php

namespace Tests\Feature\Borrowing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Book;
use App\Models\BookBorrowingDetails;
use Laravel\Sanctum\Sanctum;

class ReturnBookTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function user_can_return_borrowed_book()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $book = Book::factory()->create(['copies_available' => 5]);

        // Borrow book first
        $borrowResponse = $this->postJson('/api/borrow', ['book_id' => $book->id]);
        $borrowingId = $borrowResponse->json('data.borrowing_id');

        // Return book
        $response = $this->postJson('/api/return', [
            'borrowing_id' => $borrowingId,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Book returned successfully',
            ])
            ->assertJsonStructure([
                'data' => ['borrowing_id', 'book_id', 'borrowed_at', 'returned_at', 'status']
            ]);

        $this->assertDatabaseHas('book_borrowing_details', [
            'id' => $borrowingId,
            'status' => 'returned',
        ]);

        // Check that returned_at is set
        $borrowing = BookBorrowingDetails::find($borrowingId);
        $this->assertNotNull($borrowing->returned_at);

        // Check that copies_available was incremented
        $book->refresh();
        $this->assertEquals(5, $book->copies_available);
    }

    /** @test */
    public function user_cannot_return_book_twice()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $book = Book::factory()->create();

        // Borrow and return book
        $borrowResponse = $this->postJson('/api/borrow', ['book_id' => $book->id]);
        $borrowingId = $borrowResponse->json('data.borrowing_id');

        $this->postJson('/api/return', ['borrowing_id' => $borrowingId])
            ->assertStatus(200);

        // Try to return again
        $response = $this->postJson('/api/return', ['borrowing_id' => $borrowingId]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'This book has already been returned',
            ]);
    }

    /** @test */
    public function user_cannot_return_book_borrowed_by_another_user()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $book = Book::factory()->create(['copies_available' => 2]);

        // User 1 borrows book
        Sanctum::actingAs($user1);
        $borrowResponse = $this->postJson('/api/borrow', ['book_id' => $book->id]);
        $borrowingId = $borrowResponse->json('data.borrowing_id');

        // User 2 tries to return User 1's book
        Sanctum::actingAs($user2);
        $response = $this->postJson('/api/return', ['borrowing_id' => $borrowingId]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'You can only return books that you borrowed',
            ]);
    }

    /** @test */
    public function return_fails_with_invalid_borrowing_id()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/return', [
            'borrowing_id' => 99999,
        ]);

        $response->assertStatus(422);
    }

    /** @test */
    public function return_fails_with_missing_borrowing_id()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/return', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['borrowing_id']);
    }

    /** @test */
    public function unauthenticated_user_cannot_return_book()
    {
        $response = $this->postJson('/api/return', [
            'borrowing_id' => 1,
        ]);

        $response->assertStatus(401);
    }

    /** @test */
    public function returning_book_allows_user_to_borrow_again()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $book = Book::factory()->create(['copies_available' => 2]);

        // Borrow book
        $borrowResponse = $this->postJson('/api/borrow', ['book_id' => $book->id]);
        $borrowingId = $borrowResponse->json('data.borrowing_id');

        // Try to borrow again - should fail
        $this->postJson('/api/borrow', ['book_id' => $book->id])
            ->assertStatus(422);

        // Return book
        $this->postJson('/api/return', ['borrowing_id' => $borrowingId])
            ->assertStatus(200);

        // Now can borrow again
        $this->postJson('/api/borrow', ['book_id' => $book->id])
            ->assertStatus(200);
    }

    /** @test */
    public function returning_book_frees_up_borrow_slot()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Borrow 5 books (max limit)
        $borrowings = [];
        for ($i = 0; $i < 5; $i++) {
            $book = Book::factory()->create();
            $response = $this->postJson('/api/borrow', ['book_id' => $book->id]);
            $borrowings[] = $response->json('data.borrowing_id');
        }

        // Try to borrow 6th - should fail
        $book6 = Book::factory()->create();
        $this->postJson('/api/borrow', ['book_id' => $book6->id])
            ->assertStatus(422);

        // Return one book
        $this->postJson('/api/return', ['borrowing_id' => $borrowings[0]])
            ->assertStatus(200);

        // Now can borrow 6th book
        $this->postJson('/api/borrow', ['book_id' => $book6->id])
            ->assertStatus(200);
    }

    /** @test */
    public function return_sets_returned_at_timestamp()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $book = Book::factory()->create();

        $borrowResponse = $this->postJson('/api/borrow', ['book_id' => $book->id]);
        $borrowingId = $borrowResponse->json('data.borrowing_id');

        $beforeReturn = now()->subSecond();

        $this->postJson('/api/return', ['borrowing_id' => $borrowingId]);

        $borrowing = BookBorrowingDetails::find($borrowingId);

        $this->assertNotNull($borrowing->returned_at);
        $this->assertTrue($borrowing->returned_at->greaterThanOrEqualTo($beforeReturn));
    }

    /** @test */
    public function copies_available_increments_correctly_on_return()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $book = Book::factory()->create([
            'copies_available' => 5,
            'copies_total' => 10,
        ]);

        $initialAvailable = $book->copies_available;

        // Borrow
        $borrowResponse = $this->postJson('/api/borrow', ['book_id' => $book->id]);
        $borrowingId = $borrowResponse->json('data.borrowing_id');

        $book->refresh();
        $this->assertEquals($initialAvailable - 1, $book->copies_available);

        // Return
        $this->postJson('/api/return', ['borrowing_id' => $borrowingId]);

        $book->refresh();
        $this->assertEquals($initialAvailable, $book->copies_available);
    }
}