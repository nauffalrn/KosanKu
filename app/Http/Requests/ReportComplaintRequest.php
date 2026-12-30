<?php

namespace App\Http\Requests;

use App\Support\PrivateFile;
use Illuminate\Foundation\Http\FormRequest;

class ReportComplaintRequest extends FormRequest
{
    public const MAX_PHOTOS = 3;

    protected $redirectRoute = 'complaints.create';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'room' => ['required', 'string', 'max:20'],
            'phone' => ['required', 'string', 'max:25'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'photos' => ['array', 'max:'.self::MAX_PHOTOS],
            'photos.*' => ['image', 'mimes:jpg,png,webp', 'max:'.PrivateFile::MAX_KB],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'room' => 'room number',
            'phone' => 'phone number',
            'title' => 'problem',
            'description' => 'details',
            'photos.*' => 'photo',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'photos.max' => 'Send at most '.self::MAX_PHOTOS.' photos.',
            'photos.*.uploaded' => 'A photo is too large. Try a smaller one.',
        ];
    }
}
