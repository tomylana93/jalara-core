<?php

declare(strict_types=1);

namespace App\Queries\Account;

use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use stdClass;

final readonly class ListSessions
{
    /** @return list<array{device: string, ip: ?string, lastActive: string, current: bool}> */
    public function handle(User $user, string $currentSessionId): array
    {
        return array_values(DB::table(config()->string('session.table'))
            ->where('user_id', $user->id)
            ->where('last_activity', '>=', now()->subMinutes(config()->integer('session.lifetime'))->timestamp)
            ->latest('last_activity')
            ->get(['id', 'user_agent', 'ip_address', 'last_activity'])
            ->map(fn (stdClass $session): array => [
                'device' => $this->deviceLabel((string) $session->user_agent),
                'ip' => $session->ip_address === null ? null : (string) $session->ip_address,
                'lastActive' => Date::createFromTimestamp((int) $session->last_activity)->diffForHumans(),
                'current' => $session->id === $currentSessionId,
            ])
            ->all());
    }

    private function deviceLabel(string $agent): string
    {
        $browser = match (true) {
            str_contains($agent, 'Edg') => 'Edge',
            str_contains($agent, 'Firefox'), str_contains($agent, 'FxiOS') => 'Firefox',
            str_contains($agent, 'Chrome'), str_contains($agent, 'CriOS') => 'Chrome',
            str_contains($agent, 'Safari') => 'Safari',
            default => null,
        };

        $platform = match (true) {
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'iPhone'), str_contains($agent, 'iPad') => 'iOS',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Macintosh') => 'macOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => null,
        };

        return $browser !== null && $platform !== null
            ? __(':browser on :platform', ['browser' => $browser, 'platform' => $platform])
            : __('Unknown device');
    }
}
