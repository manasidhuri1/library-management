<?php
// tests/Feature/Borrowing/BorrowBookTest.php

namespace Tests\Feature\Borrowing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Book;
use App\Models\BookBorrowingDetails;
use Laravel\Sanctum\Sanctum;

class BorrowBookTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function user_can_borrow_available_book()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $book = Book::factory()->create([
            'copies_available' => 5,
            'copies_total' => 5,
        ]);

        $response = $this->postJson('/api/borrow', [
            'book_id' => $book->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Book borrowed successfully',
            ])
            ->assertJsonStructure([
                'data' => ['borrowing_id', 'book_id', 'borrowed_at', 'due_at', 'status']
            ]);

        $this->assertDatabaseHas('book_borrowing_details', [
            'user_id' => $user->id,
            'book_id' => $book->id,
            'status' => 'borrowed',
        ]);

        // Check that copies_available was decremented
        $book->refresh();
        $this->assertEquals(4, $book->copies_available);
    }

    /** @test */
    public function borrowing_fails_when_no_copies_available()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $book = Book::factory()->create([
            'copies_available' => 0,
            'copies_total' => 5,
        ]);

        $response = $this->postJson('/api/borrow', [
            'book_id' => $book->id,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'No copies available for this book',
            ]);

        $this->assertDatabaseMissing('book_borrowing_details', [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);
    }

    /** @test */
    public function user_cannot_borrow_same_book_twice_concurrently()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $book = Book::factory()->create(['copies_available' => 5]);

        // First borrow - should succeed
        $this->postJson('/api/borrow', ['book_id' => $book->id])
            ->assertStatus(200);

        // Second borrow of same book - should fail
        $response = $this->postJson('/api/borrow', ['book_id' => $book->id]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'You have already borrowed this book',
            ]);
    }

    /** @test */
    public function user_cannot_exceed_max_borrow_limit()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Create and borrow 5 books (max limit)
        for ($i = 0; $i < 5; $i++) {
            $book = Book::factory()->create();
            $this->postJson('/api/borrow', ['book_id' => $book->id])
                ->assertStatus(200);
        }

        // Try to borrow 6th book - should fail
        $book6 = Book::factory()->create();
        $response = $this->postJson('/api/borrow', ['book_id' => $book6->id]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Maximum borrow limit reached (5 books)',
            ]);
    }

    /** @test */
    public function borrowing_sets_correct_due_date()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $book = Book::factory()->create(['copies_available' => 5]);

        $response = $this->postJson('/api/borrow', ['book_id' => $book->id]);

        $response->assertStatus(200);

        $borrowing = BookBorrowingDetails::where('user_id', $user->id)->first();
        $expectedDueDate = now()->addDays(14)->format('Y-m-d');
        $actualDueDate = $borrowing->due_at->format('Y-m-d');

        $this->assertEquals($expectedDueDate, $actualDueDate);
    }

    /** @test */
    public function borrowing_fails_with_invalid_book_id()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/borrow', [
            'book_id' => 99999,
        ]);

        $response->assertStatus(422);
    }

    /** @test */
    public function borrowing_fails_with_missing_book_id()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/borrow', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['book_id']);
    }

    /** @test */
    public function unauthenticated_user_cannot_borrow()
    {
        $book = Book::factory()->create();

        $response = $this->postJson('/api/borrow', [
            'book_id' => $book->id,
        ]);

        $response->assertStatus(401);
    }

    /** @test */
    public function borrowing_creates_correct_status()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $book = Book::factory()->create();

        $this->postJson('/api/borrow', ['book_id' => $book->id]);

        $borrowing = BookBorrowingDetails::where('user_id', $user->id)->first();

        $this->assertEquals('borrowed', $borrowing->status);
        $this->assertNull($borrowing->returned_at);
    }

    /** @test */
    public function multiple_users_can_borrow_same_book_if_copies_available()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $book = Book::factory()->create([
            'copies_available' => 5,
            'copies_total' => 5,
        ]);

        // User 1 borrows
        Sanctum::actingAs($user1);
        $this->postJson('/api/borrow', ['book_id' => $book->id])
            ->assertStatus(200);

        // User 2 borrows same book
        Sanctum::actingAs($user2);
        $this->postJson('/api/borrow', ['book_id' => $book->id])
            ->assertStatus(200);

        $book->refresh();
        $this->assertEquals(3, $book->copies_available);
    }

    /** @test */
    public function borrowing_is_atomic_under_concurrent_requests()
    {
        $book = Book::factory()->create([
            'copies_available' => 1,
            'copies_total' => 1,
        ]);

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // Simulate concurrent borrows (one should fail)
        Sanctum::actingAs($user1);
        $response1 = $this->postJson('/api/borrow', ['book_id' => $book->id]);

        Sanctum::actingAs($user2);
        $response2 = $this->postJson('/api/borrow', ['book_id' => $book->id]);

        // One should succeed, one should fail
        $successCount = collect([$response1->status(), $response2->status()])
            ->filter(fn($status) => $status === 200)
            ->count();

        $this->assertEquals(1, $successCount);

        $book->refresh();
        $this->assertEquals(0, $book->copies_available);
    }
}