<?php

declare(strict_types=1);

use App\Http\Middleware\EnforceSecurityStamp;
use App\Models\User;
use App\Notifications\Account\ConfirmNewEmail;
use App\Notifications\Account\EmailChangeNotice;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function emailConfirmationLink(string $address): string
{
    $notification = Notification::sent(new AnonymousNotifiable, ConfirmNewEmail::class, fn (
        ConfirmNewEmail $notification,
        array $channels,
        AnonymousNotifiable $notifiable,
    ): bool => $notifiable->routes['mail'] === $address)->last();

    expect($notification)->toBeInstanceOf(ConfirmNewEmail::class);

    return $notification->toMail(new AnonymousNotifiable)->actionUrl;
}

beforeEach(function () {
    Notification::fake();
});

test('email change requires proof of password and new address and notifies the old address', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('profile.email.request'), ['email' => 'Next@Example.com'])
        ->assertSessionHasErrors('current_password');
    $this->post(route('profile.email.request'), ['email' => 'Next@Example.com', 'current_password' => 'incorrect'])
        ->assertSessionHasErrors('current_password');
    Notification::assertNothingSent();

    $this->post(route('profile.email.request'), ['email' => 'Next@Example.com', 'current_password' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh()->email)->toBe($user->email)
        ->and($user->fresh()->pending_email)->toBe('next@example.com')
        ->and($user->fresh()->security_stamp)->toBe($user->security_stamp);

    Notification::assertSentOnDemand(EmailChangeNotice::class, function (
        EmailChangeNotice $notice,
        array $channels,
        AnonymousNotifiable $recipient,
    ) use ($user): bool {
        expect($notice->toMail($recipient)->subject)->toBe('Email change requested');

        return $recipient->routes['mail'] === $user->email;
    });

    $this->get(route('profile.edit'))->assertInertia(fn (Assert $page) => $page->where('pendingEmail', 'next@example.com'));
    $this->post(route('logout'));
    Auth::forgetGuards();

    $this->post(route('login.store'), ['email' => 'next@example.com', 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('email confirmation verifies the new address, revokes sessions and keeps only the owners current session', function (bool $keep) {
    $user = User::factory()->unverified()->create();
    $this->actingAs($user)->post(route('profile.email.request'), ['email' => 'new@example.com', 'current_password' => 'password'])
        ->assertSessionHasNoErrors();

    $current = Str::random(40);
    $other = Str::random(40);
    DB::table('sessions')->insert([
        ['id' => $current, 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()],
        ['id' => $other, 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()],
    ]);

    if (! $keep) {
        Auth::forgetGuards();
        session()->flush();
    }

    $response = $this->withCookie(config('session.cookie'), $current)->get(emailConfirmationLink('new@example.com'))
        ->assertRedirect(route($keep ? 'profile.edit' : 'login'))
        ->assertSessionHasNoErrors();

    $updated = $user->fresh();
    expect($updated->email)->toBe('new@example.com')
        ->and($updated->pending_email)->toBeNull()
        ->and($updated->email_verified_at)->not->toBeNull()
        ->and($updated->security_stamp)->not->toBe($user->security_stamp)
        ->and($updated->remember_token)->not->toBe($user->remember_token)
        ->and(DB::table('sessions')->where('user_id', $user->id)->pluck('id')->all())->toBe($keep ? [$current] : []);

    if ($keep) {
        $response->assertSessionHas(EnforceSecurityStamp::KEY, $updated->security_stamp);
        Auth::forgetGuards();
        $this->post(route('login.store'), ['email' => 'new@example.com', 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));
    } else {
        $this->assertGuest();
    }
})->with(['owner' => true, 'guest' => false]);

test('email confirmation rejects tampered, superseded, expired and replayed links', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('profile.email.request'), ['email' => 'first@example.com', 'current_password' => 'password']);
    $first = emailConfirmationLink('first@example.com');
    $this->get($first.'&altered=1')->assertForbidden();

    $this->post(route('profile.email.request'), ['email' => 'second@example.com', 'current_password' => 'password']);
    $second = emailConfirmationLink('second@example.com');
    $this->get($first)->assertSessionHasErrors('email');
    expect($user->fresh()->pending_email)->toBe('second@example.com');

    $this->travel(61)->minutes();
    $this->get($second)->assertForbidden();
    expect($user->fresh()->email)->toBe($user->email);
    $this->travelBack();

    $this->get($second)->assertSessionHasNoErrors();
    $this->actingAs($user->fresh())->get($second)->assertSessionHasErrors('email');
});

test('email changes reject a case-insensitive conflict at request and clear a conflict discovered at confirmation', function () {
    $user = User::factory()->create();
    User::factory()->create(['email' => 'Taken@example.com']);

    $this->actingAs($user)->post(route('profile.email.request'), ['email' => 'taken@example.com', 'current_password' => 'password'])
        ->assertSessionHasErrors('email');
    Notification::assertNothingSent();

    $this->post(route('profile.email.request'), ['email' => 'available@example.com', 'current_password' => 'password'])
        ->assertSessionHasNoErrors();
    User::factory()->create(['email' => 'Available@example.com']);

    $this->get(emailConfirmationLink('available@example.com'))
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors('email');

    expect($user->fresh()->pending_email)->toBeNull()
        ->and($user->fresh()->email)->toBe($user->email)
        ->and($user->fresh()->security_stamp)->toBe($user->security_stamp);
});
