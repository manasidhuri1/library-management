<?php
namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Exception;
use App\Services\ApiResponseService;
use Illuminate\Support\Facades\Log;


Class AuthService

{
    protected ApiResponseService $apiResponseService;
    
    public function __construct(ApiResponseService $apiResponseService)
    {
        $this->apiResponseService =$apiResponseService;

    }

    public function login($request)
    {
        try{

            if (!Auth::attempt($request->only('email', 'password'))) {
                Log::warning('Failed login attempt', ['email' => $request->email, 'ip' => $request->ip()]);
                return $this->apiResponseService->errorResponse("Invalid credentials", null, 401);
            }

            $user = Auth::user();


            //create sanctum token
            $token = $user->createToken('user-token')->plainTextToken;

            Log::info('User logged in', ['user_id' => $user->id, 'email' => $user->email]);

            return $this->apiResponseService->successResponse("Login successful", [
                'user_email' => $user->email,
                'user_name' => $user->name,
                'user_role' => $user->role,
                'token' => $token,
            ]);


        }catch(Exception $e){
            Log::error('Login error', [
                'email' => $request->email,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->apiResponseService->errorResponse(
                "An error occurred during login: " ,
                null,
                500
            );
        }

    }


    public function logout()
    {
        try{
            $user = Auth::user();
            
            if (!$user)
            {
                return $this->apiResponseService->notFoundResponse("User not found");
            }

            $token = $user->currentAccessToken();
            Log::info('Logout requested', [
                'user_id' => $user->id,
                'token_id' => $token ? $token->id : 'null',
                'token_class' => $token ? get_class($token) : 'null'
            ]);

            if ($token) {
                $token->delete();
                Log::info('Token deleted');
            } else {
                Log::warning('No current access token found to delete');
            }
            
            return $this->apiResponseService->successResponse("Logged out successfully");

        }catch(Exception $e)
        {
                Log::error('Logout failed: ' . $e->getMessage(), [
                'user_id' => Auth::id(),
                'trace' => $e->getTraceAsString()
            ]);

             return $this->apiResponseService->errorResponse(
                "An error occurred during logout",
                null,
                500
            );
        }
        
    }


    

}