<?php

namespace App\Http\Controllers\Auth;


use Illuminate\Http\Request;
use App\Http\Requests\Auth\RegisterUserRequest;
use App\Services\Auth\RegisterUserService;
use App\Services\ApiResponseService;
use App\Http\Controllers\Controller;
use Exception;



class RegisterUserController extends Controller
{
    private ApiResponseService $apiResponseService;
    private RegisterUserService $registerUserService;

    public function __construct(
        ApiResponseService $apiResponseService,
        RegisterUserService $registerUserService
    ) 
    {
        $this->apiResponseService = $apiResponseService;
        $this->registerUserService = $registerUserService;
    }

    public function store(RegisterUserRequest $request)
    {
        try {
            $user = $this->registerUserService->register($request->validated());

            return $this->apiResponseService->successResponse(
                message: "User registered successfully. Please login to continue.",
                data: [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'role' => $user->role,
                    ]
                ],
                code: 201
            );

        } catch (Exception $e) {
            return $this->apiResponseService->errorResponse(
                message: "Registration failed. Please try again.",
                data: null,
                code: 500
            );
        }
    }



}

