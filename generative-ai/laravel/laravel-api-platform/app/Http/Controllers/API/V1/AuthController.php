<?php
namespace App\Http\Controllers\API\V1;
use App\Models\User;
use App\Http\Controllers\ApiController;
use App\Http\Requests\Api\RegisterRequest;
use App\Http\Responses\Api\ApiResponse;
use Illuminate\Support\Facades\DB;
class AuthController extends ApiController
{
    public function register(RegisterRequest $request)
    {
        $result = DB::transaction(function () use ($request) {
            $user = User::create(['name' => $request->name,
                'email' => $request->email,
                'password' => $request->password,
                'company_name' => $request->company_name,
                'website_url' => $request->website_url,
            ]);
            $token = $user->createToken('API Access Token')->accessToken;
            return [
                'token' => $token,
                'user' => [ 'name' => $user->name, 'email' => $user->email, 'company_name' => $user->company_name, 'website_url' => $user->website_url, ]
            ];
        });
        return ApiResponse::success($result, 'User registered successfully', 201);
    }
}
