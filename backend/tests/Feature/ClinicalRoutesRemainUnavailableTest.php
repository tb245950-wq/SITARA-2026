<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

final class ClinicalRoutesRemainUnavailableTest extends TestCase
{
    public function test_patient_linked_clinical_api_is_unavailable_until_domain_contracts_are_approved(): void
    {
        $routes = [
            ['GET', '/api/clinical-templates'],
            ['GET', '/api/clinical-documents'],
            ['POST', '/api/clinical-documents'],
            ['GET', '/api/clinical-documents/1'],
            ['PATCH', '/api/clinical-documents/1'],
            ['GET', '/api/clinical-documents/1/versions'],
            ['POST', '/api/clinical-documents/1/sign'],
            ['POST', '/api/clinical-documents/1/amend'],
        ];

        foreach ($routes as [$method, $path]) {
            $this->json($method, $path)->assertNotFound();
        }

        $syntheticActor = new User;
        $syntheticActor->forceFill(['id' => 9001, 'email' => 'synthetic-clinical-actor@example.invalid', 'is_active' => true]);
        $this->actingAs($syntheticActor);
        foreach ($routes as [$method, $path]) {
            $this->json($method, $path)->assertNotFound();
        }
    }
}
