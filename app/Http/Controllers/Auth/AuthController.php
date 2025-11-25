<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\Request;
use App\Services\Auth\AuthService;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Controllers\Controller;


class AuthController extends Controller
{
    protected AuthService $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function login(LoginRequest $request)
    {
        return $this->authService->login($request);

    }

    public function logout()
    {
        return $this->authService->logout();
    }

    public function verifyEmail(Request $request)
    {
        return $this->authService->verifyEmail($request);
    }

}
