<?php
namespace App\Service;

final class RealtimeConfig
{
    public const SUPPORTED_MODELS = ['gpt-realtime-2.1', 'gpt-realtime-2.1-mini'];
    public const SUPPORTED_LANGUAGES = ['de','en','pl','tr','ro','bg','ru','uk','fr','ar','it','pt'];
    public function model(): string
    {
        $model = (string) ($_ENV['OPENAI_REALTIME_MODEL'] ?? 'gpt-realtime-2.1');
        if (!in_array($model, self::SUPPORTED_MODELS, true)) throw new \RuntimeException('Unsupported realtime model.');
        return $model;
    }
}
