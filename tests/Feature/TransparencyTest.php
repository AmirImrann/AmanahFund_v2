<?php

namespace Tests\Feature;

use App\Models\DonationSlotAllocation;
use App\Models\DonationTransaction;
use App\Models\FundRequest;
use App\Models\Organization;
use App\Models\Proof;
use App\Models\Tabung;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TransparencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DemoSeeder::class);
    }

    private function user(string $name): User
    {
        return User::where('email', "{$name}@demo.test")->firstOrFail();
    }

    private function fund(string $title): FundRequest
    {
        return FundRequest::where('title', $title)->firstOrFail();
    }

    public function test_organization_page_lists_its_tabungs(): void
    {
        $tabung = Tabung::where('tabung_name', 'Tabung Baik Pulih')->first();
        $organization = Organization::first();

        $this->get(route('donor.organizations.show', $organization))
            ->assertOk()->assertSee('Tabung Makanan Asnaf')->assertSee('Tabung Baik Pulih')
            ->assertSee('tabung_id=' . $tabung->tabung_id);

        $this->actingAs($this->user('aisyah'))
            ->get(route('donor.donate.create', ['organization' => $organization, 'tabung_id' => $tabung->tabung_id]))
            ->assertOk()->assertSee('show_name');
    }

    public function test_fund_page_shows_slot_ids_and_respects_anonymous(): void
    {
        $fund = $this->fund('Food packs for 10 families');
        $slots = $fund->allocation->slotAllocations;
        $this->assertCount(20, $slots);

        // 20 of 30 slots: with 12 and 18 from each donor, both must appear.
        $response = $this->get(route('funds.show', $fund))->assertOk()
            ->assertSee('Aisyah Demo')->assertSee('Anonymous')->assertDontSee('Hakim Demo');

        foreach ($slots as $item) {
            $response->assertSee($item->donationSlot->code);
        }
    }

    public function test_pending_fund_is_not_public(): void
    {
        $this->get(route('funds.show', $this->fund('Roof repair deposit')))->assertNotFound();
    }

    public function test_donor_sees_only_own_slots_and_the_proof(): void
    {
        $fund = $this->fund('Food packs for 10 families');
        $aisyah = $this->user('aisyah');
        $response = $this->actingAs($aisyah)->get(route('donor.view-proofs'))
            ->assertOk()->assertSee('Food packs ready for collection.')->assertSee('File unchanged since upload');

        foreach ($fund->allocation->slotAllocations as $item) {
            $other = $item->donationSlot->transaction->user_id !== $aisyah->user_id;
            if ($other) {
                $response->assertDontSee($item->donationSlot->code);
            }
        }
    }

    public function test_changed_proof_file_is_detected(): void
    {
        Storage::disk('public')->put(Proof::first()->image_proof, 'edited');

        $this->get(route('funds.show', $this->fund('Food packs for 10 families')))
            ->assertSee('File changed or missing');
    }

    public function test_donor_can_change_only_own_name_visibility(): void
    {
        $donation = DonationTransaction::where('user_id', $this->user('hakim')->user_id)->first();
        $url = route('donor.donations.visibility', $donation->transaction_id);

        $this->actingAs($this->user('aisyah'))->patch($url, ['show_name' => 1])->assertNotFound();
        $this->assertTrue($donation->fresh()->is_anonymous);

        $this->actingAs($this->user('hakim'))->patch($url, ['show_name' => 1])->assertRedirect();
        $this->assertFalse($donation->fresh()->is_anonymous);
    }

    public function test_admin_approves_and_allocates_random_slots(): void
    {
        $fund = $this->fund('Roof repair deposit');
        $this->actingAs($this->user('admin'));

        $this->post(route('admin.fund-requests.approve', $fund), ['amount_approved' => 45])
            ->assertSessionHasErrors('amount_approved');
        $this->post(route('admin.fund-requests.approve', $fund), ['amount_approved' => 30])->assertSessionHasNoErrors();
        $this->post(route('admin.fund-requests.allocate', $fund))->assertSessionHasNoErrors();

        $this->assertCount(3, $fund->fresh()->allocation->slotAllocations);
        $this->assertSame(DonationSlotAllocation::count(), DonationSlotAllocation::distinct()->count('slot_id'));
        $this->assertEquals(20, $fund->tabung->fresh()->available_balance);
    }

    public function test_proof_upload_rules(): void
    {
        Sanctum::actingAs($this->user('masjid'));
        $photo = UploadedFile::fake()->image('proof.jpg', 300, 200);
        $send = fn ($fund) => $this->postJson('/api/proofs', [
            'fund_request_id' => $fund->fund_request_id, 'image_proof' => $photo, 'description' => 'Rice delivered',
        ]);

        $send($this->fund('Roof repair deposit'))->assertForbidden();
        $send($this->fund('Rice supply for December'))->assertCreated();
        $send($this->fund('Food packs for 10 families'))->assertUnprocessable();

        $this->getJson('/api/approved-requests')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/fund-requests')->assertOk()->assertJsonPath('data.0.proofs_count', 0);
    }

    public static function pages(): array
    {
        return [
            ['aisyah', '/dashboard'], ['aisyah', '/my-donations'], ['aisyah', '/my-donations/{donation}'],
            ['aisyah', '/donor/view-proofs'], ['aisyah', '/profile'], ['aisyah', '/donation/stripe/success'],
            ['masjid', '/dashboard'], ['masjid', '/profile'], ['admin', '/profile'],
            ['admin', '/admin/dashboard'], ['admin', '/admin/organizations'], ['admin', '/admin/organizations/{organization}'],
            ['admin', '/admin/tabungs'], ['admin', '/admin/tabungs/{tabung}'], ['admin', '/admin/fund-requests'],
            ['admin', '/admin/fund-requests/{released}'], ['admin', '/admin/fund-requests/{pending}'], ['admin', '/admin/donations?search=Demo&status=Successful'],
            ['admin', '/admin/reports'], ['admin', '/admin/reports?type=fund-requests'],
            ['admin', '/admin/reports?type=allocations'], ['admin', '/admin/reports?type=utilization'],
            ['admin', '/admin/reports/export?type=donations'], ['admin', '/admin/organization-applications'],
            ['admin', '/admin/operating-support'], ['admin', '/admin/operating-support/transactions'],
            ['admin', '/admin/operating-support/ledger'], ['admin', '/admin/operating-support/settings'],
        ];
    }

    #[DataProvider('pages')]
    public function test_page_opens(string $user, string $url): void
    {
        $url = strtr($url, [
            '{donation}' => DonationTransaction::min('transaction_id'),
            '{organization}' => Organization::min('organization_id'),
            '{tabung}' => Tabung::min('tabung_id'),
            '{released}' => FundRequest::min('fund_request_id'),
            '{pending}' => FundRequest::max('fund_request_id'),
        ]);

        $this->actingAs($this->user($user))->get($url)->assertOk();
    }

    public function test_donor_cannot_open_admin_pages(): void
    {
        $this->actingAs($this->user('aisyah'))->get('/admin/reports')->assertForbidden();
        $this->get('/admin/donations')->assertForbidden();
    }

    public function test_donor_with_donations_keeps_account_and_can_save_profile(): void
    {
        $donor = $this->user('aisyah');
        $this->actingAs($donor)->patch('/profile', ['name' => 'Aisyah', 'email' => $donor->email, 'phone' => '012'])
            ->assertSessionHasNoErrors();
        $this->delete('/profile', ['password' => 'password'])->assertSessionHas('error');
        $this->assertNotNull($donor->fresh());
    }
}
