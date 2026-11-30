<?php

namespace Tests\Feature\Quality;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;

/**
 * Finds the pages a role can open without a record id, from the route list (I3, I6), so new pages are
 * checked automatically. Variants add the tabs and views of pages that show different lists.
 */
trait VisitsRolePages
{
    /** Routes that are files, not HTML pages. */
    private array $notPages = ['payment-qr'];

    private array $variants = [
        'admin.bookings.index' => [['tab' => 'reschedule'], ['tab' => 'waitlist']],
        'admin.users.index' => [['role' => 'instructor'], ['role' => 'member'], ['search' => 'nobody']],
        'admin.payments.index' => [['status' => 'pending_verification'], ['search' => 'nobody']],
        'instructor.schedule' => [['view' => 'week'], ['view' => 'month'], ['view' => 'list']],
        'member.schedule' => [['tab' => 'upcoming'], ['tab' => 'past'], ['tab' => 'cancelled']],
    ];

    /** @return list<string> GET route names of the role, plus the shared pages, that need no record. */
    private function pagesFor(string $prefix): array
    {
        return collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => in_array('GET', $route->methods(), true) && $route->getName() !== null)
            ->filter(fn (Route $route) => str_starts_with($route->getName(), $prefix) || in_array($route->getName(), ['dashboard', 'profile.show', 'notifications.index'], true))
            ->reject(fn (Route $route) => in_array($route->getName(), $this->notPages, true) || $route->parameterNames() !== [])
            ->map(fn (Route $route) => $route->getName())
            ->values()
            ->all();
    }

    /** @return list<string> the page URLs of the role, with their variants */
    private function urlsFor(string $prefix): array
    {
        return collect($this->pagesFor($prefix))
            ->flatMap(fn (string $name) => collect([[], ...$this->variants[$name] ?? []])->map(fn (array $query) => [$name, route($name, $query)]))
            ->all();
    }
}
