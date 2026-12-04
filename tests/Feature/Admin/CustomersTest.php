<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Customers\RelationManagers\AddressesRelationManager;
use App\Filament\Resources\Customers\RelationManagers\OrdersRelationManager;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Address;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CustomersTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_find_customer_and_open_their_profile(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create([
            'name' => 'خریدار نمونه',
            'mobile' => '09121234567',
            'email' => 'customer@example.com',
            'remember_token' => 'private-token',
        ]);
        $newCustomer = User::create(['mobile' => '09351234567']);

        $this->actingAs($admin);

        $this->get('/admin/customers')->assertOk()->assertSee(__('customers.plural'));
        Livewire::test(ListCustomers::class)
            ->assertCanSeeTableRecords([$customer, $newCustomer])
            ->assertCanNotSeeTableRecords([$admin])
            ->searchTable('۰۹۱۲۱۲۳۴۵۶۷')
            ->assertCanSeeTableRecords([$customer])
            ->assertCanNotSeeTableRecords([$newCustomer]);

        $this->get("/admin/customers/{$customer->id}")->assertOk()
            ->assertSee('خریدار نمونه')
            ->assertSee('۰۹۱۲۱۲۳۴۵۶۷')
            ->assertSee('customer@example.com')
            ->assertSee(__('customers.orders'))
            ->assertSee(__('customers.addresses'))
            ->assertDontSee('private-token');
        $this->get("/admin/customers/{$newCustomer->id}")->assertOk()
            ->assertSee(__('customers.missing'));
        $this->get("/admin/customers/{$admin->id}")->assertNotFound();
    }

    public function test_customer_profile_only_shows_its_own_orders_and_addresses(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer, 'user')->create();
        $otherOrder = Order::factory()->create();
        $address = Address::factory()->for($customer, 'user')->create();
        $otherAddress = Address::factory()->create();

        Livewire::test(OrdersRelationManager::class, ['ownerRecord' => $customer, 'pageClass' => ViewCustomer::class])
            ->assertCanSeeTableRecords([$order])
            ->assertCanNotSeeTableRecords([$otherOrder])
            ->assertSee(OrderResource::getUrl('edit', ['record' => $order]))
            ->assertTableActionDoesNotExist('delete');

        Livewire::test(AddressesRelationManager::class, ['ownerRecord' => $customer, 'pageClass' => ViewCustomer::class])
            ->assertCanSeeTableRecords([$address])
            ->assertCanNotSeeTableRecords([$otherAddress])
            ->assertTableActionDoesNotExist('edit');
    }

    public function test_customers_cannot_open_admin_customer_pages(): void
    {
        $customer = User::factory()->create();

        $this->get('/admin/customers')->assertRedirect('/admin/login');
        $this->actingAs($customer);
        $this->get('/admin/customers')->assertForbidden();
        $this->get("/admin/customers/{$customer->id}")->assertForbidden();
    }
}
