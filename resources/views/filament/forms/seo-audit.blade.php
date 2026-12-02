@php
    $audit = $getAudit($get);
@endphp

<div
    wire:key="{{ $getId() }}-{{ $audit['score'] }}-{{ $audit['title_length'] }}-{{ $audit['description_length'] }}"
    style="border: 1px solid rgba(148, 163, 184, .45); border-radius: 12px; padding: 14px 16px;"
>
    <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px;">
        <div>
            <p style="margin: 0; font-size: 14px; font-weight: 700;">{{ $getAuditLabel() }}</p>
            <p style="margin: 4px 0 0; font-size: 12px; opacity: .75;">
                {{ __('Title') }} {{ $audit['title_length'] }}/{{ $audit['title_max'] }}
                · {{ __('Description') }} {{ $audit['description_length'] }}/{{ $audit['description_max'] }}
                · {{ $audit['grade'] }}
            </p>
        </div>
        <div style="font-size: 28px; font-weight: 800; line-height: 1; color: {{ $audit['color'] }};">
            {{ $audit['score'] }}
        </div>
    </div>

    <ul style="margin: 12px 0 0; padding: 0; list-style: none; display: grid; gap: 6px;">
        @foreach ($audit['checks'] as $check)
            @php
                $mark = match ($check['status']) {
                    'pass' => '✓',
                    'warn' => '!',
                    default => '✕',
                };
                $color = match ($check['status']) {
                    'pass' => '#16a34a',
                    'warn' => '#d97706',
                    default => '#dc2626',
                };
            @endphp
            <li style="display: flex; gap: 8px; font-size: 13px; line-height: 1.35;">
                <span style="color: {{ $color }}; font-weight: 800;">{{ $mark }}</span>
                <span>
                    <strong>{{ $check['label'] }}.</strong>
                    {{ $check['message'] }}
                </span>
            </li>
        @endforeach
    </ul>
</div>
