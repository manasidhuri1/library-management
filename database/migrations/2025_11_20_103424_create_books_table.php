<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('author');
            $table->string('genre')->nullable();
            $table->string('isbn')->unique();
            $table->date('published_at')->nullable();
            $table->unsignedInteger('copies_total');
            $table->unsignedInteger('copies_available');
            $table->timestamps();
            $table->softDeletes();


            // Indexes for search performance
            $table->index('title');
            $table->index('author');
            $table->index('genre');

            //Composite unique constraint
            $table->unique(['title', 'author', 'published_at'],'unique_book_edition');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
