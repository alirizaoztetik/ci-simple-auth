<?php

namespace App\Libraries;

/**
 * Outcome of a sign-in step.
 */
enum AuthResult: string
{
    case Success = 'success';
    case Error   = 'error';
    /** The account is locked for a while. */
    case Blocked = 'block';
    /** The security code sent by e-mail is needed. */
    case CodeRequired = 'warning';
}
