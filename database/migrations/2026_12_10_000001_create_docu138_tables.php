<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 32)->default('staff'); // staff | super_admin
            $table->boolean('is_active')->default(true);
        });

        Schema::create('document_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description');
            $table->text('requirements');
            $table->decimal('fee', 8, 2)->default(0);
            $table->unsignedInteger('processing_days')->default(1);
            $table->string('template', 40);
            $table->string('validity_text', 120)->default('Valid for 3 months');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('residents', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 60);
            $table->string('middle_name', 60)->nullable();
            $table->string('last_name', 60);
            $table->string('suffix', 20)->nullable();
            $table->string('sex', 16)->nullable();
            $table->date('birthdate');
            $table->string('address', 255);
            $table->unsignedSmallInteger('years_of_residency')->nullable();
            $table->string('email', 150)->nullable();
            $table->string('phone', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('doc_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no', 32)->unique();
            $table->string('control_no', 32)->nullable()->unique();
            $table->string('pin_hash');
            $table->foreignId('resident_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_type_id')->constrained();
            $table->string('purpose', 255);
            $table->json('extra_data')->nullable();
            $table->string('status', 40)->default('Submitted')->index();
            $table->text('remarks')->nullable();
            $table->string('proof_type', 100)->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('or_number', 40)->nullable();
            $table->decimal('amount_paid', 8, 2)->nullable();
            $table->string('generated_pdf')->nullable();
            $table->string('generated_disk', 32)->default('local');
            $table->timestamp('released_at')->nullable();
            $table->string('released_to', 150)->nullable();
            $table->boolean('walk_in')->default(false);
            $table->string('ip_hash', 64)->nullable()->index();
            $table->string('user_agent', 255)->nullable();
            $table->boolean('is_flagged')->default(false)->index();
            $table->string('flag_severity', 16)->nullable();
            $table->text('flag_summary')->nullable();
            $table->string('flag_status', 32)->nullable(); // pending_review | cleared | confirmed_malicious
            $table->foreignId('flag_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('flag_reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doc_request_id')->constrained()->cascadeOnDelete();
            $table->string('label', 255);
            $table->string('disk', 32)->default('local');
            $table->string('path', 500);
            $table->string('mime_type', 100)->nullable();
            $table->unsignedInteger('size_bytes')->nullable();
            $table->string('sha256_hash', 64)->nullable();
            $table->timestamps();
        });

        Schema::create('status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doc_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 255);
            $table->string('status', 40);
            $table->text('note')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->timestamps();
        });

        Schema::create('security_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doc_request_id')->nullable()->constrained('doc_requests')->nullOnDelete();
            $table->string('event_type', 50)->index();
            $table->string('severity', 16)->index(); // low | medium | high
            $table->text('reason');
            $table->json('details')->nullable();
            $table->string('ip_hash', 64)->nullable()->index();
            $table->string('user_agent', 255)->nullable();
            $table->string('status', 32)->default('pending_review')->index(); // pending_review | cleared | confirmed_malicious
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['security_flags', 'status_logs', 'attachments', 'doc_requests', 'residents', 'document_types'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'is_active']);
        });
    }
};
