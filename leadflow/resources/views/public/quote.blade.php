<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sunrise Interiors - Get a Free Quote</title>
    <x-head-assets />
</head>
<body class="min-h-screen bg-page font-sans text-text antialiased">
    <header class="border-b border-border bg-card">
        <div class="mx-auto max-w-5xl px-4 py-3">
            <x-app-logo class="h-16 w-auto" />
        </div>
    </header>

    <main class="mx-auto grid max-w-5xl gap-10 px-4 py-12 lg:grid-cols-2 lg:items-center">
        <div>
            <p class="text-sm font-semibold uppercase tracking-widest text-primary">Sunrise Interiors</p>
            <h1 class="mt-3 text-4xl font-bold">Get a free quote</h1>
            <p class="mt-4 text-muted">Tell us about your space. A designer will call you to plan modular kitchens, wardrobes and full home interiors.</p>
            <p class="mt-6 text-xs text-muted">This is a demo page for the {{ config('app.name') }} CRM. Sunrise Interiors is not a real business.</p>
        </div>

        <div class="rounded-2xl bg-card p-8 shadow-sm ring-1 ring-secondary">
            <x-flash />

            <form method="POST" action="{{ route('quote.store', $company->public_key) }}" class="space-y-4" novalidate>
                @csrf
                <x-honeypot />

                <x-form.input name="name" label="Your name" maxlength="255" autocomplete="name" required />
                <x-form.input name="email" label="Email" type="email" autocomplete="email" />
                <x-form.input name="phone" label="Phone" type="tel" autocomplete="tel" hint="Give us an email or a phone number." />
                <div>
                    <label for="message" class="block text-sm font-medium text-text">What do you need?</label>
                    <textarea id="message" name="message" rows="4" maxlength="2000"
                              class="mt-1 block w-full rounded-lg border-0 px-3 py-2 text-sm shadow-sm ring-1 ring-inset ring-border focus:ring-2 focus:ring-primary">{{ old('message') }}</textarea>
                    @error('message')<p class="mt-1 text-sm text-danger-strong">{{ $message }}</p>@enderror
                </div>

                <button type="submit" class="w-full rounded-lg bg-primary px-4 py-3 font-semibold text-white hover:bg-primary-hover">
                    Request my free quote
                </button>
            </form>
        </div>
    </main>
</body>
</html>
