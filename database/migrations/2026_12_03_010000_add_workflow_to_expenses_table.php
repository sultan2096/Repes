<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->string('status', 20)->default('recorded')->after('spent_at')->index();
            $table->string('receipt_path')->nullable()->after('status');
            $table->foreignId('validated_by')->nullable()->after('receipt_path')->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable()->after('validated_by');
            $table->text('cancel_reason')->nullable()->after('validated_at');
        });

        // Les dépenses existantes étaient directement comptabilisées : elles sont validées rétroactivement.
        DB::table('expenses')->whereNull('validated_at')->update(['status' => 'validated', 'validated_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('validated_by');
            $table->dropColumn(['status', 'receipt_path', 'validated_at', 'cancel_reason']);
        });
    }
};
