<?php

declare(strict_types=1);

use App\Actions\Identity\SyncUserRoles;
use App\Enums\Identity\Permission;
use App\Enums\Identity\UserStatus;
use App\Models\Role;
use App\Models\User;
use App\Notifications\Account\EmailChangeNotice;
use App\Tables\Table;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    Artisan::call('identity:sync-authorization');
});

function managingUser(Permission ...$permissions): User
{
    $user = User::factory()->create();
    $role = Role::factory()->create();
    $role->syncPermissions(array_map(fn (Permission $permission): string => $permission->value, $permissions));
    $user->assignRole($role);

    return $user;
}

dataset('user management routes', [
    ['GET', 'index', null],
    ['GET', 'create', Permission::UsersCreate],
    ['POST', 'store', Permission::UsersCreate],
    ['GET', 'show', null],
    ['PATCH', 'update', Permission::UsersUpdate],
    ['PUT', 'roles', Permission::RolesAssign],
    ['POST', 'suspend', Permission::UsersManageStatus],
    ['POST', 'reactivate', Permission::UsersManageStatus],
]);

test('every user management route requires authentication and its permissions', function (string $method, string $route, ?Permission $permission): void {
    $target = User::factory()->create();
    $url = route("identity.users.$route", in_array($route, ['index', 'create', 'store'], true) ? [] : $target);
    $this->call($method, $url)->assertRedirect(route('login'));
    $actor = managingUser(...($permission === null ? [] : [$permission]));
    $this->actingAs($actor)->withSession(['auth.password_confirmed_at' => time()]);
    $this->call($method, $url)->assertForbidden();

    if ($permission !== null) {
        $this->actingAs(managingUser(Permission::UsersView));
        $this->call($method, $url)->assertForbidden();
    }
})->with('user management routes');

test('listing filters, sorts and paginates only public user fields', function (): void {
    $actor = managingUser(Permission::UsersView);
    $role = Role::factory()->create(['name' => 'operators']);
    $target = User::factory()->suspended()->withTwoFactor()->create(['name' => 'A%_ Literal']);
    $target->assignRole($role);
    User::factory()->suspended()->create(['name' => 'Axx Literal'])->assignRole($role);
    User::factory()->suspended()->create(['name' => 'Unrelated']);
    User::factory()->create(['name' => 'Active role holder'])->assignRole($role);
    User::factory()->count(10)->create();
    $this->actingAs($actor);

    $url = route('identity.users.index', [
        'filter' => ['search' => '%_', 'role' => 'operators', 'status' => 'suspended'],
        'sort' => 'name',
        'per_page' => 999,
    ]);

    $this->get($url)->assertOk()->assertInertia(fn (Assert $page): Assert => $page
        ->component('identity/users/Index')
        ->where('can.create', false)
        ->where('users.per_page', 10)
        ->where('users.total', 1)
        ->where('users.data.0', [
            'id' => $target->id,
            'name' => $target->name,
            'email' => $target->email,
            'status' => 'suspended',
            'email_verified' => true,
            'two_factor_enabled' => true,
            'roles' => [['id' => $role->id, 'name' => $role->name]],
            'created_at' => $target->created_at?->toIso8601String(),
        ])->etc());

    $this->get(route('identity.users.index', ['sort' => 'name', 'page' => 2]))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('users.current_page', 2)
            ->where('users.total', 15)
            ->has('users.data', 5)
            ->where('users.prev_page_url', route('identity.users.index', ['sort' => 'name', 'page' => 1]))
            ->etc());

    $this->get(route('identity.users.index', ['filter' => ['status' => 'suspended', 'role' => 'operators'], 'sort' => '-name', 'per_page' => 25]))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('users.per_page', 25)
            ->where('users.total', 2)
            ->where('users.data.0.name', 'Axx Literal')
            ->etc());

    $this->get(route('identity.users.index', ['filter' => ['password' => 'x']]))->assertBadRequest();
    $this->get(route('identity.users.index', ['sort' => 'password']))->assertBadRequest();
    $this->get(route('identity.users.index', ['filter' => ['search' => ['a', 'b']]]))->assertBadRequest();
    $this->get(route('identity.users.index'))->assertOk();
});

