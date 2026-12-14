<?php

namespace App\Http\Requests;

use App\Models\BlogPost;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class BlogPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'excerpt' => ['nullable', 'string', 'max:300'],
            'body' => ['required', 'string', 'max:20000'],
            'status' => ['required', 'in:draft,published'],
        ];
    }

    /**
     * Attributes ready to persist. A post gets its publish timestamp the first time it is published.
     *
     * @return array<string, mixed>
     */
    public function postAttributes(?BlogPost $existing = null): array
    {
        $data = $this->validated();
        $isPublished = $data['status'] === 'published';

        return [
            'title' => $data['title'],
            'slug' => BlogPost::uniqueSlug($data['title'], $existing?->id),
            'excerpt' => $data['excerpt'] ?? null,
            'body' => $data['body'],
            'status' => $data['status'],
            'published_at' => $isPublished
                ? ($existing?->published_at ?? Carbon::now())
                : null,
        ];
    }
}
