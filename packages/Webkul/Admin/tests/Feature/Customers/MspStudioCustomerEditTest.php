<?php

use MSP\AdminTheme\Providers\AdminThemeServiceProvider;
use Webkul\Customer\Models\Customer;
use Webkul\Customer\Models\CustomerAddress;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

use function Pest\Laravel\get;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

/**
 * Switches the studio admin theme on for this test.
 */
function mspCustomerEditStudio(): void
{
    config(['msp-admin-theme.theme' => 'studio']);

    AdminThemeServiceProvider::useStudioViews();
}

it('is only there with the studio theme', function () {
    $this->loginAsAdmin();

    get(route('admin.msp_studio.customers.edit', Customer::factory()->create()->id))->assertNotFound();
});

it('shows the contact form, addresses and notes, and is linked from the customers list', function () {
    mspCustomerEditStudio();
    $this->loginAsAdmin();

    $customer = Customer::factory()->create(['first_name' => 'Aiman', 'phone' => '+60123456789']);

    CustomerAddress::factory()->create(['customer_id' => $customer->id, 'address' => '12 Jalan Test', 'default_address' => 1]);

    $html = get(route('admin.msp_studio.customers.edit', $customer->id))->assertOk()->getContent();

    expect($html)->toContain('data-msp-customer-edit="'.$customer->id.'"')
        ->toContain('action="'.route('admin.customers.customers.update', $customer->id).'"')
        ->toContain('value="+60123456789"')
        ->toContain('12 Jalan Test')
        ->toContain('action="'.route('admin.customer.note.store', $customer->id).'"');

    expect(get(route('admin.seller_workspace.customers'))->getContent())
        ->toContain('href="'.route('admin.msp_studio.customers.edit', $customer->id).'"');
});

it('saves through the existing update route and blocks the customer', function () {
    mspCustomerEditStudio();
    $this->loginAsAdmin();

    $customer = Customer::factory()->create(['status' => 1]);

    putJson(route('admin.customers.customers.update', $customer->id), [
        'first_name' => 'Aiman',
        'last_name' => 'Rahman',
        'gender' => 'Male',
        'email' => $customer->email,
        'phone' => '012-345 6789',
        'customer_group_id' => $customer->customer_group_id,
        'status' => 0,
    ])->assertOk();

    expect($customer->fresh()->status)->toBe(0)
        ->and($customer->fresh()->first_name)->toBe('Aiman');

    expect(get(route('admin.msp_studio.customers.edit', $customer->id))->getContent())
        ->not->toContain('name="status" value="1" checked');
});

it('refuses a phone number that is not a mobile number', function () {
    mspCustomerEditStudio();
    $this->loginAsAdmin();

    $customer = Customer::factory()->create();

    putJson(route('admin.customers.customers.update', $customer->id), [
        'first_name' => 'Aiman',
        'last_name' => 'Rahman',
        'gender' => 'Male',
        'email' => $customer->email,
        'phone' => 'not-a-phone',
    ])->assertUnprocessable()->assertJsonValidationErrors('phone');
});

it('adds a staff note and shows it on the page', function () {
    mspCustomerEditStudio();
    $this->loginAsAdmin();

    $customer = Customer::factory()->create();

    postJson(route('admin.customer.note.store', $customer->id), ['note' => 'Prefers plain packaging.'])->assertRedirect();

    expect(get(route('admin.msp_studio.customers.edit', $customer->id))->getContent())->toContain('Prefers plain packaging.');
});

it('shows the form read-only to a role that may view but not edit customers', function () {
    mspCustomerEditStudio();

    $role = Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['customers', 'customers.customers']]);

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $role->id]));

    $customer = Customer::factory()->create();

    $html = get(route('admin.msp_studio.customers.edit', $customer->id))->assertOk()->getContent();

    expect($html)->toContain('name="first_name" value="'.$customer->first_name.'" required maxlength="255" disabled')
        ->not->toContain('action="'.route('admin.customer.note.store', $customer->id).'"');

    putJson(route('admin.customers.customers.update', $customer->id), ['first_name' => 'X'])->assertUnauthorized();
});

it('refuses the page to a role without customer access', function () {
    mspCustomerEditStudio();

    $role = Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['sales', 'sales.workspace']]);

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $role->id]));

    get(route('admin.msp_studio.customers.edit', Customer::factory()->create()->id))->assertUnauthorized();
});
