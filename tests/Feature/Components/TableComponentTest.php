<?php

namespace Tests\Feature\Components;

use Tests\TestCase;

class TableComponentTest extends TestCase
{
    private const TABLE = <<<'BLADE'
        <x-table :headers="['Name', 'Status', 'Actions']" empty-message="No users yet.">
            @foreach ($rows as $row)
                <tr>
                    <x-table.cell>{{ $row }}</x-table.cell>
                    <x-table.cell muted>active</x-table.cell>
                    <x-table.actions>
                        <x-table.action href="/users/1/edit">Edit</x-table.action>
                        <x-table.action variant="danger">Delete</x-table.action>
                    </x-table.actions>
                </tr>
            @endforeach
        </x-table>
        BLADE;

    public function test_headers_are_rendered_as_column_headers(): void
    {
        $html = (string) $this->blade(self::TABLE, ['rows' => ['Aisha']]);

        foreach (['Name', 'Status', 'Actions'] as $header) {
            $this->assertMatchesRegularExpression("#<th scope=\"col\"[^>]*>{$header}</th>#", $html);
        }
    }

    public function test_rows_are_shown_without_the_empty_state(): void
    {
        $html = (string) $this->blade(self::TABLE, ['rows' => ['Aisha Rahman', 'Daniel Lim']]);

        $this->assertStringContainsString('Aisha Rahman', $html);
        $this->assertStringContainsString('Daniel Lim', $html);
        $this->assertStringNotContainsString('No users yet.', $html);
    }

    public function test_the_empty_state_is_shown_when_there_are_no_rows(): void
    {
        $html = (string) $this->blade(self::TABLE, ['rows' => []]);

        $this->assertStringContainsString('No users yet.', $html);
        $this->assertStringContainsString('colspan="3"', $html);
    }

    public function test_the_empty_state_can_offer_a_next_step(): void
    {
        $html = (string) $this->blade(<<<'BLADE'
            <x-table :headers="['Name']" empty-message="No swimmers yet.">
                <x-slot:empty>
                    <a href="/swimmers/create">Add swimmer</a>
                </x-slot>
            </x-table>
            BLADE);

        $this->assertStringContainsString('No swimmers yet.', $html);
        $this->assertStringContainsString('<a href="/swimmers/create">Add swimmer</a>', $html);
    }

    public function test_actions_render_as_links_or_submit_buttons_with_their_colour(): void
    {
        $html = (string) $this->blade(self::TABLE, ['rows' => ['Aisha']]);

        $this->assertMatchesRegularExpression('#<a href="/users/1/edit"[^>]*text-primary[^>]*>Edit</a>#', $html);
        $this->assertMatchesRegularExpression('#<button type="submit"[^>]*text-danger[^>]*>Delete</button>#', $html);
    }
}
