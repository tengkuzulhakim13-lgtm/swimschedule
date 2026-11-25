<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\View\Component;
use InvalidArgumentException;

/**
 * <x-role-sidebar role="admin" />: the sidebar with the links listed for a
 * role in config/navigation.php, highlighting the item for the current page.
 * "current" overrides the request path (used by the style guide preview).
 */
class RoleSidebar extends Component
{
    public string $roleLabel;

    /** @var list<array{label: string, href: string, active: bool}> */
    public array $items;

    public function __construct(public string $role, ?string $current = null)
    {
        $menu = config("navigation.{$role}") ?? throw new InvalidArgumentException("No sidebar navigation for role [{$role}].");
        $path = trim($current ?? request()->path(), '/');

        $this->roleLabel = $menu['label'];
        $this->items = array_map(fn (array $item) => [
            'label' => $item['label'],
            'href' => url($item['path']),
            'active' => Str::is($item['match'] ?? [$item['path'], $item['path'].'/*'], $path),
        ], $menu['items']);
    }

    public function render(): View
    {
        return view('components.role-sidebar');
    }
}
