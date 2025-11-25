<?php

namespace App\Services\Auth;

use App\Repositories\Auth\RegisterUserRepository;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Exception;

class RegisterUserService
{

    public function __construct(private RegisterUserRepository $userRepository) 
    {
        $this->userRepository = $userRepository;
    }

    public function register(array $data)
    {
        try {
                $userData = [
                "name" => $data['name'],
                "email" => $data['email'],
                "password" => Hash::make($data['password']),
                "role" => 'user',
            ];

            return $this->userRepository->create($userData);
    

        } catch (Exception $e) {
            Log::error('User registration failed', [
                'email' => $data['email'] ?? 'unknown',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw $e;
        }
    }
          
}
