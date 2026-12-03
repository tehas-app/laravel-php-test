<?php

namespace App\Http\Requests;

use App\Models\Todo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

/**
 * What both the page's form and the API accept, so the two cannot drift.
 */
class StoreTodo extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string'],
        ];
    }

    /**
     * Required lets a title like "\0" through, which cleans down to nothing, so
     * this refuses it the way the rule would. The model stays the one place a
     * title is decided.
     */
    public function insert(): Todo
    {
        return Todo::add((string) $this->validated('title'))
            ?? throw ValidationException::withMessages([
                'title' => __('The title field is required.'),
            ]);
    }
}
