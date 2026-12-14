{{-- Reviews and blog teaser shown above the prediction desk. --}}
<section class="shell mt-4 grid gap-3 lg:grid-cols-2" aria-label="{{ __('Reviews and blog') }}">
    <div id="reviews" class="rounded-xl border border-white/10 bg-white/[0.03] p-4">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-display text-base font-bold text-[#f7f5ee]">{{ __('Member reviews') }}</h2>
            @if ($reviews->isNotEmpty())
                <span class="text-[10px] text-[#9ebbaa]">{{ __(':count reviews', ['count' => $reviews->count()]) }}</span>
            @endif
        </div>

        <div class="mt-3 space-y-2.5">
            @forelse ($reviews as $review)
                <article class="rounded-lg bg-black/20 px-3 py-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[11px] font-semibold text-[#f7f5ee]">{{ $review->user?->name ?? __('Member') }}</p>
                        <p class="text-[11px] text-[#e4c98f]" aria-label="{{ __(':rating of 5 stars', ['rating' => $review->rating]) }}">{{ str_repeat('★', $review->rating) }}<span class="text-white/20">{{ str_repeat('★', 5 - $review->rating) }}</span></p>
                    </div>
                    @if ($review->body)
                        <p class="mt-1 text-[11px] leading-relaxed text-slate-400">{{ $review->body }}</p>
                    @endif
                </article>
            @empty
                <p class="text-[11px] text-slate-500">{{ __('No reviews yet. Be the first to share your experience.') }}</p>
            @endforelse
        </div>

        @auth
            <form method="POST" action="{{ route('reviews.store') }}" class="mt-3 grid gap-2 sm:grid-cols-[120px_1fr_auto]">
                @csrf
                <label class="sr-only" for="review-rating">{{ __('Rating') }}</label>
                <select id="review-rating" name="rating" required class="rounded-lg border border-white/10 bg-black/30 px-2 py-2 text-[11px] text-[#f7f5ee]">
                    @for ($stars = 5; $stars >= 1; $stars--)
                        <option value="{{ $stars }}" @selected((int) old('rating', $userReview?->rating ?? 5) === $stars)>{{ __(':count stars', ['count' => $stars]) }}</option>
                    @endfor
                </select>
                <label class="sr-only" for="review-body">{{ __('Your review') }}</label>
                <input id="review-body" name="body" maxlength="500" value="{{ old('body', $userReview?->body) }}" placeholder="{{ __('Share a short comment (optional)') }}" class="rounded-lg border border-white/10 bg-black/30 px-3 py-2 text-[11px] text-[#f7f5ee] placeholder:text-slate-600">
                <button type="submit" class="rounded-lg brand-band px-4 py-2 text-[11px] font-semibold text-white">{{ $userReview ? __('Update review') : __('Post review') }}</button>
            </form>
        @else
            <p class="mt-3 text-[11px] text-slate-500"><a href="{{ route('login') }}" class="font-semibold text-[#e4c98f] hover:underline">{{ __('Log in') }}</a> {{ __('to leave a review.') }}</p>
        @endauth
    </div>

    <div class="rounded-xl border border-white/10 bg-white/[0.03] p-4">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-display text-base font-bold text-[#f7f5ee]">{{ __('Blog') }}</h2>
            <a href="{{ route('blog.index') }}" class="text-[10px] font-semibold text-[#e4c98f] hover:underline">{{ __('All posts') }}</a>
        </div>

        <div class="mt-3 space-y-2.5">
            @forelse ($blogPosts as $post)
                <a href="{{ route('blog.show', $post) }}" class="block rounded-lg bg-black/20 px-3 py-2.5 hover:bg-black/30">
                    <p class="text-[12px] font-semibold text-[#f7f5ee]">{{ $post->title }}</p>
                    <p class="mt-0.5 line-clamp-2 text-[11px] leading-relaxed text-slate-400">{{ $post->summary() }}</p>
                    <p class="mt-1 text-[10px] text-slate-500">{{ $post->author?->name ?? __('Kuponcu') }} · {{ $post->published_at?->translatedFormat('j F Y') }}</p>
                </a>
            @empty
                <p class="text-[11px] text-slate-500">{{ __('No blog posts yet.') }}</p>
            @endforelse
        </div>
    </div>
</section>