test('create and detail require password confirmation and expose delegation options', function (): void {
    $actor = managingUser(Permission::UsersView, Permission::UsersCreate, Permission::RolesAssign);
    $actor->roles()->update(['name' => 'limited-operator']);
    $target = User::factory()->unverified()->create();
    $role = Role::factory()->create(['name' => 'zz-delegable']);
    $administrator = Role::query()->where(Role::ADMINISTRATOR)->sole();
    $url = route('identity.users.show', $target);

    $this->actingAs($actor)->get($url)->assertRedirect(route('password.confirm'));
    $this->get(route('identity.users.create'))->assertRedirect(route('password.confirm'));

    $this->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('identity.users.create'))->assertInertia(fn (Assert $page): Assert => $page
        ->component('identity/users/Create')
        ->where('roles.0', ['id' => $administrator->id, 'name' => $administrator->name, 'assignable' => false])
        ->where('roles.2', ['id' => $role->id, 'name' => $role->name, 'assignable' => true])
        ->etc());

    $this->get($url)->assertInertia(fn (Assert $page): Assert => $page
        ->component('identity/users/Show')
        ->where('user', [
            'id' => $target->id,
            'name' => $target->name,
            'email' => $target->email,
            'status' => 'active',
            'email_verified' => false,
            'two_factor_enabled' => false,
            'roles' => [],
            'created_at' => $target->created_at?->toIso8601String(),
        ])
        ->where('can.assignRoles', true)
        ->where('roles.0', ['id' => $administrator->id, 'name' => $administrator->name, 'assignable' => false])
        ->etc());

    $this->put(route('identity.users.roles', $target), ['roles' => [$administrator->id]])->assertForbidden();
    expect($target->refresh()->roles)->toBeEmpty();
});

test('provisioning verifies canonical email uniqueness and keeps the password out of responses and old input', function (): void {
    Notification::fake();
    $actor = managingUser(Permission::UsersView, Permission::UsersCreate, Permission::RolesAssign);
    $role = Role::factory()->create();
    $this->actingAs($actor);
    $url = route('identity.users.store');
    $password = 'provision-secret';
    $input = [
        'name' => 'Provisioned user',
        'email' => 'New@Example.com',
        'password' => $password,
        'password_confirmation' => $password,
        'roles' => [$role->id],
    ];

    $response = $this->post($url, $input);
    $user = User::query()->where('email', 'new@example.com')->sole();
    $response->assertRedirect(route('identity.users.show', $user))->assertDontSee($password);
    expect($user->status)->toBe(UserStatus::Active)
        ->and($user->email_verified_at)->toBeNull()
        ->and(Hash::check($password, $user->password))->toBeTrue()
        ->and($user->roles->pluck('id')->all())->toBe([$role->id]);
    Notification::assertSentTo($user, VerifyEmail::class);

    $this->post($url, [...$input, 'email' => 'NEW@example.com'])
        ->assertSessionHasErrors('email')
        ->assertSessionMissing('_old_input.password')
        ->assertSessionMissing('_old_input.password_confirmation')
        ->assertDontSee($password);

    $administrator = Role::query()->where(Role::ADMINISTRATOR)->sole();
    $this->post($url, [...$input, 'email' => 'refused@example.com', 'roles' => [$administrator->id]])->assertForbidden();
    $this->assertDatabaseMissing('users', ['email' => 'refused@example.com']);
    Notification::assertCount(1);
});

test('updating email clears verification and pending email and notifies both addresses', function (): void {
    Notification::fake();
    $actor = managingUser(Permission::UsersView, Permission::UsersUpdate);
    $target = User::factory()->create(['pending_email' => 'pending@example.com']);
    $oldEmail = $target->email;
    $url = route('identity.users.update', $target);
    $this->actingAs($actor)->patch($url, ['name' => 'Renamed', 'email' => $oldEmail])->assertRedirect();
    Notification::assertNothingSent();

    User::factory()->create(['email' => 'Duplicate@Example.com']);
    $this->patch($url, ['name' => 'Renamed', 'email' => 'duplicate@example.com'])->assertSessionHasErrors('email');
    expect($target->refresh()->email)->toBe($oldEmail);

    $staleVerificationUser = $target->fresh();
    $this->patch($url, ['name' => 'Renamed', 'email' => 'New@Example.com'])->assertRedirect();
    expect($staleVerificationUser->markEmailAsVerified())->toBeFalse()
        ->and($target->refresh()->email)->toBe('new@example.com')
        ->and($target->email_verified_at)->toBeNull()
        ->and($target->pending_email)->toBeNull();
    Notification::assertSentTo($target, VerifyEmail::class, fn (VerifyEmail $notice, array $channels, User $recipient): bool => $recipient->email === 'new@example.com');
    Notification::assertSentOnDemand(EmailChangeNotice::class, fn (EmailChangeNotice $notice, array $channels, AnonymousNotifiable $recipient): bool => $recipient->routes['mail'] === $oldEmail);
});

test('the last usable administrator cannot lose verification, be suspended or lose the administrator role', function (): void {
    $role = Role::query()->where(Role::ADMINISTRATOR)->sole();
    $admin = User::factory()->create()->assignRole($role);
    User::factory()->unverified()->create()->assignRole($role);
    $actor = managingUser(Permission::UsersView, Permission::UsersUpdate, Permission::UsersManageStatus);
    $this->actingAs($actor)->patch(route('identity.users.update', $admin), ['name' => $admin->name, 'email' => 'new@example.com'])->assertSessionHasErrors('email');
    $this->post(route('identity.users.suspend', $admin))->assertSessionHasErrors('status');
    $this->actingAs($admin)->put(route('identity.users.roles', $admin), ['roles' => []])->assertSessionHasErrors('role');
    expect($role->usableAdministrators()->pluck('users.id')->all())->toBe([$admin->id]);
});

