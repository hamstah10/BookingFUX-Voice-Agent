<?php
namespace App\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class TelephonyStatusController
{
    #[Route('/api/telephony/status', methods: ['GET'])]
    public function status(): JsonResponse
    {
        $provider=(string)(getenv('SIP_PROVIDER') ?: 'test');
        return new JsonResponse(['provider'=>$provider,'mode'=>$provider==='test'?'test':'configured','connected'=>$provider!=='test' && (bool)getenv('SIP_GATEWAY_URL'),'recording'=>'disabled_by_default']);
    }
}
