<?php

namespace Tests\Feature;

use App\Models\FundRequest;
use App\Models\Organization;
use App\Models\OrganizationSuspension;
use App\Models\Proof;
use App\Models\ProofReport;
use App\Models\Tabung;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SuspensionTest extends TestCase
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

    private function organization(): Organization
    {
        return Organization::firstOrFail();
    }

    private function suspend(int $days = 7): OrganizationSuspension
    {
        $this->actingAs($this->user('admin'))->post(route('admin.proofs.review', Proof::first()), [
            'decision' => 'Suspicious', 'note' => 'Photo looks edited', 'days' => $days,
        ])->assertSessionHasNoErrors();

        return OrganizationSuspension::active()->firstOrFail();
    }

    private function appeal()
    {
        Sanctum::actingAs($this->user('masjid'));

        return $this->postJson('/api/organization/suspension/appeal', [
            'message' => 'Gambar ini asli, kami ambil semula.',
            'photo' => UploadedFile::fake()->image('baru.jpg', random_int(50, 900), random_int(50, 900)),
        ]);
    }

    public function test_verify_and_retake_do_not_ban(): void
    {
        $proof = Proof::first();
        $this->actingAs($this->user('admin'));

        $this->post(route('admin.proofs.review', $proof), ['decision' => 'Verified'])->assertSessionHasNoErrors();
        $this->post(route('admin.proofs.review', $proof), ['decision' => 'Retake'])->assertSessionHasErrors('note');
        $this->post(route('admin.proofs.review', $proof), ['decision' => 'Retake', 'note' => 'Too blurry'])->assertSessionHasNoErrors();

        $this->assertSame('Active', $this->organization()->status);
        Sanctum::actingAs($this->user('masjid'));
        $this->getJson('/api/fund-requests')->assertJsonFragment(['review_status' => 'Retake', 'review_note' => 'Too blurry']);
    }

    public function test_ban_length_is_limited(): void
    {
        $this->actingAs($this->user('admin'))->post(route('admin.proofs.review', Proof::first()), [
            'decision' => 'Suspicious', 'note' => 'Photo looks edited', 'days' => 99,
        ])->assertSessionHasErrors('days');
        $this->assertSame(0, OrganizationSuspension::count());
    }

    public function test_ban_blocks_money_but_keeps_records_visible(): void
    {
        $this->suspend();
        $organization = $this->organization();
        $pending = FundRequest::where('approval_status', 'Pending')->first();

        $this->post(route('admin.fund-requests.approve', $pending), ['amount_approved' => 10])->assertSessionHasErrors('amount_approved');
        $pending->update(['approval_status' => 'Approved', 'amount_approved' => 10]);
        $this->post(route('admin.fund-requests.allocate', $pending))->assertSessionHasErrors('allocation');

        $page = route('donor.organizations.show', $organization);
        $this->actingAs($this->user('aisyah'));
        $this->get($page)->assertOk()->assertSee('under review')->assertDontSee('Donate to this Tabung')->assertDontSee('Photo looks edited');
        $this->get(route('donor.donate.create', $organization))->assertRedirect($page);
        $this->post(route('donor.stripe.checkout', $organization), ['tabung_id' => Tabung::first()->tabung_id, 'slot_quantity' => 1])->assertRedirect($page);
        $this->get(route('funds.show', Proof::first()->fundRequest))->assertOk()->assertSee('Under investigation');
        $this->get('/')->assertOk()->assertSee($organization->organization_name);

        Sanctum::actingAs($this->user('masjid'));
        $rice = FundRequest::where('title', 'Rice supply for December')->first();
        $this->postJson('/api/proofs', ['fund_request_id' => $rice->fund_request_id, 'description' => 'x', 'image_proof' => UploadedFile::fake()->image('a.jpg')])->assertForbidden();
        $this->postJson('/api/organization/tabungs', ['tabung_name' => 'Baru'])->assertClientError();
        $this->getJson('/api/organization/suspension')->assertOk()->assertJsonPath('data.reason', 'Photo looks edited');
        $this->postJson('/api/login', ['email' => 'masjid@demo.test', 'password' => 'password'])->assertOk();
    }

    public function test_accepted_appeal_lifts_ban_and_replaces_photo(): void
    {
        $suspension = $this->suspend();
        $old = $suspension->proof;
        $this->appeal()->assertCreated();
        $this->appeal()->assertUnprocessable();

        $this->actingAs($this->user('admin'), 'web')->get(route('admin.suspensions.show', $suspension))->assertOk()->assertSee('Gambar ini asli');
        $this->post(route('admin.suspensions.appeal', $suspension), ['answer' => 'Accepted', 'response' => 'New photo is clear'])->assertSessionHasNoErrors();

        $this->assertSame('Active', $this->organization()->status);
        $this->assertSame('Replaced', $old->fresh()->review_status);
        $this->assertSame('Verified', $old->fundRequest->latestProof->review_status);
        $this->assertTrue($old->fundRequest->latestProof->isUnchanged());
        $this->assertSame(0, $this->organization()->offenceCount());
    }

    public function test_rejected_appeal_keeps_ban_then_deactivate(): void
    {
        $suspension = $this->suspend();
        $this->appeal()->assertCreated();
        $this->actingAs($this->user('admin'), 'web');
        $this->post(route('admin.suspensions.appeal', $suspension), ['answer' => 'Rejected', 'response' => 'Still not matching'])->assertSessionHasNoErrors();
        $this->assertSame('Suspended', $this->organization()->status);

        // The old Activate button cannot skip the decision.
        $this->patch(route('admin.organizations.status', $this->organization()))->assertRedirect(route('admin.suspensions.show', $suspension));
        $this->assertSame('Suspended', $this->organization()->status);

        $this->post(route('admin.suspensions.deactivate', $suspension))->assertSessionHasNoErrors();
        $this->assertSame('Inactive', $this->organization()->status);
        $this->postJson('/api/login', ['email' => 'masjid@demo.test', 'password' => 'password'])->assertForbidden();
        $this->post(route('admin.suspensions.lift', $suspension), ['photo_result' => 'Verified'])->assertStatus(422);
    }

        public function test_ban_does_not_lift_itself_and_counts_offences(): void
    {
        $suspension = $this->suspend(3);
        $this->travel(4)->days();
        $this->assertTrue($suspension->fresh()->isOverdue());
        $this->assertSame('Suspended', $this->organization()->status);

        // The idle logout ends the admin's session after 4 days, so log in again.
        $this->flushSession();
        $this->actingAs($this->user('admin'), 'web');
        $this->get(route('admin.suspensions.index'))->assertOk()->assertSee('Decision overdue');

        $this->post(route('admin.suspensions.extend', $suspension), ['days' => 7])->assertSessionHasNoErrors();
        $this->assertFalse($suspension->fresh()->isOverdue());

        $this->post(route('admin.suspensions.lift', $suspension), ['photo_result' => 'Retake'])->assertSessionHasNoErrors();
        $this->assertSame('Active', $this->organization()->status);
        $this->assertSame(1, $this->organization()->offenceCount());
        $this->suspend(10);
        $this->assertSame(2, $this->organization()->offenceCount());
    }

    public function test_reports_from_donor_and_reused_photo(): void
    {
        $proof = Proof::first();
        $this->actingAs($this->user('aisyah'));
        $this->get(route('funds.show', $proof->fundRequest))->assertSee('Report this photo');
        $this->post(route('proofs.report', $proof), ['reason' => 'Gambar dari internet'])->assertSessionHasNoErrors();
        $this->post(route('proofs.report', $proof), ['reason' => 'Gambar dari internet'])->assertRedirect();
        $this->assertSame(1, ProofReport::count());

        Sanctum::actingAs($this->user('masjid'));
        $rice = FundRequest::where('title', 'Rice supply for December')->first();
        $copy = UploadedFile::fake()->createWithContent('copy.jpg', Storage::disk('public')->get($proof->image_proof));
        $this->postJson('/api/proofs', ['fund_request_id' => $rice->fund_request_id, 'description' => 'x', 'image_proof' => $copy])->assertUnprocessable();
        $this->assertSame(2, $proof->openReports()->count());

        $this->actingAs($this->user('admin'), 'web');
        $this->get(route('admin.proofs.index', ['status' => 'Reported']))->assertOk()->assertSee('2 reports');
        $this->get(route('admin.proofs.show', $proof))->assertOk()->assertSee('tried to use this photo again');
        $this->post(route('admin.proofs.review', $proof), ['decision' => 'Verified']);
        $this->assertSame(0, $proof->openReports()->count());
        $this->get('/admin/dashboard')->assertOk()->assertSee('Appeals to answer');
    }

    public function test_only_the_right_roles_can_use_these_pages(): void
    {
        $this->actingAs($this->user('aisyah'))->get('/admin/proofs')->assertForbidden();
        $this->post(route('admin.proofs.review', Proof::first()), ['decision' => 'Verified'])->assertForbidden();
        $this->actingAs($this->user('admin'))->post(route('proofs.report', Proof::first()), ['reason' => 'abcdef'])->assertForbidden();
    }
}
