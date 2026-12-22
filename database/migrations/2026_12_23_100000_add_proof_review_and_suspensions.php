<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proofs', function (Blueprint $table) {
            // Pending, Verified, Retake, Suspicious or Replaced
            $table->string('review_status', 20)->default('Pending')->index();
            $table->text('review_note')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
        });

        Schema::create('proof_reports', function (Blueprint $table) {
            $table->id('report_id');
            $table->unsignedBigInteger('proof_id')->index();
            // Empty when the system itself raised the flag.
            $table->unsignedBigInteger('user_id')->nullable();
            $table->text('reason');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->unique(['proof_id', 'user_id']);
        });

        Schema::create('organization_suspensions', function (Blueprint $table) {
            $table->id('suspension_id');
            $table->unsignedBigInteger('organization_id')->index();
            $table->unsignedBigInteger('proof_id')->index();
            $table->text('reason');
            $table->unsignedBigInteger('suspended_by');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');

            // One appeal for each ban.
            $table->text('appeal_message')->nullable();
            $table->string('appeal_photo')->nullable();
            $table->string('appeal_photo_hash', 64)->nullable();
            $table->dateTime('appealed_at')->nullable();
            $table->string('appeal_status', 20)->nullable(); // Pending, Accepted, Rejected
            $table->text('appeal_response')->nullable();

            // The ban is active until an admin resolves it.
            $table->string('outcome', 20)->nullable(); // Cleared, Served, Deactivated
            $table->unsignedBigInteger('resolved_by')->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_suspensions');
        Schema::dropIfExists('proof_reports');

        Schema::table('proofs', function (Blueprint $table) {
            $table->dropIndex(['review_status']);
            $table->dropColumn(['review_status', 'review_note', 'reviewed_by', 'reviewed_at']);
        });
    }
};
