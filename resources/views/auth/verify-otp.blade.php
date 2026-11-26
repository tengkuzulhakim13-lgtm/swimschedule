{{-- OTP page (Figma 06): six boxes, a live countdown, Verify and Resend. Works without JavaScript too. --}}
<x-layouts::guest
    title="Verify your account"
    heading="Verify your account"
    subheading="Enter the 6-digit code sent to your Telegram"
    brand-heading="One more step to keep your account secure"
    brand-text="We send a one-time password to your linked Telegram account every time you log in."
>
    @if (session('status'))
        <x-banner class="mb-4">{{ session('status') }}</x-banner>
    @endif

    <form method="POST" action="{{ route('otp.verify') }}" x-data="otpInput" novalidate>
        @csrf
        <fieldset>
            <legend class="sr-only">6-digit code</legend>
            <div class="flex justify-between gap-2">
                @foreach (range(0, 5) as $index)
                    <input
                        type="text"
                        name="code[]"
                        inputmode="numeric"
                        pattern="[0-9]"
                        maxlength="1"
                        autocomplete="{{ $index === 0 ? 'one-time-code' : 'off' }}"
                        aria-label="Digit {{ $index + 1 }} of 6"
                        @if ($errors->has('code')) aria-invalid="true" aria-describedby="code-error" @endif
                        @if ($index === 0) autofocus @endif
                        x-ref="digit{{ $index }}"
                        x-on:input="next($event, {{ $index }})"
                        x-on:keydown.backspace="previous($event, {{ $index }})"
                        x-on:paste="paste($event)"
                        @class([
                            'size-12 rounded-control border bg-card text-center text-xl font-semibold text-ink sm:size-13',
                            'focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary-soft',
                            'border-danger' => $errors->has('code'),
                            'border-border' => ! $errors->has('code'),
                        ])
                    >
                @endforeach
            </div>
        </fieldset>

        @error('code')
            <p id="code-error" class="mt-3 text-center text-sm text-danger">{{ $message }}</p>
        @enderror

        <p class="mt-4 text-center text-xs text-warning" x-data="countdown({{ $secondsLeft }})" aria-live="polite">
            <span x-show="left > 0">Code expires in <span x-text="label">{{ sprintf('%02d:%02d', intdiv($secondsLeft, 60), $secondsLeft % 60) }}</span></span>
            <span x-show="left === 0" @if ($secondsLeft > 0) x-cloak @endif>Code expired. Request a new code.</span>
        </p>

        <x-button class="mt-4 w-full">Verify</x-button>
    </form>

    <x-slot:footer>
        <form method="POST" action="{{ route('otp.resend') }}" class="inline">
            @csrf
            Didn't get a code?
            <button type="submit" class="font-semibold text-primary hover:underline">Resend code</button>
        </form>
    </x-slot>
</x-layouts::guest>
