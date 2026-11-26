{{--
    Present / Absent segmented choice for one booking (Figma I4):
    <x-attendance-toggle name="attendance[12]" :value="'present'" label="Attendance for Nur Aina" form="attendance-form" />
    Plain radio buttons, so it works without JavaScript; the chosen one is highlighted.
--}}
@props(['name', 'value' => null, 'label', 'disabled' => false, 'form' => null])

<fieldset {{ $attributes->class('inline-flex rounded-control border border-border') }} @disabled($disabled)>
    <legend class="sr-only">{{ $label }}</legend>
    @foreach (['present' => 'Present', 'absent' => 'Absent'] as $option => $text)
        <label @class([
            'cursor-pointer px-3 py-1.5 text-sm transition-colors has-checked:font-medium has-checked:text-primary has-checked:bg-primary-soft has-focus-visible:outline-2 has-focus-visible:outline-primary',
            'border-l border-border' => $option === 'absent',
            'text-muted hover:bg-page',
            'cursor-not-allowed opacity-60' => $disabled,
        ])>
            <input type="radio" name="{{ $name }}" value="{{ $option }}" class="sr-only" @checked($value === $option) @if ($form) form="{{ $form }}" @endif>
            {{ $text }}
        </label>
    @endforeach
</fieldset>
