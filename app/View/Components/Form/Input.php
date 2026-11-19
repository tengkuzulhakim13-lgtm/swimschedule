<?php

namespace App\View\Components\Form;

use Illuminate\Contracts\View\View;

/** <x-form.input name="email" label="Email" type="email" hint="..." /> */
class Input extends FormField
{
    public function __construct(
        string $name,
        string $label,
        public string $type = 'text',
        public mixed $value = null,
        ?string $hint = null,
        ?string $error = null,
        ?string $id = null,
    ) {
        parent::__construct($name, $label, $hint, $error, $id);
    }

    /** Passwords are never written back into the page. */
    public function currentValue(): mixed
    {
        return $this->type === 'password' ? null : $this->oldValue($this->value);
    }

    public function render(): View
    {
        return view('components.form.input');
    }
}
