@php
    /** @var \App\Models\Report $report */
    $workOrder = $report->workOrder;
    $boat = $workOrder->boat;
    $duration = function (int $minutes): string {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return $hours === 0 ? "{$rest} min" : ($rest === 0 ? "{$hours} h" : "{$hours} h {$rest} min");
    };
    $planned = $report->materials->where('origin', \App\Enums\MaterialOrigin::Planned);
    $added = $report->materials->where('origin', \App\Enums\MaterialOrigin::New);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('Work report') }} {{ $workOrder->code }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #111827; }
        h1 { font-size: 18px; margin: 0; }
        h2 { font-size: 12px; margin: 18px 0 6px; padding-bottom: 3px; border-bottom: 1px solid #d1d5db; text-transform: uppercase; letter-spacing: .04em; color: #374151; }
        .muted { color: #6b7280; }
        .header { width: 100%; border-bottom: 2px solid #0f172a; padding-bottom: 8px; }
        .header td { vertical-align: top; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { text-align: left; font-weight: bold; background: #f3f4f6; padding: 4px 6px; }
        table.data td { padding: 4px 6px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        table.facts td { padding: 2px 10px 2px 0; vertical-align: top; }
        .right { text-align: right; }
        .text { white-space: pre-line; }
        .signature { margin-top: 18px; width: 100%; }
        .signature img { height: 90px; }
        .box { border: 1px solid #d1d5db; padding: 8px; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <h1>{{ __('Work report') }}</h1>
                <div class="muted">{{ config('app.name') }}</div>
            </td>
            <td class="right">
                <strong>{{ $workOrder->code }}</strong><br>
                {{ $report->date->isoFormat('LL') }}
            </td>
        </tr>
    </table>

    <h2>{{ __('Job') }}</h2>
    <table class="facts">
        <tr><td class="muted">{{ __('Client') }}</td><td>{{ $workOrder->client->name }}</td></tr>
        <tr><td class="muted">{{ __('Boat') }}</td><td>{{ $boat->name }}@if ($boat->model) · {{ $boat->model }}@endif @if ($boat->registration) · {{ $boat->registration }}@endif</td></tr>
        <tr><td class="muted">{{ __('Port') }}</td><td>{{ $boat->port?->name ?? '—' }}@if ($boat->pontoon) · {{ __('Pontoon') }} {{ $boat->pontoon }}@endif @if ($boat->berth) · {{ __('Berth') }} {{ $boat->berth }}@endif</td></tr>
        <tr><td class="muted">{{ __('Job type') }}</td><td>{{ $workOrder->type->name }}</td></tr>
        <tr><td class="muted">{{ __('Title') }}</td><td>{{ $workOrder->title }}</td></tr>
        <tr><td class="muted">{{ __('Technician') }}</td><td>{{ $report->user->name }}</td></tr>
    </table>

    <h2>{{ __('Time') }}</h2>
    <table class="data">
        <thead>
            <tr><th>{{ __('Type') }}</th><th>{{ __('Start') }}</th><th>{{ __('End') }}</th><th>{{ __('Vehicle') }}</th><th class="right">{{ __('Duration') }}</th></tr>
        </thead>
        <tbody>
            @foreach ($report->timeEntries as $entry)
                <tr>
                    <td>{{ $entry->type->label() }}</td>
                    <td>{{ $entry->started_at->format('H:i') }}</td>
                    <td>{{ $entry->ended_at?->format('H:i') ?? '—' }}</td>
                    <td>@if ($entry->vehicle){{ $entry->vehicle->name }} · {{ $entry->is_driver ? __('Driver') : __('Passenger') }}@endif</td>
                    <td class="right">{{ $duration($entry->minutes() ?? 0) }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="4"><strong>{{ __('Total') }}</strong></td>
                <td class="right"><strong>{{ $duration($totalMinutes) }}</strong></td>
            </tr>
        </tbody>
    </table>

    @if ($answers !== [] || $report->free_text)
        <h2>{{ __('Work done') }}</h2>
        @if ($answers !== [])
            <table class="data">
                @foreach ($answers as $answer)
                    <tr><td class="muted" style="width: 40%">{{ $answer['label'] }}</td><td>{{ $answer['value'] }}</td></tr>
                @endforeach
            </table>
        @endif
        @if ($report->free_text)
            <p class="text">{{ $report->free_text }}</p>
        @endif
    @endif

    @if ($report->materials->isNotEmpty())
        <h2>{{ __('Materials used') }}</h2>
        <table class="data">
            <thead><tr><th class="right" style="width: 15%">{{ __('Quantity') }}</th><th>{{ __('Description') }}</th><th style="width: 20%"></th></tr></thead>
            <tbody>
                @foreach ([...$planned, ...$added] as $material)
                    <tr>
                        <td class="right">{{ \Illuminate\Support\Number::format((float) $material->quantity, maxPrecision: 2) }}</td>
                        <td>{{ $material->description }}</td>
                        <td class="muted">{{ $material->origin->label() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="signature">
        <tr>
            <td style="width: 55%"></td>
            <td class="box">
                <div class="muted">{{ __('Client signature') }}</div>
                @if ($signature)
                    <img src="{{ $signature }}" alt="">
                @endif
                <div><strong>{{ $report->signed_by }}</strong></div>
                @if ($report->signed_at)
                    <div class="muted">{{ $report->signed_at->isoFormat('LLL') }}</div>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
