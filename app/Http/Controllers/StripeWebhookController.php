<?php

namespace App\Http\Controllers;

use App\Models\DonationSlot;
use App\Models\DonationTransaction;
use App\Models\OperatingSupportTransaction;
use App\Models\PlatformFinancialLedger;
use App\Models\Tabung;
use App\Models\TabungLedgerEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use UnexpectedValueException;

class StripeWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $payload = $request->getContent();
        $signature = $request->header('Stripe-Signature');
        $webhookSecret = config('services.stripe.webhook_secret');

        if (!$webhookSecret || !$signature) {
            return response()->json([
                'message' => 'Missing Stripe webhook configuration.',
            ], 400);
        }

        // Verify that this request genuinely came from Stripe.
        try {
            $event = Webhook::constructEvent(
                $payload,
                $signature,
                $webhookSecret
            );
        } catch (UnexpectedValueException $exception) {
            return response()->json([
                'message' => 'Invalid webhook payload.',
            ], 400);
        } catch (SignatureVerificationException $exception) {
            return response()->json([
                'message' => 'Invalid Stripe signature.',
            ], 400);
        }

        // Process successful Checkout payments only.
        if (!in_array($event->type, [
            'checkout.session.completed',
            'checkout.session.async_payment_succeeded',
        ], true)) {
            return response()->json([
                'received' => true,
                'message' => 'Event acknowledged.',
            ], 200);
        }

        $session = $event->data->object;

        // Do not credit a payment that Stripe has not marked as paid.
        if (($session->payment_status ?? null) !== 'paid') {
            return response()->json([
                'received' => true,
                'message' => 'Payment is not completed.',
            ], 200);
        }

        $transactionId = $session->metadata->transaction_id ?? null;

        if (!$transactionId) {
            Log::warning('Stripe webhook missing transaction metadata.', [
                'checkout_session_id' => $session->id ?? null,
            ]);

            return response()->json([
                'message' => 'Transaction metadata missing.',
            ], 400);
        }

        try {
            DB::transaction(function () use ($session, $transactionId) {

                // Lock the transaction to prevent concurrent duplicate processing.
                $donation = DonationTransaction::where(
                    'transaction_id',
                    $transactionId
                )->lockForUpdate()->firstOrFail();

                // Verify that this is the Checkout Session created for this transaction.
                if ($donation->payment_reference !== $session->id) {
                    throw new \RuntimeException(
                        'Stripe Checkout Session does not match the donation transaction.'
                    );
                }

                if (
                    ($session->metadata->transaction_reference ?? null)
                    !== $donation->transaction_reference
                ) {
                    throw new \RuntimeException(
                        'Stripe transaction reference mismatch.'
                    );
                }

                // Verify the amount and currency against our own database.
                // The donor pays the donation, operating cost and optional tip.
                if (
                    (int) $session->amount_total !== $donation->payableCents() ||
                    strtolower($session->currency) !== 'myr'
                ) {
                    throw new \RuntimeException(
                        'Stripe payment amount or currency mismatch.'
                    );
                }

                // An already completed transaction must never be credited again.
                if ($donation->paid_at !== null) {
                    return;
                }

                if ($donation->payment_status !== 'Pending') {
                    throw new \RuntimeException(
                        'Donation transaction is not pending.'
                    );
                }

                $tabung = Tabung::where(
                    'tabung_id',
                    $donation->tabung_id
                )->lockForUpdate()->firstOrFail();

                // The unique ledger constraint provides a second layer of protection.
                if (
                    TabungLedgerEntry::where(
                        'donation_transaction_id',
                        $donation->transaction_id
                    )->exists()
                ) {
                    throw new \RuntimeException(
                        'A ledger entry already exists for this donation.'
                    );
                }

                $existingSlots = DonationSlot::where(
                    'transaction_id',
                    $donation->transaction_id
                )->count();

                if ($existingSlots !== 0) {
                    throw new \RuntimeException(
                        'Unexpected donation slots already exist.'
                    );
                }

                // Create the individual RM10 donation slots.
                for ($slotNumber = 1; $slotNumber <= $donation->slot_quantity; $slotNumber++) {
                    DonationSlot::create([
                        'transaction_id' => $donation->transaction_id,
                        'slot_number' => $slotNumber,
                        'slot_amount' => 10.00,
                    ]);
                }

                // Use integer cents for accurate financial calculations.
                // Only the donation part is credited to the Tabung.
                $amountCents = $donation->cents('total_amount');

                $newTotalDonationCents =
                    (int) round((float) $tabung->total_donation * 100)
                    + $amountCents;

                $newAvailableBalanceCents =
                    (int) round((float) $tabung->available_balance * 100)
                    + $amountCents;

                $tabung->update([
                    'total_donation' => number_format(
                        $newTotalDonationCents / 100,
                        2,
                        '.',
                        ''
                    ),
                    'available_balance' => number_format(
                        $newAvailableBalanceCents / 100,
                        2,
                        '.',
                        ''
                    ),
                ]);

                // Mark the transaction as successful.
                $donation->update([
                    'payment_status' => 'Successful',
                    'paid_at' => now(),
                ]);

                // Record the Tabung credit.
                TabungLedgerEntry::create([
                    'tabung_id' => $tabung->tabung_id,
                    'entry_type' => 'Credit',
                    'donation_transaction_id' => $donation->transaction_id,
                    'allocation_id' => null,
                    'amount' => number_format(
                        $amountCents / 100,
                        2,
                        '.',
                        ''
                    ),
                    'balance_after' => number_format(
                        $newAvailableBalanceCents / 100,
                        2,
                        '.',
                        ''
                    ),
                    'description' => 'Donation received through Stripe. Reference: '
                        . $donation->transaction_reference,
                    'created_at' => now(),
                ]);

                $this->recordSupportTip($donation);

                // Slot allocation is handled separately when Admin
                // allocates an approved Fund Request.
            });

            return response()->json([
                'received' => true,
                'message' => 'Stripe payment processed.',
            ], 200);

        } catch (\Throwable $exception) {

            Log::error('Stripe webhook processing failed.', [
                'transaction_id' => $transactionId,
                'checkout_session_id' => $session->id ?? null,
                'error' => $exception->getMessage(),
            ]);

            // A 500 response allows Stripe to retry the webhook.
            return response()->json([
                'message' => 'Payment processing failed.',
            ], 500);
        }
    }

    /**
     * Keep the platform's tip apart from every Tabung.
     */
    private function recordSupportTip(DonationTransaction $donation): void
    {
        if ($donation->cents('support_amount') <= 0) {
            return;
        }

        $support = OperatingSupportTransaction::create([
            'transaction_code' => 'SUP-' . $donation->transaction_reference,
            'supporter_id' => $donation->user_id,
            'supporter_name' => $donation->donor?->name,
            'supporter_email' => $donation->donor?->email,
            'amount' => $donation->support_amount,
            'payment_method' => $donation->payment_method,
            'payment_reference' => $donation->payment_reference,
            'payment_status' => 'Success',
            'paid_at' => $donation->paid_at,
        ]);

        PlatformFinancialLedger::create([
            'reference_type' => 'Operating Support',
            'reference_id' => $support->id,
            'entry_type' => 'credit',
            'amount' => $support->amount,
            'description' => 'Optional tip with donation ' . $donation->transaction_reference,
        ]);
    }
}
