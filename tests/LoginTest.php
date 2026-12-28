<?php

namespace Tests;

use App\Database\Seeds\DemoSeeder;
use App\Libraries\Authenticator;
use App\Libraries\AuthResult;
use CodeIgniter\Config\Factories;
use CodeIgniter\Email\Email;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Auth;
use Config\Services;

final class LoginTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $seed      = DemoSeeder::class;
    private string $mail = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->mockSession();
    }

    private function login(string $password = '123', string $ip = '10.0.0.1', string $email = 'user@test.com'): AuthResult
    {
        return (new Authenticator())->attempt($email, $password, $ip, 'Test Browser')[0];
    }

    private function fakeMail(bool $isSent = true): void
    {
        $email = $this->createStub(Email::class);
        $email->method('send')->willReturn($isSent);
        $email->method('setMessage')->willReturnCallback(function (string $body) use ($email) {
            $this->mail = $body;

            return $email;
        });
        Services::injectMock('email', $email);
    }

    private function sentCode(): string
    {
        preg_match('/>(\d{10})</', $this->mail, $match);

        return $match[1];
    }

    private function updateUser(array $data): void
    {
        $this->db->table('users')->where('user_email', 'user@test.com')->update($data);
    }

    private function setConfig(string $name, mixed $value): void
    {
        $config          = new Auth();
        $config->{$name} = $value;
        Factories::injectMock('config', Auth::class, $config);
    }

    public function testFirstDeviceIsRegisteredAndUserIsLoggedIn(): void
    {
        $this->assertSame(AuthResult::Success, $this->login());
        $this->assertSame('user@test.com', session('user')['user_email']);
        $this->assertArrayNotHasKey('user_password', session('user'));
        $this->seeInDatabase('user_devices', ['user_device_ip_address' => '10.0.0.1']);
        $this->assertSame(AuthResult::Success, $this->login());
        $this->seeNumRecords(1, 'user_devices', []);
    }

    public function testUnknownAndDeletedUsersAreRejected(): void
    {
        $this->assertSame(AuthResult::Error, $this->login(email: 'nobody@test.com'));
        $this->updateUser(['user_is_deleted' => 1]);
        $this->assertSame(AuthResult::Error, $this->login());
    }

    public function testAccountIsLockedAfterTooManyAttempts(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->assertSame(AuthResult::Error, $this->login('wrong'));
        }

        $this->assertSame(AuthResult::Blocked, $this->login('wrong'));
        // Even the right password does not work, also with a new session.
        $this->mockSession();
        $this->assertSame(AuthResult::Blocked, $this->login());

        // A new round starts when the lock ends.
        $this->updateUser(['user_locked_until' => date('Y-m-d H:i:s', time() - 1)]);
        $this->assertSame(AuthResult::Error, $this->login('wrong'));
        $this->assertSame(AuthResult::Success, $this->login());
        $this->seeInDatabase('users', ['user_email' => 'user@test.com', 'user_attempts' => 0]);
    }

    public function testWrongPasswordFailsWhenAttemptsAreNotLimited(): void
    {
        $this->setConfig('limitAttempts', false);

        $this->assertSame(AuthResult::Error, $this->login('wrong'));
        $this->assertNull(session('user'));
    }

    public function testInactiveAccountIsRejected(): void
    {
        $this->updateUser(['user_token' => 'token']);
        $this->assertSame(AuthResult::Error, $this->login());

        $this->setConfig('checkActive', false);
        $this->assertSame(AuthResult::Success, $this->login());
    }

    public function testLicenseIsValidUntilTheEndOfItsLastDay(): void
    {
        $license = $this->db->table('license');

        $license->set('license_end_date', date('Y-m-d'))->where('license_id', 1)->update();
        $this->assertSame(AuthResult::Success, $this->login());

        $license->set('license_end_date', date('Y-m-d', strtotime('-1 day')))->where('license_id', 1)->update();
        $this->assertSame(AuthResult::Error, $this->login());

        $this->assertSame(AuthResult::Success, $this->login(email: 'admin@test.com'));
    }

    public function testNewDeviceNeedsTheCode(): void
    {
        $this->fakeMail();
        $this->login();
        $this->mockSession();

        $this->assertSame(AuthResult::CodeRequired, $this->login(ip: '10.0.0.2'));
        $this->assertNull(session('user'));

        $auth = new Authenticator();
        $this->assertSame(AuthResult::Error, $auth->confirmDevice('0', '10.0.0.2', 'Test')[0]);
        $this->assertSame(AuthResult::Success, $auth->confirmDevice($this->sentCode(), '10.0.0.2', 'Test')[0]);
        $this->assertSame('user@test.com', session('user')['user_email']);

        // Two devices are registered now, a third one is not allowed.
        $this->assertSame(AuthResult::Error, $this->login(ip: '10.0.0.3'));
    }

    public function testCodeOnlyWorksInTheSessionThatAskedForIt(): void
    {
        $this->fakeMail();
        $this->login();
        $this->login(ip: '10.0.0.2');
        $this->mockSession();

        $this->assertSame(AuthResult::Error, (new Authenticator())->confirmDevice($this->sentCode(), '10.0.0.2', 'Test')[0]);
    }

    public function testCodeExpiresAndIsCancelledAfterTooManyTries(): void
    {
        $this->fakeMail();
        $this->login();
        $auth = new Authenticator();

        $this->login(ip: '10.0.0.2');
        $this->updateUser(['user_ip_code_expires' => date('Y-m-d H:i:s', time() - 1)]);
        $this->assertSame(AuthResult::Error, $auth->confirmDevice($this->sentCode(), '10.0.0.2', 'Test')[0]);

        $this->login(ip: '10.0.0.2');

        for ($i = 0; $i < 5; $i++) {
            $auth->confirmDevice('0', '10.0.0.2', 'Test');
        }

        $this->assertSame(AuthResult::Error, $auth->confirmDevice($this->sentCode(), '10.0.0.2', 'Test')[0]);
    }

    public function testFailedMailIsReported(): void
    {
        $this->fakeMail(false);
        $this->login();

        $this->assertSame(AuthResult::Error, $this->login(ip: '10.0.0.2'));
        $this->assertNull(session('auth_pending'));
    }

    public function testPasswordsOfTheOldVersionAreUpgraded(): void
    {
        $this->updateUser(['user_password' => md5(base64_encode('123'))]);

        $this->assertSame(AuthResult::Error, $this->login('wrong'));
        $this->assertSame(AuthResult::Success, $this->login());

        $hash = $this->grabFromDatabase('users', 'user_password', ['user_email' => 'user@test.com']);
        $this->assertTrue(password_verify('123', $hash));
        $this->assertSame(AuthResult::Success, $this->login());
    }

    public function testPages(): void
    {
        $this->get('/')->assertRedirectTo('login');
        $this->get('login/code')->assertRedirectTo('login');
        $this->get('login/block')->assertRedirectTo('login');
        $this->get('login')->assertSee('Welcome Back!');
        $this->get('docs')->assertSee('Important files');

        $this->login();
        $this->withSession(['user' => session('user')])->get('/')->assertSee('user@test.com');
        $this->withSession(['auth_locked_until' => time() + 60])->get('login')->assertRedirectTo('login/block');
        $this->withSession(['auth_pending' => ['expires' => time() + 60]])->get('login/code')->assertSee('Enter Security Code');
    }

    public function testBothLanguagesHaveTheSameKeys(): void
    {
        $this->assertSame(
            array_keys(require APPPATH . 'Language/en/Auth.php'),
            array_keys(require APPPATH . 'Language/tr/Auth.php'),
        );
    }
}
