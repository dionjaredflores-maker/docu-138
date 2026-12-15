<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_satisfactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doc_request_id')->unique()->constrained('doc_requests')->cascadeOnDelete();
            $table->string('document_name', 120)->index();
            $table->unsignedTinyInteger('rating');
            $table->string('comment', 300)->nullable();
            $table->string('locale', 5)->default('tl');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_satisfactions');
    }
};
