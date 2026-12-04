<x-layouts.app :title="$page->title" :description="$page->meta_description" :noindex="! $page->is_published">
    <div class="mx-auto max-w-6xl px-4 pb-14 pt-8 sm:pb-20 sm:pt-14">
        @unless ($page->is_published)
            <p role="status" class="mb-6 rounded-btn border border-honey/40 bg-honey/10 px-4 py-3 text-sm">
                {{ __('site.page_draft') }}
            </p>
        @endunless

        <div class="grid overflow-hidden rounded-card border border-line bg-paper shadow-[0_14px_36px_-26px_var(--color-ink)] md:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)]">
            <header class="hero-rise flex flex-col items-start justify-center p-6 sm:p-10 lg:p-12">
                <h1 class="text-4xl font-extrabold leading-tight sm:text-5xl">{{ $page->title }}</h1>
                <p class="mt-4 max-w-md leading-8 text-muted">{{ __('contact.intro') }}</p>
                <a href="#contact-channels" class="mt-6 inline-flex min-h-11 items-center gap-2 rounded-btn bg-ink px-4 py-2 text-sm font-bold text-cream transition-colors duration-200 hover:bg-ink-soft hover:text-gold focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ink active:bg-ink-soft">
                    {{ __('contact.jump') }}
                    <span aria-hidden="true">↓</span>
                </a>
            </header>

            <section aria-labelledby="contact-phone" class="relative isolate flex min-h-44 flex-col items-start justify-end overflow-hidden bg-ink p-6 text-cream sm:p-10 lg:p-12">
                <img src="{{ asset('brand/logo-mark-gold.svg') }}" width="240" height="240" alt=""
                     class="pointer-events-none absolute -end-10 -top-14 -z-10 size-52 opacity-[.14] sm:size-60">
                <x-heroicon-o-phone class="mb-4 size-6 text-gold" aria-hidden="true" />
                <h2 id="contact-phone" class="text-lg font-bold">{{ __('contact.phone') }}</h2>
                @if ($phone)
                    @php($displayPhone = \App\Support\Digits::toPersian($phone))
                    <a href="tel:+98{{ substr($phone, 1) }}"
                       aria-label="{{ __('contact.call_number', ['number' => $displayPhone]) }}"
                       class="mt-2 inline-flex min-h-11 items-center rounded-btn text-2xl font-extrabold tracking-wide text-gold transition-colors duration-200 hover:text-cream focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-gold" dir="ltr">
                        {{ $displayPhone }}
                    </a>
                @else
                    <p class="mt-2 text-sm leading-7 text-cream/75">{{ __('contact.phone_pending') }}</p>
                @endif
            </section>
        </div>

        <div id="contact-channels" class="mt-8 grid scroll-mt-24 items-start gap-5 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)]">
            <div class="overflow-hidden rounded-card border border-line bg-paper shadow-xs">
                <section aria-labelledby="contact-support" class="p-5 sm:p-7">
                    <h2 id="contact-support" class="mb-4 text-xl font-extrabold">{{ __('contact.support') }}</h2>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="grid size-11 shrink-0 place-items-center rounded-full bg-cream text-ink">
                                <x-heroicon-o-chat-bubble-left-right class="size-5" aria-hidden="true" />
                            </span>
                            <div>
                                <p class="font-bold">{{ __('contact.whatsapp') }}</p>
                                @unless ($whatsappUrl)
                                    <p class="mt-0.5 text-sm text-muted">{{ __('contact.support_pending') }}</p>
                                @endunless
                            </div>
                        </div>
                        @if ($whatsappUrl)
                            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener"
                               aria-label="{{ __('site.support_via', ['name' => __('site.support_whatsapp')]) }}"
                               class="inline-flex min-h-11 items-center gap-2 rounded-btn border border-line px-4 py-2 text-sm font-bold transition duration-200 hover:border-gold-deep hover:bg-cream focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink active:bg-line">
                                {{ __('contact.whatsapp_cta') }}
                                <span aria-hidden="true">↗</span>
                            </a>
                        @endif
                    </div>
                </section>

                <section aria-labelledby="contact-social" class="border-t border-line p-5 sm:p-7">
                    <h2 id="contact-social" class="mb-4 text-xl font-extrabold">{{ __('contact.social') }}</h2>
                    <ul class="grid gap-2 sm:grid-cols-3">
                        @foreach ($social as $network => $account)
                            <li class="min-w-0">
                                @php($tag = $account['url'] ? 'a' : 'span')
                                <{{ $tag }} @if ($account['url']) href="{{ $account['url'] }}" target="_blank" rel="noopener"
                                    aria-label="{{ __('site.social_open', ['name' => $account['label']]) }}" @endif
                                    @class([
                                        'group flex min-h-16 items-center gap-2 rounded-btn border border-line px-3 py-2',
                                        'transition duration-200 hover:border-gold-deep hover:bg-cream focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink active:bg-line motion-safe:hover:-translate-y-0.5' => $account['url'],
                                    ])>
                                    <x-site.social-icon :name="$network" class="size-5 shrink-0 text-ink" />
                                    <span class="min-w-0">
                                        <span class="block text-sm font-bold">{{ $account['label'] }}</span>
                                        @if ($account['value'])
                                            <bdi dir="ltr" class="block break-all text-xs text-muted">{{ $account['value'] }}</bdi>
                                        @else
                                            <span class="block text-xs text-muted">{{ __('contact.social_pending') }}</span>
                                        @endif
                                    </span>
                                </{{ $tag }}>
                            </li>
                        @endforeach
                    </ul>
                </section>
            </div>

            @if (filled($page->body))
                <aside aria-label="{{ __('contact.about_orders') }}" class="contact-notes page-content break-words rounded-card border border-line bg-paper p-5 shadow-xs sm:p-7">
                    {{ $page->bodyHtml() }}
                </aside>
            @endif
        </div>
    </div>
</x-layouts.app>
