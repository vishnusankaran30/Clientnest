{{--
    Hidden bot trap. Positioned off-screen (not display:none, which some bots detect).
    Real users never see or tab to it. See App\Http\Middleware\Honeypot.
--}}
<div aria-hidden="true" class="absolute -left-[9999px] -top-[9999px] h-0 w-0 overflow-hidden">
    <label for="{{ \App\Http\Middleware\Honeypot::FIELD }}">Leave this field empty</label>
    <input type="text" id="{{ \App\Http\Middleware\Honeypot::FIELD }}" name="{{ \App\Http\Middleware\Honeypot::FIELD }}"
           value="" tabindex="-1" autocomplete="off">
</div>
