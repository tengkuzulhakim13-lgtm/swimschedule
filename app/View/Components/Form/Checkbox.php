<?php

namespace App\View\Components\Form;

use Illuminate\Contracts\View\View;

/** <x-form.checkbox name="remember" label="Remember me" /> */
class Checkbox extends FormField
{
    public function __construct(
        string $name,
        string $label,
        public string $value = '1',
        public bool $checked = false,
        ?string $hint = null,
        ?string $error = null,
        ?string $id = null,
    ) {
        parent::__construct($name, $label, $hint, $error, $id);
    }

    public function isChecked(): bool
    {
        if (request()->hasSession() && request()->session()->hasOldInput()) {
            return (string) $this->oldValue() === $this->value;
        }

        return $this->checked;
    }

    public function render(): View
    {
        return view('components.form.checkbox');
    }
}
