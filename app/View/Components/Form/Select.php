<?php

namespace App\View\Components\Form;

use Illuminate\Contracts\View\View;

/** <x-form.select name="pool_id" label="Pool" :options="[1 => 'Pool A']" placeholder="Select pool" /> */
class Select extends FormField
{
    /**
     * @param  array<int|string, string>  $options  value => label
     */
    public function __construct(
        string $name,
        string $label,
        public array $options = [],
        public mixed $selected = null,
        public ?string $placeholder = null,
        ?string $hint = null,
        ?string $error = null,
        ?string $id = null,
    ) {
        parent::__construct($name, $label, $hint, $error, $id);
    }

    public function isSelected(int|string $value): bool
    {
        $current = $this->oldValue($this->selected);

        return $current !== null && (string) $current === (string) $value;
    }

    public function render(): View
    {
        return view('components.form.select');
    }
}
