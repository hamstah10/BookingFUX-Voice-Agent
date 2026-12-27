<?php
namespace App\Tests;
use App\Domain\VoiceToolRegistry;
use PHPUnit\Framework\TestCase;
final class VoiceToolRegistryTest extends TestCase
{
    public function testAllRequiredToolsArePublished(): void
    {
        $tools = (new VoiceToolRegistry())->definitions();
        $required = ['get_business_information','get_opening_hours','get_services','get_service_price','search_customer','create_customer','update_customer','search_vehicle','create_vehicle','check_availability','reserve_appointment','confirm_appointment','reschedule_appointment','cancel_appointment','create_callback_request','create_service_request','transfer_call','send_sms_confirmation','send_email_confirmation','create_call_summary','end_call'];
        self::assertSame([], array_diff($required, array_keys($tools)));
        self::assertCount(count($required), $tools);
    }
    public function testEveryToolHasStrictObjectSchema(): void
    {
        foreach ((new VoiceToolRegistry())->definitions() as $name => $definition) {
            self::assertNotSame('', $definition['description'], $name);
            self::assertSame('object', $definition['parameters']['type'], $name);
            self::assertIsArray($definition['parameters']['properties'], $name);
            self::assertFalse($definition['parameters']['additionalProperties'], $name);
        }
    }
    public function testMissingTenantAndRequiredArgumentsAreRejected(): void
    {
        $registry = new VoiceToolRegistry();
        $this->expectException(\InvalidArgumentException::class);
        $registry->validate('check_availability', [], '');
    }
    public function testUnknownArgumentsAreRejected(): void
    {
        $registry = new VoiceToolRegistry();
        $this->expectExceptionMessage('Unknown field: injected');
        $registry->validate('check_availability', ['service'=>'Inspektion','date'=>'2026-12-26','injected'=>'x'], 'tenant');
    }
}
