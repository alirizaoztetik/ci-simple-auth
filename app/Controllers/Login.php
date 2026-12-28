<?php

namespace App\Controllers;

use App\Libraries\Authenticator;
use App\Libraries\AuthResult;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Auth;

class Login extends BaseController
{
    public function index(): RedirectResponse|string
    {
        if (session()->has('user')) {
            return redirect()->to('/');
        }

        return $this->secondsLeft('auth_locked_until') > 0 ? redirect()->to('login/block') : view('login');
    }

    public function attempt(): ResponseInterface
    {
        $rules = [
            'user_email'    => ['rules' => 'required|valid_email', 'errors' => [
                'required'    => lang('Auth.emailRequired'),
                'valid_email' => lang('Auth.emailInvalid'),
            ]],
            'user_password' => ['rules' => 'required|string', 'errors' => ['required' => lang('Auth.passwordRequired')]],
        ];

        if (! $this->validate($rules)) {
            return $this->respond(AuthResult::Error, implode(' ', $this->validator->getErrors()));
        }

        $data = $this->validator->getValidated();

        return $this->respond(...(new Authenticator())->attempt(
            $data['user_email'],
            $data['user_password'],
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString(),
        ));
    }

    /**
     * Asks for the security code sent to the user's e-mail address.
     */
    public function code(): RedirectResponse|string
    {
        $seconds = max(0, (session('auth_pending')['expires'] ?? 0) - time());

        return $seconds === 0
            ? redirect()->to('login')
            : view('code', ['seconds' => $seconds, 'length' => config(Auth::class)->codeLength]);
    }

    public function confirmCode(): ResponseInterface
    {
        $rules = ['user_code' => ['rules' => 'required|string|numeric', 'errors' => [
            'required' => lang('Auth.codeRequired'),
            'numeric'  => lang('Auth.codeInvalid'),
        ]]];

        if (! $this->validate($rules)) {
            return $this->respond(AuthResult::Error, implode(' ', $this->validator->getErrors()));
        }

        return $this->respond(...(new Authenticator())->confirmDevice(
            $this->validator->getValidated()['user_code'],
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString(),
        ));
    }

    /**
     * Shows how long the account stays locked.
     */
    public function block(): RedirectResponse|string
    {
        $seconds = $this->secondsLeft('auth_locked_until');

        return $seconds === 0 ? redirect()->to('login') : view('block', ['seconds' => $seconds]);
    }

    public function logout(): RedirectResponse
    {
        session()->destroy();

        return redirect()->to('login');
    }

    private function secondsLeft(string $key): int
    {
        return max(0, (session($key) ?? 0) - time());
    }

    private function respond(AuthResult $result, string $message): ResponseInterface
    {
        return $this->response->setJSON([
            'type'     => $result->value,
            'message'  => $message,
            'redirect' => match ($result) {
                AuthResult::Success      => site_url('/'),
                AuthResult::Blocked      => site_url('login/block'),
                AuthResult::CodeRequired => site_url('login/code'),
                AuthResult::Error        => null,
            },
        ]);
    }
}
