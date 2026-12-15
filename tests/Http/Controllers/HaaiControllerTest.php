<?php

namespace Biigle\Tests\Modules\AuthHaai\Http\Controllers;

use Biigle\Modules\AuthHaai\HelmholtzId;
use Biigle\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Session;
use TestCase;

class HaaiControllerTest extends TestCase
{
    public function testRedirect()
    {
        $this->get('auth/haai/redirect')
            ->assertRedirectContains('https://login.helmholtz.de');
    }

    public function testCallbackNewUser()
    {
        config(['biigle.user_registration' => true]);
        $user = new SocialiteUser;
        $user->setToken('mytoken');
        Socialite::shouldReceive('driver->user')->andReturn($user);

        $this->get('auth/haai/callback')
            ->assertSessionHas('haai-token', 'mytoken')
            ->assertSessionHas('haai-affiliation', '')
            ->assertRedirectToRoute('haai-register-form');
    }

    public function testCallbackNewUserAffiliation()
    {
        config(['biigle.user_registration' => true]);
        $user = new SocialiteUser;
        $user->setToken('mytoken');
        $user->map(['email' => 'joe@GEOMAR.de']);
        Socialite::shouldReceive('driver->user')->andReturn($user);

        $this->get('auth/haai/callback')
            ->assertSessionHas('haai-affiliation', 'GEOMAR')
            ->assertRedirectToRoute('haai-register-form');
    }

    public function testCallbackNewUserAffiliationSubdomain()
    {
        config(['biigle.user_registration' => true]);
        $user = new SocialiteUser;
        $user->setToken('mytoken');
        $user->map(['email' => 'joe@student.kit.edu']);
        Socialite::shouldReceive('driver->user')->andReturn($user);

        $this->get('auth/haai/callback')
            ->assertSessionHas('haai-affiliation', 'KIT');
    }

    public function testCallbackNewUserAffiliationUnknown()
    {
        config(['biigle.user_registration' => true]);
        $user = new SocialiteUser;
        $user->setToken('mytoken');
        $user->map(['email' => 'joe@example.org']);
        Socialite::shouldReceive('driver->user')->andReturn($user);

        $this->get('auth/haai/callback')
            ->assertSessionHas('haai-affiliation', '');
    }

    public function testCallbackNewUserRegistrationDisabled()
    {
        config(['biigle.user_registration' => false]);
        $user = new SocialiteUser;
        $user->setToken('mytoken');
        Socialite::shouldReceive('driver->user')->andReturn($user);

        $this->get('auth/haai/callback')
            ->assertInvalid([
                'haai-id' => 'The user does not exist and new registrations are disabled.',
            ])
            ->assertRedirectToRoute('login');
    }

    public function testCallbackNewUserRegistrationDisabledUserExists()
    {
        User::factory()->create(['email' => 'joe@example.com']);
        config(['biigle.user_registration' => false]);
        $user = new SocialiteUser;
        $user->email = 'joe@example.com';
        $user->setToken('mytoken');
        Socialite::shouldReceive('driver->user')->andReturn($user);

        $this->get('auth/haai/callback')
            ->assertInvalid([
                'haai-id' => 'The email has already been taken. You can connect your existing account to Helmholtz AAI in the account authorization settings.',
            ])
            ->assertRedirectToRoute('login');
    }

    public function testCallbackExistingUser()
    {
        $id = HelmholtzId::factory()->create();
        $user = new SocialiteUser;
        $user->map(['id' => $id->id]);
        Socialite::shouldReceive('driver->user')->andReturn($user);

        $this->get('auth/haai/callback')->assertRedirectToRoute('home');
        $this->assertAuthenticatedAs($id->user);
    }

    public function testCallbackConnectWithUser()
    {

        $user = new SocialiteUser;
        $user->map(['id' => 'myspecialid']);
        Socialite::shouldReceive('driver->user')->andReturn($user);

        $user = User::factory()->create();
        $this->be($user);
        $this->get('auth/haai/callback')->assertRedirectToRoute('settings-authentication');
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(HelmholtzId::where('user_id', $user->id)->where('id', 'myspecialid')->exists());
    }

    public function testCallbackConnectConflictingIDExists()
    {
        $id = HelmholtzId::factory()->create();
        $user = new SocialiteUser;
        $user->map(['id' => $id->id]);
        Socialite::shouldReceive('driver->user')->andReturn($user);

        $user = User::factory()->create();
        $this->be($user);
        $this->get('auth/haai/callback')
            ->assertInvalid(['haai-id'])
            ->assertRedirectToRoute('settings-authentication');
        $this->assertAuthenticatedAs($user);
    }

    public function testCallbackConnectAlreadyConnected()
    {
        $id = HelmholtzId::factory()->create();
        $user = new SocialiteUser;
        $user->map(['id' => $id->id]);
        Socialite::shouldReceive('driver->user')->andReturn($user);

        $this->be($id->user);
        $this->get('auth/haai/callback')->assertRedirectToRoute('settings-authentication');
        $this->assertAuthenticatedAs($id->user);
    }

    public function testInvalidStateExceptionDuringLogin()
    {
        config(['biigle.user_registration' => true]);
        Socialite::shouldReceive('driver->user')->andThrow(InvalidStateException::class);

        $this->get('auth/haai/callback')
            ->assertInvalid(['haai-id'])
            ->assertRedirectToRoute('login');
    }

    public function testInvalidStateExceptionDuringConnect()
    {
        config(['biigle.user_registration' => true]);
        Socialite::shouldReceive('driver->user')->andThrow(InvalidStateException::class);

        $user = User::factory()->create();
        $this->be($user);
        $this->get('auth/haai/callback')
            ->assertInvalid(['haai-id'])
            ->assertRedirectToRoute('settings-authentication');
    }
}
