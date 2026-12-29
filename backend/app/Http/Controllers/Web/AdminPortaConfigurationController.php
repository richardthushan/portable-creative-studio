<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Porta\OpenAiAccessVerifier;
use Illuminate\Http\JsonResponse;

class AdminPortaConfigurationController extends Controller
{
    public function verifyOpenAi(OpenAiAccessVerifier $verifier): JsonResponse
    {
        $result = $verifier->verify();

        return response()->json($result, $result['verified'] ? 200 : 503);
    }
}
