@props(['subject', 'phone'])
@php($number = \App\Support\PhoneNumber::e164($phone))
{{-- No buttons for an unusable number, or on a record that cannot be changed. --}}
@if ($number)
    @can('update', $subject)
        <span class="mt-1 flex flex-wrap gap-1.5">
            <a href="tel:{{ $number }}" data-phone="{{ $number }}" @click="callPhone"
               class="rounded-md bg-primary px-2.5 py-1 text-xs font-semibold text-white hover:bg-primary-hover">Call</a>
            <button type="button" data-phone="{{ $number }}" @click="openWhatsapp"
                    class="rounded-md bg-success px-2.5 py-1 text-xs font-semibold text-black hover:opacity-90">WhatsApp</button>
            <button type="button" @click="openMeeting"
                    class="rounded-md bg-secondary px-2.5 py-1 text-xs font-semibold text-black hover:opacity-90">Meeting</button>
        </span>
    @endcan
@endif
