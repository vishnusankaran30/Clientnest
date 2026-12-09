@props([
    'title',
    'type',          // pie | line | bar | column
    'empty' => 'No leads to chart yet.',
    'data',          // ['labels' => [...], 'values' => [...]]
])
{{--
    The data travels in a data attribute ({{ }} escapes it), so there is no inline
    script. The table repeats the numbers for screen readers and colour-blind users.
--}}
<section {{ $attributes->merge(['class' => 'rounded-xl bg-card p-6 shadow-sm ring-1 ring-border']) }}>
    <h3 class="text-lg font-semibold">{{ $title }}</h3>

    @if (! array_sum($data['values']))
        <p class="mt-4 text-sm text-muted">{{ $empty }}</p>
    @else
        <div class="relative mt-4 h-64">
            <canvas data-chart="{{ $type }}" data-series="{{ json_encode($data) }}" role="img" aria-label="{{ $title }}"></canvas>
        </div>

        <details class="mt-3 text-sm">
            <summary class="cursor-pointer text-muted">View data</summary>
            <table class="mt-2 w-full">
                <tbody class="divide-y divide-border">
                    @foreach ($data['labels'] as $index => $label)
                        <tr>
                            <th scope="row" class="py-1 text-left font-normal">{{ $label }}</th>
                            <td class="py-1 text-right tabular-nums">{{ $data['values'][$index] }}{{ $data['unit'] ?? '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </details>
    @endif
</section>
