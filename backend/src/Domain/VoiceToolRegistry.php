<?php

namespace App\Domain;

final class VoiceToolRegistry
{
    /** @return array<string, array{description: string, parameters: array<string, mixed>}> */
    public function definitions(): array
    {
        $string = static fn(string $description): array => ['type'=>'string', 'description'=>$description];
        return [
            'get_business_information' => ['description'=>'Returns tenant business information.', 'parameters'=>['type'=>'object','properties'=>[],'additionalProperties'=>false]],
            'get_opening_hours' => ['description'=>'Returns opening hours for the tenant location.', 'parameters'=>['type'=>'object','properties'=>[],'additionalProperties'=>false]],
            'get_services' => ['description'=>'Returns approved workshop services.', 'parameters'=>['type'=>'object','properties'=>[],'additionalProperties'=>false]],
            'get_service_price' => ['description'=>'Returns an approved service price, never an invented price.', 'parameters'=>['type'=>'object','properties'=>['service'=>$string('Service name')],'required'=>['service'],'additionalProperties'=>false]],
            'search_customer' => ['description'=>'Searches customers within the current tenant.', 'parameters'=>['type'=>'object','properties'=>['phone'=>$string('Phone number'),'name'=>$string('Customer name')],'additionalProperties'=>false]],
            'create_customer' => ['description'=>'Creates a customer within the current tenant.', 'parameters'=>['type'=>'object','properties'=>['name'=>$string('Full name'),'phone'=>$string('Phone number'),'email'=>$string('Email address')],'required'=>['name','phone'],'additionalProperties'=>false]],
            'update_customer' => ['description'=>'Updates an existing tenant customer.', 'parameters'=>['type'=>'object','properties'=>['customer_id'=>$string('Customer ID'),'name'=>$string('Full name'),'phone'=>$string('Phone number'),'email'=>$string('Email address')],'required'=>['customer_id'],'additionalProperties'=>false]],
            'search_vehicle' => ['description'=>'Searches vehicles within the current tenant.', 'parameters'=>['type'=>'object','properties'=>['registration'=>$string('Registration plate'),'vin'=>$string('Vehicle identification number')],'additionalProperties'=>false]],
            'create_vehicle' => ['description'=>'Creates a vehicle within the current tenant.', 'parameters'=>['type'=>'object','properties'=>['customer_id'=>$string('Customer ID'),'registration'=>$string('Registration plate'),'make'=>$string('Make'),'model'=>$string('Model'),'year'=>['type'=>'integer']],'required'=>['customer_id','registration','make','model'],'additionalProperties'=>false]],
            'check_availability' => ['description'=>'Checks available appointment slots.', 'parameters'=>['type'=>'object','properties'=>['service'=>$string('Requested service'),'date'=>$string('ISO date'),'duration_minutes'=>['type'=>'integer','minimum'=>15,'maximum'=>480]],'required'=>['service','date'],'additionalProperties'=>false]],
            'reserve_appointment' => ['description'=>'Reserves one available slot after availability validation.', 'parameters'=>['type'=>'object','properties'=>['customer_id'=>$string('Tenant customer ID'),'vehicle_id'=>$string('Tenant vehicle ID'),'service'=>$string('Service name'),'starts_at'=>$string('ISO start time'),'ends_at'=>$string('ISO end time')],'required'=>['customer_id','service','starts_at','ends_at'],'additionalProperties'=>false]],
            'confirm_appointment' => ['description'=>'Confirms a previously reserved appointment.', 'parameters'=>['type'=>'object','properties'=>['appointment_id'=>$string('Appointment ID')],'required'=>['appointment_id'],'additionalProperties'=>false]],
            'reschedule_appointment' => ['description'=>'Reschedules an appointment after checking availability.', 'parameters'=>['type'=>'object','properties'=>['appointment_id'=>$string('Appointment ID'),'starts_at'=>$string('New ISO start time'),'ends_at'=>$string('New ISO end time')],'required'=>['appointment_id','starts_at','ends_at'],'additionalProperties'=>false]],
            'cancel_appointment' => ['description'=>'Cancels an appointment after identity verification.', 'parameters'=>['type'=>'object','properties'=>['appointment_id'=>$string('Appointment ID'),'reason'=>$string('Cancellation reason')],'required'=>['appointment_id'],'additionalProperties'=>false]],
            'create_callback_request' => ['description'=>'Creates a callback request for the current tenant.', 'parameters'=>['type'=>'object','properties'=>['customer_id'=>$string('Tenant customer ID'),'reason'=>$string('Callback reason')],'required'=>['customer_id','reason'],'additionalProperties'=>false]],
            'transfer_call' => ['description'=>'Transfers the call to an approved destination.', 'parameters'=>['type'=>'object','properties'=>['destination'=>$string('Approved transfer destination')],'required'=>['destination'],'additionalProperties'=>false]],
            'send_sms_confirmation' => ['description'=>'Sends an appointment confirmation only after successful persistence.', 'parameters'=>['type'=>'object','properties'=>['customer_id'=>$string('Customer ID'),'appointment_id'=>$string('Appointment ID')],'required'=>['customer_id','appointment_id'],'additionalProperties'=>false]],
            'send_email_confirmation' => ['description'=>'Sends an appointment confirmation only after successful persistence.', 'parameters'=>['type'=>'object','properties'=>['customer_id'=>$string('Customer ID'),'appointment_id'=>$string('Appointment ID')],'required'=>['customer_id','appointment_id'],'additionalProperties'=>false]],
            'create_service_request' => ['description'=>'Creates a structured service request for staff review.', 'parameters'=>['type'=>'object','properties'=>['customer_id'=>$string('Customer ID'),'vehicle_id'=>$string('Vehicle ID'),'description'=>$string('Issue description')],'required'=>['description'],'additionalProperties'=>false]],
            'create_call_summary' => ['description'=>'Stores a data-minimized structured call summary.', 'parameters'=>['type'=>'object','properties'=>['call_id'=>$string('Call ID'),'summary'=>$string('Summary'),'outcome'=>$string('Call outcome')],'required'=>['call_id','summary','outcome'],'additionalProperties'=>false]],
            'end_call' => ['description'=>'Ends the call and creates a structured summary.', 'parameters'=>['type'=>'object','properties'=>['call_id'=>$string('Call session ID'),'summary'=>$string('Data-minimized call summary'),'outcome'=>$string('Call outcome')],'required'=>['call_id','summary','outcome'],'additionalProperties'=>false]],
        ];
    }

    public function validate(string $tool, array $arguments, string $tenantId): void
    {
        if ($tenantId === '' || !isset($this->definitions()[$tool])) {
            throw new \InvalidArgumentException('Unknown tool or missing tenant context.');
        }
        $schema = $this->definitions()[$tool]['parameters'];
        foreach ($schema['required'] ?? [] as $field) {
            if (!isset($arguments[$field]) || $arguments[$field] === '') {
                throw new \InvalidArgumentException("Missing required field: {$field}");
            }
        }
        foreach ($arguments as $field => $value) if (!array_key_exists($field, $schema['properties'])) throw new \InvalidArgumentException("Unknown field: {$field}");
    }
}
