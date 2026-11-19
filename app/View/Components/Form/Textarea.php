<?php

namespace App\View\Components\Form;

use Illuminate\Contracts\View\View;

/** <x-form.textarea name="message" label="Message" rows="4" /> */
class Textarea extends FormField
{
    public function __construct(
        string $name,
        string $label,
        public ?string $value = null,
        public int $rows = 4,
        ?string $hint = null,
        ?string $error = null,
        ?string $id = null,
    ) {
        parent::__construct($name, $label, $hint, $error, $id);
    }

    public function render(): View
    {
        return view('components.form.textarea');
    }
}
