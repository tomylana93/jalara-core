<?php

declare(strict_types=1);

use App\Auth\BlockedAccount;
use App\Enums\Identity\UserStatus;
use App\Http\Middleware\EnforceSecurityStamp;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use Laravel\Passkeys\Actions\VerifyPasskey;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Passkeys;
use ParagonIE\ConstantTime\Base64UrlSafe;
use Symfony\Component\HttpFoundation\Response;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialRequestOptions;

use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\getJson;
use function Pest\Laravel\mock;
use function Pest\Laravel\postJson;

/** @return TestResponse<Response> */
function attemptPasskeyLogin(User $user): TestResponse
{
    $credentialId = Base64UrlSafe::encodeUnpadded('test-passkey');
    $passkey = createPasskeyFor($user, $credentialId);

    $options = getJson(route('passkey.login-options'))
        ->assertOk()
        ->assertSessionHas('passkey.verification_options')
        ->json('options');
    $challenge = Base64UrlSafe::decodeNoPadding($options['challenge']);

    mock(VerifyPasskey::class)
        ->shouldReceive('__invoke')
        ->once()
        ->withArgs(fn (PublicKeyCredential $credential, PublicKeyCredentialRequestOptions $requestOptions): bool => $credential->rawId === 'test-passkey' && $requestOptions->challenge === $challenge)
        ->andReturn($passkey);

    // The request still deserializes a WebAuthn assertion and consumes the real
    // session challenge. The signature is a placeholder for the mocked verifier.
    return postJson(route('passkey.login'), [
        'credential' => [
            'id' => $credentialId,
            'rawId' => $credentialId,
            'type' => 'public-key',
            'response' => [
                'clientDataJSON' => Base64UrlSafe::encodeUnpadded(json_encode([
                    'type' => 'webauthn.get',
                    'challenge' => $options['challenge'],
                    'origin' => config('app.url'),
                ], JSON_THROW_ON_ERROR)),
                'authenticatorData' => Base64UrlSafe::encodeUnpadded(hash('sha256', $options['rpId'], true)."\x05".pack('N', 1)),
                'signature' => Base64UrlSafe::encodeUnpadded('test-signature'),
            ],
        ],
    ])->assertSessionMissing('passkey.verification_options');
}

test('an active account signs in with a passkey', function () {
    $user = User::factory()->create();
    attemptPasskeyLogin($user)
        ->assertOk()
        ->assertSessionHas(EnforceSecurityStamp::KEY, $user->security_stamp)
        ->assertJsonPath('redirect', route('dashboard'));

    assertAuthenticatedAs($user);
});

test('a non-active account receives a credential error when signing in with a passkey', function (UserStatus $status) {
    $user = User::factory()->state(['status' => $status])->create();
    Event::fake([Login::class]);

    attemptPasskeyLogin($user)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['credential' => BlockedAccount::MESSAGE]);

    assertGuest();
    Event::assertNotDispatched(Login::class);
})->with('non-active statuses');

test('passkey login rejects an account outside the application user model', function () {
    $passkey = new Passkey;
    $passkey->setRelation('user', mock(PasskeyUser::class));

    expect(Passkeys::allowsLogin(Request::create('/'), $passkey))->toBeFalse();
});
