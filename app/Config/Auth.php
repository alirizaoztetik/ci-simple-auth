<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Settings of the login system. Every value can be changed in .env, e.g. auth.maxDevices = 3
 */
class Auth extends BaseConfig
{
    /** Only verified accounts (user_token is empty) can sign in. */
    public bool $checkActive = true;

    /** Users need a license or demo that has not expired. Admins do not. */
    public bool $checkLicense = true;

    /** A sign-in from a new device needs the code sent by e-mail. */
    public bool $checkDevice = true;

    /** The account is locked for a while after too many wrong passwords. */
    public bool $limitAttempts = true;

    /** Number of wrong passwords or security codes that are allowed. */
    public int $maxAttempts = 5;

    /** How long the account stays locked, in minutes. */
    public int $lockMinutes = 1;

    /** How long the security code is valid, in minutes. */
    public int $codeMinutes = 2;

    /** Number of digits of the security code. */
    public int $codeLength = 10;

    /** Number of devices a user can register. */
    public int $maxDevices = 2;
}
