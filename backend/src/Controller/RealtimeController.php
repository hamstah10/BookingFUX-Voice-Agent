<?php
namespace App\Controller;
use App\Service\RealtimeConfig;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
final class RealtimeController
{
    #[Route('/api/realtime/config', methods: ['GET'])]
    public function config(RealtimeConfig $realtime): JsonResponse { return new JsonResponse(['model'=>$realtime->model(),'provider'=>'openai','mode'=>getenv('OPENAI_API_KEY') ? 'configured' : 'test','supported_languages'=>RealtimeConfig::SUPPORTED_LANGUAGES,'audio_recording'=>'disabled_by_default']); }
}
