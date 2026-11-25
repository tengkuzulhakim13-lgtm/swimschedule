<?php

namespace App\View\Components;

use App\Navigation\NavigationMenu;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * <x-role-sidebar role="admin" />: the sidebar with the links listed for a
 * role in config/navigation.php, highlighting the item for the current page.
 * "current" overrides the request path (used by the style guide preview).
 */
class RoleSidebar extends Component
{
    public NavigationMenu $menu;

    public function __construct(public string $role, ?string $current = null)
    {
        $this->menu = new NavigationMenu($role, $current);
    }

    public function render(): View
    {
        return view('components.role-sidebar');
    }
}
