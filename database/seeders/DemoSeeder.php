<?php

namespace Database\Seeders;

use App\Models\DonationSlot;
use App\Models\DonationTransaction;
use App\Models\FundAllocation;
use App\Models\FundRequest;
use App\Models\Organization;
use App\Models\Proof;
use App\Models\Tabung;
use App\Models\TabungLedgerEntry;
use App\Models\User;
use App\Services\RandomDonationSlotAllocator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Sample data for demonstrations and testing. Every password is "password".
 * Run on an empty database: php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        abort_if(app()->isProduction(), 403, 'Demo data cannot be added to production.');

        if (User::where('email', 'admin@demo.test')->exists()) {
            $this->command?->warn('Demo data already exists.');

            return;
        }

        $user = fn ($name, $email, $role) => User::create([
            'name' => $name, 'email' => $email, 'password' => 'password',
            'role' => $role, 'status_acc' => true,
        ]);

        $admin = $user('Demo Admin', 'admin@demo.test', 'Admin');
        $aisyah = $user('Aisyah Demo', 'aisyah@demo.test', 'Donor');
        $hakim = $user('Hakim Demo', 'hakim@demo.test', 'Donor');
        $owner = $user('Masjid Contoh', 'masjid@demo.test', 'Organization');

        $organization = Organization::create([
            'user_id' => $owner->user_id, 'organization_name' => 'Masjid Contoh',
            'registration_no' => 'DEMO-001', 'organization_type' => 'Mosque',
            'address' => 'Kuantan, Pahang', 'description' => 'Sample organization for demonstrating AmanahFund.',
            'status' => 'Active',
        ]);

        [$food, $repair] = array_map(fn ($row) => Tabung::create([
            'organization_id' => $organization->organization_id, 'tabung_name' => $row[0],
            'description' => $row[1], 'target_amount' => $row[2], 'status' => 'Active',
        ]), [
            ['Tabung Makanan Asnaf', 'Monthly food packs for families in need.', 1000],
            ['Tabung Baik Pulih', 'Repairs to the prayer hall roof.', 5000],
        ]);

        $this->donate($aisyah, $food, 12, false);
        $this->donate($hakim, $food, 18, true);
        $this->donate($aisyah, $repair, 5, true);

        $released = $this->request($organization, $food, $admin, 'Food packs for 10 families', 200);
        $this->allocate($released);
        $this->proof($released, $owner);

        $this->allocate($this->request($organization, $food, $admin, 'Rice supply for December', 50));

        FundRequest::create([
            'organization_id' => $organization->organization_id, 'tabung_id' => $repair->tabung_id,
            'user_id' => $owner->user_id, 'category_id' => 4, 'title' => 'Roof repair deposit',
            'description' => 'Deposit for the contractor.', 'amount_requested' => 50,
            'approval_status' => 'Pending', 'request_date' => now(),
        ]);
    }

    private function donate(User $donor, Tabung $tabung, int $slots, bool $anonymous): void
    {
        $transaction = DonationTransaction::create([
            'user_id' => $donor->user_id, 'tabung_id' => $tabung->tabung_id,
            'transaction_reference' => 'AF-' . strtoupper(Str::random(12)), 'slot_quantity' => $slots,
            'total_amount' => $slots * 10, 'payment_method' => 'Demo', 'payment_status' => 'Successful',
            'is_anonymous' => $anonymous, 'paid_at' => now()->subDays(7),
        ]);

        foreach (range(1, $slots) as $number) {
            DonationSlot::create([
                'transaction_id' => $transaction->transaction_id,
                'slot_number' => $number, 'slot_amount' => 10,
            ]);
        }

        $tabung->increment('total_donation', $slots * 10);
        $tabung->increment('available_balance', $slots * 10);

        TabungLedgerEntry::create([
            'tabung_id' => $tabung->tabung_id, 'entry_type' => 'Credit',
            'donation_transaction_id' => $transaction->transaction_id, 'amount' => $slots * 10,
            'balance_after' => $tabung->fresh()->available_balance,
            'description' => 'Demo donation', 'created_at' => now()->subDays(7),
        ]);
    }

    private function request(Organization $organization, Tabung $tabung, User $admin, string $title, int $amount): FundRequest
    {
        return FundRequest::create([
            'organization_id' => $organization->organization_id, 'tabung_id' => $tabung->tabung_id,
            'user_id' => $organization->user_id, 'category_id' => 2, 'title' => $title,
            'description' => 'Rice, cooking oil, flour and eggs for registered families.',
            'amount_requested' => $amount, 'amount_approved' => $amount, 'approval_status' => 'Approved',
            'request_date' => now()->subDays(5), 'reviewed_by' => $admin->user_id, 'reviewed_at' => now()->subDays(4),
        ]);
    }

    private function allocate(FundRequest $request): void
    {
        $allocation = FundAllocation::create([
            'fund_request_id' => $request->fund_request_id, 'tabung_id' => $request->tabung_id,
            'allocated_amount' => $request->amount_approved, 'allocated_at' => now()->subDays(3),
        ]);

        $tabung = $request->tabung;
        $tabung->increment('total_allocated', $request->amount_approved);
        $tabung->decrement('available_balance', $request->amount_approved);

        TabungLedgerEntry::create([
            'tabung_id' => $tabung->tabung_id, 'entry_type' => 'Debit',
            'allocation_id' => $allocation->allocation_id, 'amount' => $request->amount_approved,
            'balance_after' => $tabung->fresh()->available_balance,
            'description' => 'Demo allocation', 'created_at' => now()->subDays(3),
        ]);

        app(RandomDonationSlotAllocator::class)->assignSlotsToAllocation($allocation);
    }

    private function proof(FundRequest $request, User $owner): void
    {
        $image = imagecreatetruecolor(800, 600);
        imagefill($image, 0, 0, imagecolorallocate($image, 214, 236, 227));
        imagestring($image, 5, 300, 290, 'DEMO PROOF PHOTO', imagecolorallocate($image, 24, 51, 43));
        ob_start();
        imagejpeg($image);
        $photo = ob_get_clean();

        Storage::disk('public')->put('proofs/demo-proof.jpg', $photo);

        Proof::create([
            'fund_request_id' => $request->fund_request_id, 'image_proof' => 'proofs/demo-proof.jpg',
            'description' => 'Food packs ready for collection.', 'uploaded_at' => now()->subDay(),
            'file_hash' => hash('sha256', $photo), 'uploaded_by' => $owner->user_id,
        ]);
    }
}
