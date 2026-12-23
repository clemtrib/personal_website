<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Signature électronique des documents juridiques et historique des envois par courriel.
 *
 * - contracts : PDF original figé (+ empreinte SHA-256) au premier envoi pour signature, PDF signé (+ empreinte)
 * - contract_signatures : une ligne par signataire (prestataire, client) avec la trace d'audit
 *   (courriel vérifié par code, date, IP, navigateur, empreinte du document signé)
 * - document_sends : historique des courriels envoyés (document, demande de signature, copie signée)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contracts', function (Blueprint $table) {
            $table->string('original_pdf_path')->nullable()->after('finalized_at');
            $table->string('document_sha256', 64)->nullable()->after('original_pdf_path');
            $table->string('signed_pdf_path')->nullable()->after('document_sha256');
            $table->string('signed_pdf_sha256', 64)->nullable()->after('signed_pdf_path');
            $table->timestamp('signed_at')->nullable()->after('signed_pdf_sha256');
        });

        Schema::create('contract_signatures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);                       // provider | customer
            $table->string('name');
            $table->string('email');
            $table->string('token_hash', 64)->nullable()->unique(); // empreinte du jeton envoyé (jamais le jeton lui-même)
            $table->timestamp('token_expires_at')->nullable();
            $table->string('otp_hash')->nullable();
            $table->timestamp('otp_expires_at')->nullable();
            $table->unsignedTinyInteger('otp_attempts')->default(0);
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->string('signed_name')->nullable();
            $table->longText('signature_image')->nullable();  // PNG (data URL) tracé à la main, facultatif
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('document_sha256', 64)->nullable(); // empreinte du PDF original au moment de la signature
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('document_sends', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 30);                        // document | signature_request | signed_copy
            $table->string('to');
            $table->string('cc')->nullable();
            $table->string('subject');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_sends');
        Schema::dropIfExists('contract_signatures');
        Schema::table('contracts', function (Blueprint $table) {
            $table->dropColumn(['original_pdf_path', 'document_sha256', 'signed_pdf_path', 'signed_pdf_sha256', 'signed_at']);
        });
    }
};
