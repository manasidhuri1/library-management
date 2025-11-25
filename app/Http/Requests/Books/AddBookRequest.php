<?php

namespace App\Http\Requests\Books;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

use Illuminate\Foundation\Http\FormRequest;

class AddBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; 
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'author' => 'required|string|max:255',
            'genre' => 'nullable|string|max:255',
            'isbn' => 'required|string|min:10|max:17|unique:books,isbn',
            'published_at' => 'nullable|date|before_or_equal:today',
            'copies_total' => 'required|integer|min:1',
            'copies_available' => 'required|integer|min:0|lte:copies_total',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Book title is required',
            'author.required' => 'Author name is required',
            'isbn.required' => 'ISBN is required',
            'isbn.unique' => 'A book with this ISBN already exists',
            'isbn.min' => 'ISBN must be at least 10 characters',
            'published_at.before_or_equal' => 'Publication date cannot be in the future',
            'copies_available.lte' => 'Available copies cannot exceed total copies',
            'copies_total.min' => 'Must have at least 1 copy',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'code' => 422,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422)
        );
    }
}
