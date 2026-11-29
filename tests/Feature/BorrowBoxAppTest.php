<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Payment;
use App\Models\User;
use App\Models\WithdrawalRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BorrowBoxAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_loads_successfully(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('BorrowBox.');
    }

    public function test_user_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Sadia Test',
            'email' => 'sadia@university.edu',
            'student_id' => '2026-90001',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect(route('onboarding'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'sadia@university.edu',
            'is_verified' => false,
        ]);
        $this->assertDatabaseHas('payments', [
            'user_id' => auth()->id(),
            'purpose' => 'registration',
            'amount' => 1000,
            'status' => 'pending',
        ]);
    }

    public function test_registration_validation_fails(): void
    {
        $response = $this->post('/register', [
            'name' => 'Sadia Test',
            'email' => 'sadia@university.edu',
            'student_id' => '2026-90001',
            'password' => 'Password123!',
            'password_confirmation' => 'WrongPassword!',
        ]);

        $response->assertSessionHasErrors(['password']);
        $this->assertGuest();
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'student@university.edu',
            'password' => 'secretPassword123',
        ]);

        $loginResponse = $this->post('/login', [
            'email' => 'student@university.edu',
            'password' => 'secretPassword123',
        ]);

        $loginResponse->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);

        $logoutResponse = $this->post('/logout');
        $logoutResponse->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_user_can_submit_registration_payment(): void
    {
        $user = User::factory()->unverifiedStudent()->create();

        $response = $this->actingAs($user)->post('/payment/submit', [
            'sender_number' => '01712345678',
            'transaction_id' => 'BBTXN12345',
        ]);

        $response->assertRedirect(route('onboarding'));
        $this->assertDatabaseHas('payments', [
            'user_id' => $user->id,
            'sender_number' => '01712345678',
            'transaction_id' => 'BBTXN12345',
            'status' => 'pending',
        ]);
    }

    public function test_admin_can_view_payments_and_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.payments'))
            ->assertStatus(200)
            ->assertSee('Registration Payments');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertSee('Pending Registration Payments');
    }

    public function test_admin_can_approve_registration_payment(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->unverifiedStudent()->create();

        $payment = Payment::create([
            'user_id' => $student->id,
            'purpose' => 'registration',
            'amount' => 1000,
            'sender_number' => '01712345678',
            'transaction_id' => 'BBTXN54321',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)
            ->post(route('admin.payments.approve', $payment));

        $response->assertRedirect(route('admin.payments'));
        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'successful',
            'verified_by' => $admin->id,
        ]);
        $this->assertTrue($student->fresh()->isVerified());
    }

    public function test_user_can_create_item_and_earns_coins(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/items', [
            'item_name' => 'Casio FX-991EX Calculator',
            'description' => 'Scientific calculator in good working condition.',
            'category' => 'Calculators',
            'condition' => 'Good',
            'owner_name' => $user->name,
        ]);

        $response->assertRedirect(route('items.index'));
        $this->assertDatabaseHas('items', [
            'item_name' => 'Casio FX-991EX Calculator',
            'user_id' => $user->id,
            'reward_coins' => 100,
            'is_available' => true,
        ]);
        $this->assertDatabaseHas('coin_wallets', [
            'user_id' => $user->id,
            'balance' => 100,
        ]);
        $this->assertDatabaseHas('coin_transactions', [
            'user_id' => $user->id,
            'amount' => 100,
            'type' => 'credit',
        ]);
    }

    public function test_search_and_category_filter(): void
    {
        Item::create([
            'item_name' => 'Data Structures Book',
            'description' => 'Great textbook for algorithms class.',
            'category' => 'Books',
            'condition' => 'Good',
            'owner_name' => 'Afrin',
            'reward_coins' => 100,
            'is_available' => true,
        ]);

        Item::create([
            'item_name' => 'USB-C Adapter',
            'description' => 'HDMI and USB adapter for laptops.',
            'category' => 'Electronics',
            'condition' => 'New',
            'owner_name' => 'Maliha',
            'reward_coins' => 100,
            'is_available' => true,
        ]);

        $responseCat = $this->get('/?category=Books');
        $responseCat->assertStatus(200);
        $responseCat->assertSee('Data Structures Book');
        $responseCat->assertDontSee('USB-C Adapter');

        $responseSearch = $this->get('/?search=Adapter');
        $responseSearch->assertStatus(200);
        $responseSearch->assertSee('USB-C Adapter');
        $responseSearch->assertDontSee('Data Structures Book');
    }

    public function test_withdrawal_requests_support_approved_status(): void
    {
        $user = User::factory()->create();

        $withdrawal = WithdrawalRequest::create([
            'user_id' => $user->id,
            'coins' => 3000,
            'amount' => 300,
            'payment_method' => 'bkash',
            'payment_number' => '01712345678',
            'account_name' => $user->name,
            'status' => 'approved',
        ]);

        $this->assertDatabaseHas('withdrawal_requests', [
            'id' => $withdrawal->id,
            'status' => 'approved',
        ]);
    }
}
