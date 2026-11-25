<?php

namespace App\View\Components;

use App\Navigation\NavigationMenu;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * <x-wizard-topbar user-name="Aina" />: top navigation bar of the booking
 * wizard (Figma S3): logo, the member links flagged "topbar" in
 * config/navigation.php (current page highlighted) and the user's initial.
 */
class WizardTopbar extends Component
{
    /** @var list<array{label: string, href: string, active: bool, topbar: bool}> */
    public array $items;

    public function __construct(public ?string $userName = null, ?string $current = null, string $role = 'member')
    {
        $this->items = (new NavigationMenu($role, $current))->topbarItems();
    }

    public function initial(): string
    {
        return mb_strtoupper(mb_substr(trim((string) $this->userName), 0, 1));
    }

    public function render(): View
    {
        return view('components.wizard-topbar');
    }
}
