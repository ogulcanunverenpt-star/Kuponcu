{{-- Shared Markdown post fields for the member and admin editors. --}}
<div class="grid gap-3">
    <div>
        <label class="label" for="title">{{ __('Title') }}</label>
        <input id="title" name="title" value="{{ old('title', $post->title) }}" required maxlength="150" class="input">
        @error('title')<p class="mt-1 text-xs text-rose-400">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="excerpt">{{ __('Summary (optional)') }}</label>
        <input id="excerpt" name="excerpt" value="{{ old('excerpt', $post->excerpt) }}" maxlength="300" class="input">
        @error('excerpt')<p class="mt-1 text-xs text-rose-400">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="body">{{ __('Content (Markdown)') }}</label>
        <textarea id="body" name="body" rows="14" required maxlength="20000" class="input font-mono text-xs">{{ old('body', $post->body) }}</textarea>
        <p class="mt-1 text-[10px] text-slate-500">{{ __('Headings (#), bold (**text**), lists (- item) and links are supported. Raw HTML is escaped.') }}</p>
        @error('body')<p class="mt-1 text-xs text-rose-400">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="status">{{ __('Status') }}</label>
        <select id="status" name="status" class="select">
            <option value="draft" @selected(old('status', $post->status ?? 'draft') === 'draft')>{{ __('Draft') }}</option>
            <option value="published" @selected(old('status', $post->status ?? 'draft') === 'published')>{{ __('Published') }}</option>
        </select>
        @error('status')<p class="mt-1 text-xs text-rose-400">{{ $message }}</p>@enderror
    </div>
</div>
