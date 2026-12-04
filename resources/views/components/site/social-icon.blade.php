@props(['name'])

@switch($name)
    @case('instagram')
        <svg viewBox="0 0 24 24" {{ $attributes }} fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.4" cy="6.6" r="1" fill="currentColor" stroke="none"/></svg>
        @break
    @case('telegram')
        <svg viewBox="0 0 24 24" {{ $attributes }} fill="currentColor" aria-hidden="true"><path d="M21.6 4.2 18.4 19.6c-.2 1.1-.9 1.4-1.8.9l-5-3.7-2.4 2.3c-.3.3-.5.5-1 .5l.4-5.1 9.2-8.3c.4-.4-.1-.6-.6-.2L5.8 13.2l-4.9-1.5c-1.1-.3-1.1-1 .2-1.5L20.2 2.8c1.1-.4 2 .3 1.4 1.4z"/></svg>
        @break
    @case('bale')
        <svg viewBox="0 0 24 24" {{ $attributes }} fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" aria-hidden="true"><path d="M12 3.5c-4.7 0-8.5 3.4-8.5 7.6 0 2.3 1.1 4.3 2.9 5.7l-.6 3.7 3.6-2c.8.2 1.7.3 2.6.3 4.7 0 8.5-3.4 8.5-7.7S16.7 3.5 12 3.5z"/><path d="M8.5 11.2l2.4 2.3 4.6-4.6" stroke-linecap="round"/></svg>
        @break
@endswitch
