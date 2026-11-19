<?php

namespace App\View\Components\Form;

use Illuminate\Support\ViewErrorBag;
use Illuminate\View\Component;

/**
 * Shared behaviour for labelled form fields: a stable id for the label,
 * the validation error for this field, and aria-describedby ids.
 */
abstract class FormField extends Component
{
    public string $id;

    public ?string $error;

    public function __construct(
        public string $name,
        public string $label,
        public ?string $hint = null,
        ?string $error = null,
        ?string $id = null,
    ) {
        $this->id = $id ?? trim(str_replace(['[', ']'], ['-', ''], $name), '-');
        $this->error = $error ?? $this->errorFromSession();
    }

    /** Dot-notation key used by the validator and old input, e.g. "swimmer[name]" -> "swimmer.name". */
    public function key(): string
    {
        return trim(str_replace(['[', ']'], ['.', ''], $this->name), '.');
    }

    public function hintId(): string
    {
        return $this->id.'-hint';
    }

    public function errorId(): string
    {
        return $this->id.'-error';
    }

    public function describedBy(): ?string
    {
        $ids = array_filter([
            $this->hint ? $this->hintId() : null,
            $this->error ? $this->errorId() : null,
        ]);

        return $ids ? implode(' ', $ids) : null;
    }

    /** Previously submitted value, falling back to the given default. */
    public function oldValue(mixed $default = null): mixed
    {
        return request()->hasSession() ? old($this->key(), $default) : $default;
    }

    private function errorFromSession(): ?string
    {
        $errors = view()->shared('errors');

        if (! $errors instanceof ViewErrorBag) {
            return null;
        }

        return $errors->first($this->key()) ?: null;
    }
}
