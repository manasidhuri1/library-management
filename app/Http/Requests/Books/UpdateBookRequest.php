<?php

namespace App\Http\Requests\Books;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $bookId = $this->route('id');

        return [
            'title' => 'sometimes|string|max:255',
            'author' => 'sometimes|string|max:255',
            'genre' => 'nullable|string|max:255',
            'isbn' => "sometimes|string|min:10|max:17|unique:books,isbn,{$bookId}",
            'published_at' => 'nullable|date|before_or_equal:today',
            'copies_total' => 'sometimes|integer|min:1',
            'copies_available' => 'sometimes|integer|min:0|lte:copies_total',
        ];
    }


    public function messages(): array
    {
        return [
            'isbn.unique' => 'This ISBN is already in use by another book',
            'isbn.min' => 'ISBN must be at least 10 characters',
            'published_at.before_or_equal' => 'Publication date cannot be in the future',
            'copies_available.lte' => 'Available copies cannot exceed total copies',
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
