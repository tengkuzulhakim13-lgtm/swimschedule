{{--
    Status badge: <x-badge status="pay_later" /> or <x-badge :status="App\Enums\BadgeStatus::Paid" />
    Optional label="..." replaces the text but keeps the status colour.
    A small mark before the text (CSS, so the text stays the badge's only content) tells the tones apart without
    colour: a filled dot (done or good), a ring (waiting) and a cross (refused or a problem).
--}}
@props(['status', 'label' => null])

@php
    $status = $status instanceof \App\Enums\BadgeStatus ? $status : \App\Enums\BadgeStatus::from($status);
    $tone = $status->tone();
    $mark = match ($tone) {
        \App\Enums\BadgeTone::Success => "before:size-1.5 before:rounded-full before:bg-current before:content-['']",
        \App\Enums\BadgeTone::Warning => "before:size-1.5 before:rounded-full before:border before:border-current before:content-['']",
        \App\Enums\BadgeTone::Danger => "before:text-[0.7rem] before:leading-none before:font-bold before:content-['×']",
    };
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap before:shrink-0', $mark, $tone->classes()]) }}>
    {{ $label ?? $status->label() }}
</span>
