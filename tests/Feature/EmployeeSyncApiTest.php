<?php

use App\Models\Department;
use App\Models\Employee;
use App\Models\Farm;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.employee_sync.api_key' => 'test-secret-key']);
});

test('a valid bearer token returns every employee as JSON', function () {
    $farm = Farm::factory()->create(['name' => 'BFC']);
    $department = Department::factory()->create(['name' => 'Poultry']);
    $employee = Employee::factory()->create([
        'employee_no' => 'EMP-00123',
        'name' => 'DELA CRUZ, JUAN',
        'position' => 'Farm Helper',
        'farm_id' => $farm->id,
        'department_id' => $department->id,
    ]);

    $this->withHeader('Authorization', 'Bearer test-secret-key')
        ->getJson('/api/v1/employees')
        ->assertOk()
        ->assertJson(['employees' => [[
            'employee_no' => 'EMP-00123',
            'name' => 'DELA CRUZ, JUAN',
            'position' => 'Farm Helper',
            'farm' => 'BFC',
            'department' => 'Poultry',
            'status' => 'active',
        ]]]);
});

test('a soft-deleted employee is included with status separated, not filtered out', function () {
    $employee = Employee::factory()->create();
    $employee->delete();

    $response = $this->withHeader('Authorization', 'Bearer test-secret-key')
        ->getJson('/api/v1/employees')
        ->assertOk();

    expect($response->json('employees.0.status'))->toBe('separated');
});

test('a missing bearer token is rejected with 401', function () {
    Employee::factory()->create();

    $this->getJson('/api/v1/employees')->assertStatus(401);
});

test('a wrong bearer token is rejected with 401', function () {
    Employee::factory()->create();

    $this->withHeader('Authorization', 'Bearer not-the-real-key')
        ->getJson('/api/v1/employees')
        ->assertStatus(401);
});

test('an unconfigured key (blank in .env) rejects every request, even one sending nothing', function () {
    config(['services.employee_sync.api_key' => '']);
    Employee::factory()->create();

    $this->getJson('/api/v1/employees')->assertStatus(401);
    $this->withHeader('Authorization', 'Bearer ')
        ->getJson('/api/v1/employees')
        ->assertStatus(401);
});

test('no session or CSRF is required — this is a stateless machine endpoint', function () {
    // Deliberately NOT actingAs() any user — proves this route sits outside
    // the web/session guard entirely, auth is the bearer token alone.
    Employee::factory()->create();

    $this->withHeader('Authorization', 'Bearer test-secret-key')
        ->getJson('/api/v1/employees')
        ->assertOk();
});
