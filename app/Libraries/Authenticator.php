<?php

namespace App\Libraries;

use App\Models\DeviceModel;
use App\Models\LicenseModel;
use App\Models\UserModel;
use Config\Auth;

/**
 * Checks a sign-in step by step: password, active account, license, device.
 *
 * Every step returns [AuthResult, message].
 */
class Authenticator
{
    private const LEVEL_ADMIN = 1;

    private readonly Auth $config;
    private readonly UserModel $users;
    private readonly DeviceModel $devices;
    private readonly LicenseModel $licenses;

    public function __construct()
    {
        $this->config   = config(Auth::class);
        $this->users    = model(UserModel::class);
        $this->devices  = model(DeviceModel::class);
        $this->licenses = model(LicenseModel::class);
    }

    /**
     * @return array{AuthResult, string}
     */
    public function attempt(string $email, string $password, string $ip, string $userAgent): array
    {
        $user = $this->users->findByEmail($email);

        if ($user === null) {
            return [AuthResult::Error, lang('Auth.noUser')];
        }

        if ($this->config->limitAttempts && $this->isFuture($user->user_locked_until)) {
            return $this->blocked($user->user_locked_until);
        }

        if (! $this->verifyPassword($user, $password)) {
            return $this->wrongPassword($user);
        }

        if ($this->config->checkActive && ! empty($user->user_token)) {
            return [AuthResult::Error, lang('Auth.notVerified')];
        }

        return $this->checkLicense($user) ?? $this->checkDevice($user, $ip, $userAgent) ?? $this->login($user, $ip);
    }

    /**
     * Registers the new device if the code sent by e-mail is correct.
     *
     * @return array{AuthResult, string}
     */
    public function confirmDevice(string $code, string $ip, string $userAgent): array
    {
        $pending = session('auth_pending');
        $user    = $pending === null ? null : $this->users->find($pending['user_id']);

        if ($user === null || ! $this->isFuture($user->user_ip_code_expires)) {
            session()->remove('auth_pending');

            return [AuthResult::Error, lang('Auth.codeExpired')];
        }

        if (! password_verify($code, (string) $user->user_ip_code)) {
            // The code becomes useless after too many wrong entries.
            if (++$pending['tries'] >= $this->config->maxAttempts) {
                $this->users->update($user->user_id, ['user_ip_code' => null, 'user_ip_code_expires' => null]);
                session()->remove('auth_pending');

                return [AuthResult::Error, lang('Auth.codeExpired')];
            }

            session()->set('auth_pending', $pending);

            return [AuthResult::Error, lang('Auth.badCode')];
        }

        $this->registerDevice($user, $ip, $userAgent);

        return $this->login($user, $ip);
    }

    private function verifyPassword(object $user, string $password): bool
    {
        $hash = $user->user_password;

        // Passwords of the CodeIgniter 3 version were stored as md5(base64). They are upgraded on the first sign-in.
        $isLegacy = preg_match('/^[a-f0-9]{32}$/', $hash) === 1;
        $isValid  = $isLegacy
            ? hash_equals($hash, md5(base64_encode($password)))
            : password_verify($password, $hash);

        if ($isValid && ($isLegacy || password_needs_rehash($hash, PASSWORD_DEFAULT))) {
            $this->users->update($user->user_id, ['user_password' => password_hash($password, PASSWORD_DEFAULT)]);
        }

        return $isValid;
    }

    /**
     * @return array{AuthResult, string}
     */
    private function wrongPassword(object $user): array
    {
        if (! $this->config->limitAttempts) {
            return [AuthResult::Error, lang('Auth.wrongPassword')];
        }

        // A lock that has ended starts a new round.
        $attempts = ($user->user_locked_until === null ? (int) $user->user_attempts : 0) + 1;
        $isLocked = $attempts >= $this->config->maxAttempts;
        $until    = $isLocked ? $this->minutesLater($this->config->lockMinutes) : null;

        $this->users->update($user->user_id, ['user_attempts' => $attempts, 'user_locked_until' => $until]);

        return $isLocked
            ? $this->blocked($until)
            : [AuthResult::Error, lang('Auth.attemptsLeft', [$this->config->maxAttempts - $attempts])];
    }

