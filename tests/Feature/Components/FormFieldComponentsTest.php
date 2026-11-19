<?php

namespace Tests\Feature\Components;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FormFieldComponentsTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function fields(): array
    {
        return [
            'input' => ['<x-form.input name="email" label="Email" />'],
            'select' => ['<x-form.select name="email" label="Email" :options="[\'a\' => \'A\']" />'],
            'textarea' => ['<x-form.textarea name="email" label="Email" />'],
            'checkbox' => ['<x-form.checkbox name="email" label="Email" />'],
        ];
    }

    #[DataProvider('fields')]
    public function test_the_label_is_linked_to_the_field(string $blade): void
    {
        $html = (string) $this->blade($blade);

        $this->assertStringContainsString('<label for="email"', $html);
        $this->assertMatchesRegularExpression('/<(input|select|textarea)[^>]*\sid="email"/', $html);
        $this->assertStringContainsString('Email', $html);
    }

    public function test_array_style_names_get_a_matching_id_and_label(): void
    {
        $html = (string) $this->blade('<x-form.input name="swimmer[name]" label="Swimmer name" />');

        $this->assertStringContainsString('<label for="swimmer-name"', $html);
        $this->assertStringContainsString('id="swimmer-name"', $html);
        $this->assertStringContainsString('name="swimmer[name]"', $html);
    }

    public function test_hint_and_error_are_shown_and_described(): void
    {
        $html = (string) $this->blade(
            '<x-form.input name="password" label="Password" type="password" value="secret" hint="Use 8 characters." error="Too short." />'
        );

        $this->assertStringContainsString('Use 8 characters.', $html);
        $this->assertStringContainsString('<p id="password-error" class="text-sm text-danger">Too short.</p>', $html);
        $this->assertStringContainsString('aria-describedby="password-hint password-error"', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('border-danger', $html);
        $this->assertStringNotContainsString('secret', $html, 'Passwords must never be written back into the page.');
    }

    public function test_a_field_without_an_error_has_no_error_state(): void
    {
        $html = (string) $this->blade('<x-form.input name="email" label="Email" />');

        $this->assertStringNotContainsString('aria-invalid', $html);
        $this->assertStringNotContainsString('text-danger', $html);
        $this->assertStringContainsString('border-border', $html);
    }

    public function test_validation_errors_from_the_request_are_shown(): void
    {
        $this->withViewErrors(['email' => 'The email field is required.']);

        $html = (string) $this->blade('<x-form.input name="email" label="Email" />');

        $this->assertStringContainsString('The email field is required.', $html);
    }

    public function test_select_marks_the_selected_option(): void
    {
        $html = (string) $this->blade(
            '<x-form.select name="pool" label="Pool" placeholder="Select pool" :options="[1 => \'Pool A\', 2 => \'Pool B\']" selected="2" />'
        );

        $this->assertStringContainsString('<option value="">Select pool</option>', $html);
        $this->assertMatchesRegularExpression('/<option value="2"\s+selected>Pool B<\/option>/', $html);
    }
}
