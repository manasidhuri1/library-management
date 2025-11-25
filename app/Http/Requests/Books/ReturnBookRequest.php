<?php

namespace App\Http\Requests\Books;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class ReturnBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'borrowing_id' => 'required|integer|exists:book_borrowing_details,id',
        ];
    }

    public function messages(): array
    {
        return [
            'borrowing_id.required' => 'Borrowing ID is required',
            'borrowing_id.integer' => 'Borrowing ID must be a valid number',
            'borrowing_id.exists' => 'Borrowing record not found',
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