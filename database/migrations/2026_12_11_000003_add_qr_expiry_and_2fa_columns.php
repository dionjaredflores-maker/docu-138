<?php

use App\Models\DocRequest;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('doc_requests', function (Blueprint $table) {
            $table->string('qr_token', 64)->nullable()->unique();
            $table->timestamp('expires_at')->nullable()->index('idx_doc_req_expires_at');
            $table->timestamp('validated_at')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->text('totp_secret')->nullable();
            $table->timestamp('totp_enabled_at')->nullable();
            $table->text('totp_recovery_codes')->nullable();
        });

        // Backfill existing requests with QR tracking tokens and 14-day validity windows
        $rows = DB::table('doc_requests')
            ->select('id', 'qr_token', 'expires_at', 'created_at', 'status', 'verified_by', 'updated_at')
            ->get();

        foreach ($rows as $row) {
            $updates = [];
            if (empty($row->qr_token)) {
                $updates['qr_token'] = bin2hex(random_bytes(24));
            }
            if (empty($row->expires_at)) {
                $base = $row->created_at ? Carbon::parse($row->created_at) : now();
                $updates['expires_at'] = $base->addDays(DocRequest::VALIDITY_DAYS);
            }
            if (empty($row->validated_at) && ! empty($row->verified_by) && in_array($row->status, ['Approved', 'Ready for Release', 'Released'], true)) {
                $updates['validated_at'] = $row->updated_at ? Carbon::parse($row->updated_at) : now();
            }
            if ($updates !== []) {
                DB::table('doc_requests')->where('id', $row->id)->update($updates);
            }
        }
    }

    public function down(): void
    {
        Schema::table('doc_requests', function (Blueprint $table) {
            $table->dropIndex('idx_doc_req_expires_at');
            $table->dropUnique(['qr_token']);
            $table->dropColumn(['qr_token', 'expires_at', 'validated_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['totp_secret', 'totp_enabled_at', 'totp_recovery_codes']);
        });
    }
};
