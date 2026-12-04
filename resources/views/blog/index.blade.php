<x-layouts.app
    :title="$category?->name ?? __('blog.title')"
    :description="$category ? null : __('blog.description')"
    :canonical="$posts->onFirstPage() ? url()->current() : $posts->url($posts->currentPage())"
>
    <div class="mx-auto max-w-6xl px-4 py-10 sm:py-16">
        <header class="max-w-2xl">
            @if ($category)
                <a href="{{ route('blog.index') }}" class="text-sm font-bold text-ink underline underline-offset-4 hover:text-muted">
                    {{ __('blog.title') }}
                </a>
            @endif

            <h1 class="mt-2 text-3xl font-extrabold leading-tight sm:text-5xl">
                {{ $category?->name ?? __('blog.title') }}
            </h1>

            @unless ($category)
                <p class="mt-4 leading-8 text-muted">{{ __('blog.description') }}</p>
            @endunless
        </header>

        @if ($categories->isNotEmpty())
            <nav class="mt-8 border-y border-line py-4" aria-label="{{ __('blog.categories') }}">
                @php
                    $filter = 'block break-words rounded-btn border px-4 py-2 text-sm font-bold transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink';
                    $active = 'border-ink bg-ink text-cream';
                    $inactive = 'border-line bg-paper text-ink hover:border-gold-deep';
                @endphp
                <ul class="flex flex-wrap gap-2">
                    <li>
                        <a href="{{ route('blog.index') }}" class="{{ $filter }} {{ $category ? $inactive : $active }}"
                           @unless ($category) aria-current="page" @endunless>{{ __('blog.all') }}</a>
                    </li>
                    @foreach ($categories as $item)
                        <li class="min-w-0 max-w-full">
                            <a href="{{ route('blog.category', $item->slug) }}" class="{{ $filter }} {{ $category?->is($item) ? $active : $inactive }}"
                               @if ($category?->is($item)) aria-current="page" @endif>{{ $item->name }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif

        <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($posts as $post)
                <article class="group flex min-w-0 flex-col overflow-hidden rounded-card border border-line bg-paper shadow-xs transition duration-200 hover:border-gold-deep hover:shadow-md motion-safe:hover:-translate-y-0.5">
                    <a href="{{ route('blog.show', $post->slug) }}" class="flex flex-1 flex-col focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ink">
                        @if ($cover = $post->coverUrl())
                            <div class="aspect-[16/9] overflow-hidden bg-cream">
                                <img src="{{ $cover }}" alt="{{ $post->cover_alt ?? '' }}" loading="lazy"
                                     class="size-full object-cover transition-transform duration-200 motion-safe:group-hover:scale-[1.02]">
                            </div>
                        @endif
                        <div class="space-y-3 break-words p-5 sm:p-6">
                            <p class="text-sm text-muted">{{ $post->category->name }}</p>
                            <h2 class="text-xl font-extrabold leading-relaxed group-hover:underline group-hover:underline-offset-4">{{ $post->title }}</h2>
                            @if ($post->excerpt)
                                <p class="text-sm leading-7 text-muted">{{ $post->excerpt }}</p>
                            @endif
                            <time datetime="{{ $post->published_at->toAtomString() }}" class="block text-xs text-muted">
                                {{ \App\Support\Jalali::date($post->published_at) }}
                            </time>
                        </div>
                    </a>
                </article>
            @empty
                <p class="col-span-full rounded-card border border-line bg-paper p-6 text-muted sm:p-8">{{ __('blog.empty') }}</p>
            @endforelse
        </div>

        {{ $posts->links('partials.pagination') }}
    </div>
</x-layouts.app>
