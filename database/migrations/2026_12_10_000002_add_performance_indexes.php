<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('doc_requests', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'idx_doc_req_status_created');
            $table->index(['ip_hash', 'created_at'], 'idx_doc_req_ip_created');
            $table->index(['document_type_id', 'created_at'], 'idx_doc_req_type_created');
        });

        Schema::table('security_flags', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'idx_sec_flags_status_created');
        });

        Schema::table('status_logs', function (Blueprint $table) {
            $table->index(['doc_request_id', 'id'], 'idx_status_logs_req_id');
        });
    }

    public function down(): void
    {
        Schema::table('doc_requests', function (Blueprint $table) {
            $table->dropIndex('idx_doc_req_status_created');
            $table->dropIndex('idx_doc_req_ip_created');
            $table->dropIndex('idx_doc_req_type_created');
        });

        Schema::table('security_flags', function (Blueprint $table) {
            $table->dropIndex('idx_sec_flags_status_created');
        });

        Schema::table('status_logs', function (Blueprint $table) {
            $table->dropIndex('idx_status_logs_req_id');
        });
    }
};
