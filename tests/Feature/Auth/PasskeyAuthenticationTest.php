<?php

declare(strict_types=1);

use App\Enums\Identity\UserStatus;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Laravel\Passkeys\Actions\VerifyPasskey;
use Laravel\Passkeys\Passkey;
use ParagonIE\ConstantTime\Base64UrlSafe;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialRequestOptions;

test('passkey authentication routes sign in only active accounts', function (UserStatus $status) {
    $user = User::factory()->create();
    $user->forceFill(['status' => $status])->save();
    $credentialId = Base64UrlSafe::encodeUnpadded('test-passkey');
    $passkey = Passkey::unguarded(fn () => $user->passkeys()->create([
        'name' => 'Test passkey',
        'credential_id' => $credentialId,
        'credential' => [],
    ]));
    Event::fake([Login::class]);

    $options = $this->getJson(route('passkey.login-options'))
        ->assertOk()
        ->assertSessionHas('passkey.verification_options')
        ->json('options');
    $challenge = Base64UrlSafe::decodeNoPadding($options['challenge']);

    $this->mock(VerifyPasskey::class)
        ->shouldReceive('__invoke')
        ->once()
        ->withArgs(fn (PublicKeyCredential $credential, PublicKeyCredentialRequestOptions $requestOptions): bool => $credential->rawId === 'test-passkey' && $requestOptions->challenge === $challenge)
        ->andReturn($passkey);

    // The request still deserializes a WebAuthn assertion and consumes the real
    // session challenge. The signature is a placeholder for the mocked verifier.
    $response = $this->postJson(route('passkey.login'), [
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

    if ($status === UserStatus::Active) {
        $response->assertOk()->assertJsonPath('redirect', route('dashboard'));
        $this->assertAuthenticatedAs($user);
        Event::assertDispatched(Login::class);

        return;
    }

    $response->assertUnprocessable()->assertJsonValidationErrors('credential');
    $this->assertGuest();
    Event::assertNotDispatched(Login::class);
})->with(UserStatus::cases());
