<?php

namespace Tests\Feature;

use App\Models\DonationTransaction;
use App\Models\OperatingSupportTransaction;
use App\Models\Organization;
use App\Models\PlatformFinancialLedger;
use App\Models\PlatformSetting;
use App\Models\Tabung;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

class PaymentChargesTest extends TestCase
{
    use RefreshDatabase;

    private Tabung $tabung;

    private object $stripe;

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Storage::fake('public');
        $this->seed(DemoSeeder::class);
        config(['services.stripe.secret' => 'sk_test_fake', 'services.stripe.webhook_secret' => 'whsec_fake']);

        $this->tabung = Tabung::where('tabung_name', 'Tabung Baik Pulih')->firstOrFail();

        // Stands in for Stripe and remembers what was sent.
        $this->stripe = new class implements ClientInterface
        {
            public array $sent = [];

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $this->sent = $params;
                $body = json_encode(['id' => 'cs_test_1', 'object' => 'checkout.session', 'url' => 'https://checkout.stripe.test/1']);

                return [$body, 200, []];
            }
        };
        ApiRequestor::setHttpClient($this->stripe);
    }

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(null);
        parent::tearDown();
    }

    private function pay(array $data = []): DonationTransaction
    {
        $this->actingAs(User::where('email', 'aisyah@demo.test')->first())
            ->post(route('donor.stripe.checkout', Organization::first()), $data + [
                'tabung_id' => $this->tabung->tabung_id, 'slot_quantity' => 5,
            ])->assertRedirect('https://checkout.stripe.test/1');

        return DonationTransaction::latest('transaction_id')->first();
    }

    private function webhook(DonationTransaction $donation, int $cents)
    {
        $payload = json_encode(['id' => 'evt_1', 'object' => 'event', 'type' => 'checkout.session.completed', 'data' => ['object' => [
            'id' => 'cs_test_1', 'object' => 'checkout.session', 'payment_status' => 'paid',
            'amount_total' => $cents, 'currency' => 'myr',
            'metadata' => ['transaction_id' => (string) $donation->transaction_id, 'transaction_reference' => $donation->transaction_reference],
        ]]]);
        $time = time();
        $signature = "t={$time},v1=" . hash_hmac('sha256', "{$time}.{$payload}", 'whsec_fake');

        return $this->call('POST', '/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'], $payload);
    }

    public function test_each_charge_goes_to_the_right_place(): void
    {
        $this->tabung->update(['operating_cost_rate' => 5]);
        $before = (float) $this->tabung->fresh()->available_balance;
        $donation = $this->pay(['support_amount' => 2]);

        $lines = $this->stripe->sent['line_items'];
        $this->assertSame([5000, 250, 200], array_map(fn ($l) => $l['price_data']['unit_amount'] * $l['quantity'], $lines));

        $this->webhook($donation, 5450)->assertOk();
        $this->webhook($donation, 5450)->assertOk(); // Stripe may send it twice.

        $donation->refresh();
        $this->assertSame('Successful', $donation->payment_status);
        $this->assertCount(5, $donation->slots);
        $this->assertEquals($before + 50, (float) $this->tabung->fresh()->available_balance);
        $this->assertEquals(2, OperatingSupportTransaction::sum('amount'));
        $this->assertSame(1, OperatingSupportTransaction::count());
        $this->assertSame(1, PlatformFinancialLedger::count());

        $this->get(route('donor.donation-details', $donation->transaction_id))->assertOk()->assertSee('54.50');
        $this->actingAs(User::where('role', 'Admin')->first());
        $this->get('/admin/donations')->assertOk()->assertSee('2.50 operating cost');
        $this->get('/admin/operating-support')->assertOk()->assertSee('RM 2.00');
        $this->get('/admin/operating-support/ledger?entry_type=Credit')->assertOk()->assertSee('Optional tip');
        $this->get('/admin/organizations/' . $this->tabung->organization_id)->assertOk()->assertSee('RM 2.50 collected');
    }

    public function test_plain_donation_has_one_line(): void
    {
        $donation = $this->pay();
        $this->assertCount(1, $this->stripe->sent['line_items']);
        $this->webhook($donation, 5000)->assertOk();
        $this->assertSame(0, OperatingSupportTransaction::count());
    }

    public function test_wrong_amount_is_not_credited(): void
    {
        $this->tabung->update(['operating_cost_rate' => 10]);
        $donation = $this->pay();
        $this->webhook($donation, 5000)->assertStatus(500);
        $this->assertNull($donation->fresh()->paid_at);
    }

    public function test_donor_cannot_change_the_rate_and_tip_can_be_off(): void
    {
        $this->tabung->update(['operating_cost_rate' => 7.5]);
        PlatformSetting::create(['direct_support_enabled' => false]);
        $donation = $this->pay(['support_amount' => 5, 'operating_cost_rate' => 0, 'slot_quantity' => 1]);

        $this->assertEquals(0.75, $donation->operating_cost_amount);
        $this->assertEquals(0, $donation->support_amount);
        $this->get(route('donor.donate.create', Organization::first()))->assertOk()->assertDontSee('name="support_amount"', false);
    }

    public function test_negative_tip_is_refused(): void
    {
        $this->actingAs(User::where('email', 'aisyah@demo.test')->first())
            ->post(route('donor.stripe.checkout', Organization::first()), ['tabung_id' => $this->tabung->tabung_id, 'slot_quantity' => 1, 'support_amount' => -5])
            ->assertSessionHasErrors('support_amount');
    }

    public function test_organization_sets_the_rate_from_0_to_10(): void
    {
        Sanctum::actingAs(User::where('email', 'masjid@demo.test')->first());
        $url = "/api/organization/tabungs/{$this->tabung->tabung_id}";

        $this->putJson($url, ['tabung_name' => 'X', 'operating_cost_rate' => 11])->assertUnprocessable();
        $this->putJson($url, ['tabung_name' => 'X', 'operating_cost_rate' => -1])->assertUnprocessable();
        $this->putJson($url, ['tabung_name' => 'X', 'operating_cost_rate' => 10])->assertOk()->assertJsonPath('data.operating_cost_rate', '10.00');
        // An older app that does not send the rate must not reset it.
        $this->putJson($url, ['tabung_name' => 'X'])->assertOk()->assertJsonPath('data.operating_cost_rate', '10.00');
        $this->getJson('/api/organization/tabungs')->assertOk()->assertJsonStructure(['data' => ['*' => ['operating_cost_rate', 'operating_cost_collected']]]);
    }

    public function test_admin_can_save_the_tip_setting(): void
    {
        $this->actingAs(User::where('role', 'Admin')->first())
            ->put(route('admin.operating-support.settings.update'), ['direct_support_enabled' => 0])
            ->assertSessionHasNoErrors();
        $this->assertFalse(PlatformSetting::supportTipEnabled());
    }
}