    /**
     * @return array{AuthResult, string}
     */
    private function blocked(string $until): array
    {
        session()->set('auth_locked_until', strtotime($until));

        return [AuthResult::Blocked, lang('Auth.blocked', [$this->config->maxAttempts, $this->config->lockMinutes])];
    }

    /**
     * @return array{AuthResult, string}|null
     */
    private function checkLicense(object $user): ?array
    {
        if (! $this->config->checkLicense || (int) $user->user_level === self::LEVEL_ADMIN) {
            return null;
        }

        $license = $this->licenses->latestOf((int) $user->user_id);

        // The license is still valid on its last day.
        if ($license !== null && $license->license_end_date >= date('Y-m-d')) {
            return null;
        }

        $isDemo = $license !== null && (int) $license->license_type === LicenseModel::TYPE_DEMO;

        return [AuthResult::Error, lang($isDemo ? 'Auth.demoExpired' : 'Auth.licenseExpired')];
    }

    /**
     * @return array{AuthResult, string}|null
     */
    private function checkDevice(object $user, string $ip, string $userAgent): ?array
    {
        if (! $this->config->checkDevice) {
            return null;
        }

        $addresses = $this->devices->addressesOf((int) $user->user_id);

        if (in_array($ip, $addresses, true)) {
            return null;
        }

        // The first device is registered automatically.
        if ($addresses === []) {
            $this->registerDevice($user, $ip, $userAgent);

            return null;
        }

        if (count($addresses) >= $this->config->maxDevices) {
            return [AuthResult::Error, lang('Auth.deviceLimit')];
        }

        return $this->sendCode($user);
    }

    /**
     * @return array{AuthResult, string}
     */
    private function sendCode(object $user): array
    {
        $code = '';

        for ($i = 0; $i < $this->config->codeLength; $i++) {
            $code .= random_int(0, 9);
        }

        $email = service('email');
        $email->setTo($user->user_email);
        $email->setSubject(lang('Auth.mailSubject'));
        $email->setMailType('html');
        $email->setMessage(view('emails/device_code', ['name' => $user->user_name, 'code' => $code]));

        if (! $email->send()) {
            return [AuthResult::Error, lang('Auth.mailFailed')];
        }

        $expires = $this->minutesLater($this->config->codeMinutes);

        $this->users->update($user->user_id, [
            'user_ip_code'         => password_hash($code, PASSWORD_DEFAULT),
            'user_ip_code_expires' => $expires,
        ]);
        session()->set('auth_pending', ['user_id' => $user->user_id, 'expires' => strtotime($expires), 'tries' => 0]);

        return [AuthResult::CodeRequired, lang('Auth.newDevice')];
    }

    private function registerDevice(object $user, string $ip, string $userAgent): void
    {
        $this->devices->insert([
            'user_device_user_id'    => $user->user_id,
            'user_device_ip_address' => $ip,
            'user_device_log'        => $userAgent,
        ]);
    }

    /**
     * @return array{AuthResult, string}
     */
    private function login(object $user, string $ip): array
    {
        $this->users->update($user->user_id, [
            'user_last_ip'         => $ip,
            'user_last_login'      => date('Y-m-d H:i:s'),
            'user_attempts'        => 0,
            'user_locked_until'    => null,
            'user_ip_code'         => null,
            'user_ip_code_expires' => null,
        ]);

        $license = $this->licenses->latestOf((int) $user->user_id);

        session()->remove(['auth_pending', 'auth_locked_until']);
        session()->regenerate(true);
        session()->set('user', [
            'user_id'            => (int) $user->user_id,
            'user_level'         => (int) $user->user_level,
            'user_email'         => $user->user_email,
            'user_name'          => $user->user_name,
            'user_surname'       => $user->user_surname,
            'license_type'       => $license === null ? null : (int) $license->license_type,
            'license_start_date' => $license?->license_start_date,
            'license_end_date'   => $license?->license_end_date,
        ]);

        return [AuthResult::Success, lang('Auth.loggedIn')];
    }

    private function isFuture(?string $date): bool
    {
        return $date !== null && strtotime($date) > time();
    }

    private function minutesLater(int $minutes): string
    {
        return date('Y-m-d H:i:s', time() + $minutes * 60);
    }
}
