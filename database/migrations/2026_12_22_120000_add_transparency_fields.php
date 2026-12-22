<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SHA-256 fingerprint and uploader of each proof photo.
        Schema::table('proofs', function (Blueprint $table) {
            $table->string('file_hash', 64)->nullable()->unique();
            $table->unsignedBigInteger('uploaded_by')->nullable();
        });

        // Used by the profile page when a user changes their email.
        if (!Schema::hasColumn('users', 'email_verified_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('email_verified_at')->nullable();
            });
        }

        // Donor names are now visible on public fund pages. Earlier donors
        // were never asked, so their donations start as Anonymous. They can
        // choose to show their name from Donation Details.
        DB::table('donation_transactions')->update(['is_anonymous' => true]);

        // The mobile app sends these category IDs (1-6), so they must exist.
        foreach (['Education', 'Food', 'Healthcare', 'Infrastructure', 'Welfare', 'Others'] as $index => $name) {
            if (!DB::table('categories')->where('category_id', $index + 1)->exists()) {
                DB::table('categories')->insert([
                    'category_id' => $index + 1,
                    'name' => $name,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('proofs', function (Blueprint $table) {
            $table->dropUnique(['file_hash']);
            $table->dropColumn(['file_hash', 'uploaded_by']);
        });
    }
};