test('suspension revokes sessions and remember credentials and reactivation leaves them revoked', function (): void {
    $actor = managingUser(Permission::UsersView, Permission::UsersManageStatus);
    $target = User::factory()->create();
    $token = $target->remember_token;
    $stamp = $target->security_stamp;
    DB::table('sessions')->insert(['id' => 'target-session', 'user_id' => $target->id, 'payload' => '', 'last_activity' => time()]);

    $this->actingAs($actor)->post(route('identity.users.suspend', $actor))->assertForbidden();
    $this->post(route('identity.users.suspend', $target))->assertRedirect();
    expect($target->refresh()->status)->toBe(UserStatus::Suspended)
        ->and($target->remember_token)->not->toBe($token)
        ->and($target->security_stamp)->not->toBe($stamp);
    $this->assertDatabaseMissing('sessions', ['id' => 'target-session']);
    $revokedStamp = $target->security_stamp;
    $revokedToken = $target->remember_token;

    $this->post(route('identity.users.suspend', $target))->assertSessionHasErrors('status');
    $this->post(route('identity.users.reactivate', $target))->assertRedirect();
    expect($target->refresh()->status)->toBe(UserStatus::Active)
        ->and($target->security_stamp)->toBe($revokedStamp)
        ->and($target->remember_token)->toBe($revokedToken);
    $this->assertDatabaseMissing('sessions', ['id' => 'target-session']);
    $this->post(route('identity.users.reactivate', $target))->assertSessionHasErrors('status');

    $inactive = User::factory()->deactivated()->create();
    $this->post(route('identity.users.reactivate', $inactive))->assertRedirect();
    expect($inactive->refresh()->status)->toBe(UserStatus::Active);
});

test('role sync applies the diff atomically and granted permissions are visible on the next request', function (): void {
    $actor = managingUser(Permission::UsersView, Permission::RolesAssign);
    $target = User::factory()->create();
    $old = Role::factory()->create();
    $new = Role::factory()->create()->givePermissionTo(Permission::UsersView->value);
    $target->assignRole($old);
    $admin = Role::query()->where(Role::ADMINISTRATOR)->sole();
    $url = route('identity.users.roles', $target);

    $this->actingAs($actor)->put($url, ['roles' => [$new->id, $admin->id]])->assertForbidden();
    expect($target->refresh()->roles->pluck('id')->all())->toBe([$old->id]);
    $this->put($url, ['roles' => [$new->id]])->assertRedirect();
    expect($target->refresh()->roles->pluck('id')->all())->toBe([$new->id]);

    Auth::forgetGuards();
    $this->withSession(sessionFor($target))->get(route('identity.users.index'))->assertOk();
});

test('provisioned users can sign in but must verify their email before opening verified pages', function (): void {
    Notification::fake();
    $actor = managingUser(Permission::UsersView, Permission::UsersCreate);
    $this->actingAs($actor)->post(route('identity.users.store'), [
        'name' => 'Provisioned user',
        'email' => 'provisioned@example.com',
        'password' => 'provision-secret',
        'password_confirmation' => 'provision-secret',
        'roles' => [],
    ])->assertRedirect();

    $this->post(route('logout'))->assertRedirect();
    $this->post(route('login.store'), ['email' => 'provisioned@example.com', 'password' => 'provision-secret'])->assertRedirect();
    $this->assertAuthenticatedAs(User::query()->where('email', 'provisioned@example.com')->sole());
    $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
});

test('role sync rejects roles that disappeared after input validation', function (): void {
    $actor = managingUser(Permission::UsersView, Permission::RolesAssign);
    $target = User::factory()->create();

    expect(fn () => resolve(SyncUserRoles::class)->handle($actor, $target, [(string) Str::uuid()]))
        ->toThrow(ValidationException::class)
        ->and($target->refresh()->roles)->toBeEmpty();
});

test('an operator can remove all their own roles in one submission', function (): void {
    $actor = managingUser(Permission::UsersView, Permission::RolesAssign);
    $actor->assignRole(Role::factory()->create());

    $this->actingAs($actor)->put(route('identity.users.roles', $actor), ['roles' => []])->assertRedirect();
    expect($actor->refresh()->roles)->toBeEmpty();
});

test('table search can match a related column while preserving commas and wildcards', function (): void {
    $target = User::factory()->create();
    $target->assignRole(Role::factory()->create(['name' => 'Support, %_']));
    User::factory()->create()->assignRole(Role::factory()->create(['name' => 'Support, xyz']));

    $table = new /** @extends Table<User> */ class extends Table
    {
        protected function query(): Builder
        {
            return User::query();
        }

        protected function allowedFilters(): array
        {
            return [$this->searchFilter('roles.name')];
        }

        protected function allowedSorts(): array
        {
            return ['id'];
        }

        protected function defaultSort(): array
        {
            return ['id'];
        }
    };

    $result = $table->paginate(Request::create('/', 'GET', ['filter' => ['search' => 'Support, %_']]));

    expect($result->total())->toBe(1)
        ->and($result->items()[0]->getKey())->toBe($target->id);
});
