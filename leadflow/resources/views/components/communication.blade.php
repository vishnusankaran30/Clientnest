@props(['subject'])
@php
    $canContact = auth()->user()->can('update', $subject);
    $prefix = $subject instanceof \App\Models\Lead ? 'leads' : 'customers';
    $book = [];
    $templates = collect();

    if ($canContact) {
        $templates = auth()->user()->company->whatsappTemplates()->orderBy('name')->get();

        // Placeholders are filled here, once per number, so the browser only picks a text.
        foreach (\App\Support\SubjectContacts::phones($subject) as $number => $name) {
            $book[$number] = [
                'name' => $name,
                'messages' => $templates->map(fn ($template) => \App\Services\Communication\WhatsappMessage::render($template->body, $name, auth()->user()))->all(),
            ];
        }
    }

    $field = 'mt-1 block w-full rounded-lg border-0 bg-card px-3 py-2 text-sm shadow-sm ring-1 ring-inset ring-border focus:ring-2 focus:ring-primary';
    $dialog = 'm-auto max-h-[90vh] max-h-[90dvh] w-[calc(100%-2rem)] max-w-xl overflow-y-auto rounded-xl bg-card p-6 text-text shadow-xl backdrop:bg-black/50';
@endphp
<div x-data="communication" {{ $attributes }}
     @if ($canContact)
         data-book="{{ json_encode((object) $book) }}"
         data-whatsapp-url="{{ route($prefix.'.whatsapp.store', $subject) }}"
         data-open-call="{{ $errors->call->any() ? old('phone') : '' }}"
         data-open-meeting="{{ $errors->meeting->any() ? '1' : '0' }}"
     @endif>
    {{ $slot }}

    @if ($canContact)
        <dialog x-ref="callDialog" aria-label="Log this call" class="{{ $dialog }}">
            <div class="mb-4 flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-lg font-semibold">Log this call</h3>
                    <p x-ref="callLabel" class="text-sm text-muted"></p>
                </div>
                <button type="button" @click="closeDialog" class="text-sm text-muted hover:underline">Close</button>
            </div>
            <form method="POST" action="{{ route($prefix.'.calls.store', $subject) }}" class="space-y-4">
                @csrf
                <input type="hidden" name="phone" x-ref="callPhone" value="{{ old('phone') }}">
                @if ($errors->call->any())
                    <p role="alert" class="text-sm text-danger-strong">{{ $errors->call->first() }}</p>
                @endif
                <x-form.select name="outcome" label="Outcome" placeholder="Choose one" bag="call" required
                               :options="collect(\App\Enums\CallOutcome::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])" />
                <div class="grid grid-cols-2 gap-4">
                    <x-form.input name="minutes" label="Minutes" type="number" min="0" max="600" bag="call" />
                    <x-form.input name="seconds" label="Seconds" type="number" min="0" max="59" bag="call" />
                </div>
                <div>
                    <label for="call_notes" class="block text-sm font-medium">Notes</label>
                    <textarea id="call_notes" name="call_notes" rows="3" maxlength="5000" class="{{ $field }}">{{ old('call_notes') }}</textarea>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.input name="follow_up_at" label="Follow-up on (optional)" type="datetime-local" bag="call" />
                    <x-form.input name="follow_up_title" label="Follow-up task" maxlength="255" bag="call" />
                </div>
                <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">Save call</button>
            </form>
        </dialog>

        <dialog x-ref="whatsappDialog" aria-label="WhatsApp message" class="{{ $dialog }}">
            <div class="mb-4 flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-lg font-semibold">WhatsApp message</h3>
                    <p x-ref="whatsappLabel" class="text-sm text-muted"></p>
                </div>
                <button type="button" @click="closeDialog" class="text-sm text-muted hover:underline">Close</button>
            </div>
            <div class="space-y-4">
                <div>
                    <label for="whatsapp_template" class="block text-sm font-medium">Template</label>
                    <select id="whatsapp_template" x-ref="template" @change="pickTemplate" class="{{ $field }}">
                        <option value="">No template</option>
                        @foreach ($templates->values() as $index => $template)
                            <option value="{{ $index }}">{{ $template->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="whatsapp_message" class="block text-sm font-medium">Message</label>
                    <textarea id="whatsapp_message" x-ref="message" @input="updateLink" rows="5" maxlength="1000" class="{{ $field }}"></textarea>
                </div>
                {{-- A real link, so the browser does not treat it as a pop-up. --}}
                <a x-ref="whatsappLink" href="#" target="_blank" rel="noopener noreferrer" @click="sendWhatsapp"
                   class="inline-block rounded-lg bg-success px-4 py-2 text-sm font-semibold text-black hover:opacity-90">Open WhatsApp</a>
            </div>
        </dialog>

        <dialog x-ref="meetingDialog" aria-label="Schedule a meeting" class="{{ $dialog }}">
            <div class="mb-4 flex items-center justify-between gap-4">
                <h3 class="text-lg font-semibold">Schedule a video meeting</h3>
                <button type="button" @click="closeDialog" class="text-sm text-muted hover:underline">Close</button>
            </div>
            <form method="POST" action="{{ route($prefix.'.meetings.store', $subject) }}" class="space-y-4">
                @csrf
                <x-form.input name="meeting_title" label="Title" bag="meeting" :value="'Meeting with '.$subject->name" maxlength="255" required />
                <x-form.input name="scheduled_at" :label="'Date and time ('.config('app.timezone').')'" type="datetime-local" bag="meeting" required />
                <x-form.input name="duration_minutes" label="Duration (minutes)" type="number" min="5" max="480" bag="meeting" value="30" required />
                <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">Schedule</button>
            </form>
        </dialog>
    @endif
</div>
