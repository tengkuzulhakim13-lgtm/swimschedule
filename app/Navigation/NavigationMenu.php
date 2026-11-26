<?php

namespace App\Navigation;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Reads a role's links from config/navigation.php, marks the one for the current page as
 * active, and marks whether each page exists yet (pages built in later phases are shown as
 * "(soon)" and not linked). Used by the role sidebar and the wizard top bar.
 */
class NavigationMenu
{
    public readonly string $roleLabel;

    /** @var list<array{label: string, href: string, active: bool, available: bool, topbar: bool}> */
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
            'available' => $this->hasPage($item['path']),
            'topbar' => $item['topbar'] ?? false,
        ], $menu['items']);
    }

    /** The links shown in the wizard top bar. */
    public function topbarItems(): array
    {
        return array_values(array_filter($this->items, fn (array $item) => $item['topbar']));
    }

    /** Whether a page (a GET route) exists for this path yet. */
    private function hasPage(string $path): bool
    {
        try {
            Route::getRoutes()->match(Request::create('/'.ltrim($path, '/'), 'GET'));

            return true;
        } catch (HttpException) {
            return false;
        }
    }
}
