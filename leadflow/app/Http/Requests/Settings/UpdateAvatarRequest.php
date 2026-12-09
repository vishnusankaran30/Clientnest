<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class UpdateAvatarRequest extends FormRequest
{
    protected $errorBag = 'updateAvatar';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * File type is checked from the file's contents, not its name. SVG is not
     * allowed (it can carry scripts). The size in pixels is capped because a
     * tiny file can expand into gigabytes of memory when decoded.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'avatar' => [
                'required',
                File::image()
                    ->types(['jpg', 'jpeg', 'png', 'webp'])
                    ->max('2mb')
                    ->dimensions(Rule::dimensions()->maxWidth(4000)->maxHeight(4000)),
            ],
        ];
    }
}
