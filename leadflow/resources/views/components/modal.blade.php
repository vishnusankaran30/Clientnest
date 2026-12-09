@props(['title', 'button', 'open' => false])
{{--
    A button that opens a native <dialog>: the browser traps focus and closes it on Escape.
    open=true reopens it after a validation error.
--}}
<div x-data="modal" data-open="{{ $open ? '1' : '0' }}">
    <button type="button" @click="show" class="rounded-lg bg-success px-4 py-2 text-sm font-semibold text-black hover:opacity-90">{{ $button }}</button>

    <dialog x-ref="dialog" aria-label="{{ $title }}"
            class="m-auto max-h-[90vh] max-h-[90dvh] w-[calc(100%-2rem)] max-w-xl overflow-y-auto rounded-xl bg-card p-6 text-text shadow-xl backdrop:bg-black/50">
        <div class="mb-4 flex items-center justify-between gap-4">
            <h3 class="text-lg font-semibold">{{ $title }}</h3>
            <button type="button" @click="close" class="text-sm text-muted hover:underline">Close</button>
        </div>
        {{ $slot }}
    </dialog>
</div>
