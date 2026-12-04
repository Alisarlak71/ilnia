{{--
    Dark site footer: brand · quick menu · info pages (published ones only) · social accounts.
    Social accounts come from config('shop.social') (.env SOCIAL_*). In production an empty one is
    not shown, so the live site never links to an account that does not exist; outside production
    it shows with a "#" link, so the design can be seen before the real accounts are set (also on a demo
    site with SHOW_PLACEHOLDER_LINKS=true).
--}}
@php
    $pages = \App\Models\Page::published()->get(['slug', 'title'])
        ->sortBy(fn ($p) => array_search($p->slug, array_keys(\App\Models\Page::SLUGS)));

    $menu = [
        ['url' => route('home'), 'label' => __('site.nav_home')],
        ['url' => route('products.index'), 'label' => __('site.nav_products')],
        ['url' => route('blog.index'), 'label' => __('blog.nav')],
        ['url' => route('cart'), 'label' => __('site.footer_cart')],
        auth()->check()
            ? ['url' => route('account.orders'), 'label' => __('site.footer_orders')]
            : ['url' => route('login'), 'label' => __('site.footer_login')],
    ];

    $handles = config('shop.social', []);
    $bases = ['instagram' => 'https://instagram.com/', 'telegram' => 'https://t.me/', 'bale' => 'https://ble.ir/'];
    $social = [];
    foreach ($bases as $key => $base) {
        $handle = $handles[$key] ?? '';
        if (filled($handle)) {
            $social[] = ['key' => $key, 'url' => $base.rawurlencode($handle), 'handle' => $handle];
        } elseif (\App\Support\SupportLinks::showPlaceholders()) {
            $social[] = ['key' => $key, 'url' => '#', 'handle' => null]; // placeholder until set in .env
        }
    }

    $link = 'text-cream/75 transition-colors hover:text-gold focus-visible:text-gold';
@endphp

<footer class="bg-ink text-cream">
    <div class="h-px bg-linear-to-l from-transparent via-gold/50 to-transparent"></div>

    <div class="mx-auto max-w-6xl px-4 pb-8 pt-14">
        <div class="grid gap-10 text-center sm:grid-cols-2 sm:text-start lg:grid-cols-12 lg:gap-8">
            {{-- Brand --}}
            <div class="flex flex-col items-center gap-3 sm:col-span-2 sm:items-start lg:col-span-4">
                <x-logo :size="40" />
                <p class="font-latin ps-[0.55em] text-xs tracking-[0.55em] text-gold sm:ps-0" dir="ltr">{{ __('site.name_latin') }}</p>
                <p class="text-gold">{{ __('site.slogan_primary') }}</p>
                <p class="max-w-xs text-sm leading-7 text-cream/65">{{ __('site.footer_about') }}</p>
            </div>

            {{-- Quick menu --}}
            <nav class="lg:col-span-2 lg:col-start-6" aria-label="{{ __('site.footer_menu') }}">
                <h2 class="text-sm font-bold text-gold">{{ __('site.footer_menu') }}</h2>
                <ul class="mt-4 space-y-3 text-sm">
                    @foreach ($menu as $item)
                        <li><a href="{{ $item['url'] }}" class="{{ $link }}">{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>

            {{-- Info pages (only those published in the panel) --}}
            @if ($pages->isNotEmpty())
                <nav class="lg:col-span-2" aria-label="{{ __('site.footer_nav') }}">
                    <h2 class="text-sm font-bold text-gold">{{ __('site.footer_info') }}</h2>
                    <ul class="mt-4 space-y-3 text-sm">
                        @foreach ($pages as $page)
                            <li><a href="{{ $page->url() }}" class="{{ $link }}">{{ $page->title }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endif

            {{-- Social accounts --}}
            @if ($social)
                <div class="{{ $pages->isNotEmpty() ? 'lg:col-span-3' : 'lg:col-span-3 lg:col-start-10' }}">
                    <h2 class="text-sm font-bold text-gold">{{ __('site.footer_social') }}</h2>
                    <ul class="mt-4 space-y-3 text-sm">
                        @foreach ($social as $account)
                            <li>
                                <a href="{{ $account['url'] }}" @if ($account['handle']) target="_blank" rel="noopener" @endif
                                   aria-label="{{ __('site.social_open', ['name' => __('site.social_'.$account['key'])]) }}"
                                   class="group inline-flex items-center gap-3 {{ $link }}">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full border border-cream/15 text-cream/80 transition-colors group-hover:border-gold group-hover:text-gold" aria-hidden="true">
                                        <x-site.social-icon :name="$account['key']" class="size-[18px]" />
                                    </span>
                                    <span>
                                        <span class="block">{{ __('site.social_'.$account['key']) }}</span>
                                        @if ($account['handle'])
                                            <span class="block text-xs text-cream/45" dir="ltr">{{ '@'.$account['handle'] }}</span>
                                        @endif
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        @if (trim($__env->yieldPushContent('footer-credits')) !== '')
            {{-- Photograph credits required by their licence, one line (pages push them). --}}
            <p class="mt-10 text-center text-[0.7rem] text-cream/40 sm:text-start">@stack('footer-credits')</p>
        @endif

        <div class="mt-6 flex flex-col items-center justify-between gap-3 border-t border-cream/10 pt-6 text-xs text-cream/50 sm:flex-row">
            <p>{{ __('site.footer_rights') }}</p>
            <x-ornament tone="light" class="opacity-50" />
        </div>
    </div>
</footer>
