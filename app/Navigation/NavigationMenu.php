<?php

namespace App\Navigation;

use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Reads a role's links from config/navigation.php and marks the one for the
 * current page as active. Used by the role sidebar and the wizard top bar.
 */
class NavigationMenu
{
    public readonly string $roleLabel;

    /** @var list<array{label: string, href: string, active: bool, topbar: bool}> */
    public readonly array $items;

    /** @param  string|null  $current  path to treat as the current page (default: the request path) */
    public function __construct(string $role, ?string $current = null)
    {
        $menu = config("navigation.{$role}") ?? throw new InvalidArgumentException("No navigation for role [{$role}].");
        $path = trim($current ?? request()->path(), '/');

        $this->roleLabel = $menu['label'];
        $this->items = array_map(fn (array $item) => [
            'label' => $item['label'],
            'href' => url($item['path']),
            'active' => Str::is($item['match'] ?? [$item['path'], $item['path'].'/*'], $path),
            'topbar' => $item['topbar'] ?? false,
        ], $menu['items']);
    }

    /** The links shown in the wizard top bar. */
    public function topbarItems(): array
    {
        return array_values(array_filter($this->items, fn (array $item) => $item['topbar']));
    }
}
