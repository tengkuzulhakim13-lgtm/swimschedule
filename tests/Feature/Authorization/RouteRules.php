<?php

namespace Tests\Feature\Authorization;

/**
 * I7: the access rule of every route, by route name (or URI for unnamed routes). The matrix test fails for
 * any route that is not listed here, so a new route needs a rule before the suite passes.
 *
 * Rules: admin / instructor / member (role group: auth + active + role), signed-in (auth + active, every
 * role), any-account (auth only: also pending and inactive), pending-only / inactive-only (status pages),
 * guest (guest middleware), public (anyone), local-only (404 outside the local environment), not-found,
 * webhook (403 for every visitor: only a request with Telegram's secret header gets in; tested in TelegramWebhookTest).
 */
final class RouteRules
{
    public const RULES = [
        'admin' => [
            'admin.dashboard', 'admin.announcements.index', 'admin.announcements.store', 'admin.announcements.update',
            'admin.announcements.destroy', 'admin.announcements.edit', 'admin.bookings.index', 'admin.bookings.update',
            'admin.bookings.cancel', 'admin.bookings.edit', 'admin.certifications.update', 'admin.certifications.destroy',
            'admin.certifications.edit', 'admin.class-setup', 'admin.packages.store', 'admin.packages.create',
            'admin.packages.update', 'admin.packages.edit', 'admin.pools.store', 'admin.pools.create', 'admin.pools.update',
            'admin.pools.edit', 'admin.skill-levels.store', 'admin.skill-levels.create', 'admin.skill-levels.update',
            'admin.skill-levels.edit', 'admin.holidays.index', 'admin.holidays.sync', 'admin.instructors.index', 'admin.certifications.store',
            'admin.certifications.create', 'admin.payment-settings.edit', 'admin.payment-settings.update',
            'admin.payments.index', 'admin.payments.update', 'admin.payments.edit', 'admin.payments.mark-paid',
            'admin.payments.proof', 'admin.payments.reject', 'admin.reports', 'admin.reschedule-requests.approve',
            'admin.reschedule-requests.reject', 'admin.sessions.index', 'admin.sessions.store', 'admin.sessions.update',
            'admin.sessions.cancel', 'admin.sessions.edit', 'admin.users.index', 'admin.users.update', 'admin.users.destroy',
            'admin.users.activate', 'admin.users.approve', 'admin.users.deactivate', 'admin.users.edit', 'admin.users.reject',
        ],
        'instructor' => [
            'instructor.dashboard', 'instructor.availability.index', 'instructor.availability.store',
            'instructor.availability.update', 'instructor.availability.destroy', 'instructor.availability.edit',
            'instructor.test-result.store', 'instructor.leave.index', 'instructor.leave.store', 'instructor.leave.cancel',
            'instructor.roster', 'instructor.attendance.store', 'instructor.schedule',
        ],
        'member' => [
            'member.dashboard', 'member.book.confirmation', 'member.book.more.store', 'member.book.package',
            'member.book.package.store', 'member.book.payment', 'member.book.payment.store', 'member.book.sessions',
            'member.book.sessions.remove', 'member.book.sessions.select', 'member.bookings.cancel',
            'member.bookings.cancel.store', 'member.bookings.reschedule', 'member.bookings.reschedule.store',
            'member.certificates.index', 'member.certificates.show', 'member.enrolments.book-more', 'member.payments',
            'member.payments.pay', 'member.payments.proof', 'member.payments.receipt', 'member.progress',
            'member.schedule', 'member.schedule.print', 'member.swimmers.index', 'member.swimmers.store',
            'member.swimmers.update', 'member.swimmers.edit', 'member.waitlist.store', 'member.waitlist.destroy',
        ],
        'signed-in' => [
            'dashboard', 'notifications.index', 'notifications.read-all', 'payment-qr', 'profile.show', 'profile.update',
            'profile.password', 'profile.telegram', 'profile.telegram.unlink',
        ],
        'any-account' => ['logout'],
        'pending-only' => ['account.pending'],
        'inactive-only' => ['account.inactive'],
        'guest' => [
            'login', 'login.store', 'register', 'register.store', 'telegram.link', 'password.request', 'password.update',
            'password.code', 'otp.show', 'otp.verify', 'otp.resend',
        ],
        'local-only' => ['dev.messages', 'telegram.simulate', 'styleguide', 'styleguide.guest', 'styleguide.app', 'styleguide.wizard'],
        'public' => ['uri:/', 'uri:up'],
        'not-found' => ['uri:{fallbackPlaceholder}'],
        'webhook' => ['webhooks.telegram'],
    ];

    /** The rule for a route name or "uri:<uri>", or null when it has none. */
    public static function for(string $key): ?string
    {
        foreach (self::RULES as $rule => $keys) {
            if (in_array($key, $keys, true)) {
                return $rule;
            }
        }

        return null;
    }
}
