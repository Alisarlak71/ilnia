@php($cover = $post->coverUrl())

<x-layouts.app :title="$post->title" :description="$post->excerpt" :image="$cover ? url($cover) : null"
               :image-alt="$post->cover_alt" type="article">
    <article class="mx-auto max-w-3xl px-4 py-10 sm:py-16">
        <nav class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm font-bold" aria-label="{{ __('blog.categories') }}">
            <a href="{{ route('blog.index') }}" class="underline underline-offset-4 hover:text-muted">{{ __('blog.back') }}</a>
            <a href="{{ route('blog.category', $post->category->slug) }}" class="break-words underline underline-offset-4 hover:text-muted">{{ $post->category->name }}</a>
        </nav>

        <header class="mt-6 border-b border-line pb-6">
            <h1 class="break-words text-3xl font-extrabold leading-tight sm:text-5xl">{{ $post->title }}</h1>
            @if ($post->excerpt)
                <p class="mt-4 break-words leading-8 text-muted">{{ $post->excerpt }}</p>
            @endif
            <time class="mt-4 block text-sm text-muted" datetime="{{ $post->published_at->toAtomString() }}">
                {{ \App\Support\Jalali::date($post->published_at) }}
            </time>
        </header>

        @if ($cover)
            <img src="{{ $cover }}" alt="{{ $post->cover_alt ?? '' }}" class="mt-6 max-h-[32rem] w-full rounded-card object-cover">
        @endif

        <div class="page-content mt-6 break-words rounded-card border border-line bg-paper p-5 sm:p-10">
            {{ $post->bodyHtml() }}
        </div>
    </article>
</x-layouts.app>
