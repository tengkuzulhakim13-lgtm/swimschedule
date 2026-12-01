<?php

namespace Tests\Feature\Authorization;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * I7: authorization matrix. Every route in the route list is tried as every kind of visitor (guest, admin,
 * instructor, member, pending and inactive accounts); then every member and instructor route that takes a
 * record is tried with another person's record. A route without a rule in RouteRules fails the test.
 *
 * Allowed: no 4xx/5xx and no redirect to login or an account status page. Refused: 403 or 404; a guest is sent
 * to login; a pending or inactive account to its own status page; a signed-in account away from guest-only pages.
 * Each request runs in a transaction that is rolled back, so allowed deletes and cancels do not change the fixtures.
 */
class AuthorizationMatrixTest extends TestCase
{
    use RefreshDatabase;

    private MatrixWorld $world;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-01 09:00:00');
        Storage::fake('local');
        Http::fake(); // the holiday Sync button gets an empty answer (a failed sync); no outside service is reached
        $this->world = MatrixWorld::build();
    }

    public function test_every_route_has_a_rule(): void
    {
        $missing = collect(Router::getRoutes()->getRoutes())->map(fn (Route $route) => $this->key($route))
            ->reject(fn (string $key) => RouteRules::for($key) !== null)->values()->all();

        $this->assertSame([], $missing, 'Routes without an authorization rule in RouteRules: '.implode(', ', $missing));
    }

    /** @return array<string, array{string}> */
    public static function visitors(): array
    {
        return collect(['guest', 'admin', 'instructor', 'member', 'pending', 'inactive'])->mapWithKeys(fn ($v) => [$v => [$v]])->all();
    }

    #[DataProvider('visitors')]
    public function test_every_route_answers_each_visitor_by_its_rule(string $visitor): void
    {
        $problems = [];

        foreach (Router::getRoutes()->getRoutes() as $route) {
            $rule = RouteRules::for($this->key($route));
            if ($rule === null) {
                continue; // reported by test_every_route_has_a_rule
            }

            $response = $this->send($visitor, $route, $this->url($route, 'own'));
            $verdict = $this->allowed($rule, $visitor) ? $this->worked($response, $rule) : $this->refused($response, $rule, $visitor);
            if ($verdict !== null) {
                $problems[] = "{$route->methods()[0]} {$route->uri()} ({$rule}) as {$visitor}: {$verdict}";
            }
        }

        $this->assertSame([], $problems, implode("\n", $problems));
    }

    #[DataProvider('owners')]
    public function test_another_persons_records_are_refused(string $visitor): void
    {
        $problems = [];

        foreach (Router::getRoutes()->getRoutes() as $route) {
            if (RouteRules::for($this->key($route)) !== $visitor || $route->parameterNames() === []) {
                continue;
            }

            $status = $this->send($visitor, $route, $this->url($route, 'other'))->getStatusCode();
            if (! in_array($status, [403, 404], true)) {
                $problems[] = "{$route->methods()[0]} {$route->uri()} with another person's record answered {$status}";
            }
        }

        $this->assertSame([], $problems, implode("\n", $problems));
    }

    /** @return array<string, array{string}> */
    public static function owners(): array
    {
        return ['member' => ['member'], 'instructor' => ['instructor']];
    }

    public function test_record_ids_in_the_query_string_or_form_are_refused_for_another_person(): void
    {
        $other = $this->world->records['other'];
        $member = $this->world->users['member'];
        $instructor = $this->world->users['instructor'];

        $this->actingAs($instructor)->get(route('instructor.roster', ['session' => $other['todaySession']->id]))->assertForbidden();
        $this->actingAs($member)->get(route('member.progress', ['swimmer' => $other['swimmer']->id]))->assertForbidden();
        $this->actingAs($member)->get(route('member.book.package', ['swimmer' => $other['swimmer']->id]))->assertForbidden();
        $this->actingAs($member)->post(route('member.book.package.store'), ['swimmer_id' => $other['swimmer']->id, 'package_id' => $other['activeEnrolment']->package_id])->assertForbidden();
        $this->actingAs($member)->get(route('member.swimmers.index'))->assertDontSee($other['swimmer']->full_name);

        // Attendance for another instructor's booking sent with the instructor's own class is ignored.
        $own = $this->world->records['own']['todaySession'];
        $this->actingAs($instructor)->post(route('instructor.attendance.store', $own), ['attendance' => [$other['todayBooking']->id => 'present']]);
        $this->assertNull($other['todayBooking']->fresh()->attendance_status);
    }

    private function send(string $visitor, Route $route, string $url): TestResponse
    {
        $this->app['auth']->forgetGuards();
        if ($visitor !== 'guest') {
            $this->actingAs($this->world->users[$visitor]);
        }

        DB::beginTransaction();
        try {
            return $this->call($route->methods()[0], $url);
        } finally {
            DB::rollBack();
        }
    }

    private function allowed(string $rule, string $visitor): bool
    {
        return match ($rule) {
            'admin', 'instructor', 'member' => $visitor === $rule,
            'signed-in' => in_array($visitor, ['admin', 'instructor', 'member'], true),
            'any-account' => $visitor !== 'guest',
            'pending-only' => $visitor === 'pending',
            'inactive-only' => $visitor === 'inactive',
            'guest' => $visitor === 'guest',
            'public' => true,
            'local-only', 'not-found', 'webhook' => false,
        };
    }

    /** null when the allowed visitor got through; otherwise what went wrong */
    private function worked(TestResponse $response, string $rule): ?string
    {
        $to = $response->headers->get('Location', '');
        // Guest flows without their earlier step (OTP, Link Telegram, a failed login) and logout end on login by design.
        $loginIsFine = in_array($rule, ['guest', 'any-account'], true);

        return match (true) {
            $response->getStatusCode() >= 400 => "allowed but answered {$response->getStatusCode()}",
            $response->isRedirect() && ((! $loginIsFine && str_ends_with($to, '/login')) || str_contains($to, '/account/')) => "allowed but sent to {$to}",
            default => null,
        };
    }

    /** null when the visitor was refused as expected; otherwise what went wrong */
    private function refused(TestResponse $response, string $rule, string $visitor): ?string
    {
        $expected = match (true) {
            $rule === 'webhook' => [403],
            in_array($rule, ['local-only', 'not-found'], true) => [404, $visitor === 'guest' ? null : route('dashboard')],
            $visitor === 'guest' => [route('login')],
            $rule === 'guest' => [route('dashboard')],
            in_array($rule, ['pending-only', 'inactive-only'], true) => [route('dashboard'), route('account.pending'), route('account.inactive')],
            in_array($visitor, ['pending', 'inactive'], true) => [route("account.{$visitor}")],
            default => [403, 404],
        };
        $got = $response->isRedirect() ? $response->headers->get('Location') : $response->getStatusCode();

        return in_array($got, array_filter($expected), true) ? null : 'refused with '.json_encode($got).', expected one of '.json_encode(array_values(array_filter($expected)));
    }

    private function url(Route $route, string $side): string
    {
        return match ($route->uri()) {
            '{fallbackPlaceholder}' => url('/no-such-page'),
            default => $route->getName() !== null
                ? route($route->getName(), $this->world->parameters($route->getName(), $route->parameterNames(), $side))
                : url($route->uri()),
        };
    }

    private function key(Route $route): string
    {
        return $route->getName() ?? 'uri:'.$route->uri();
    }
}
