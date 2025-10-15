<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cobrancas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('txid')->unique()->nullable(); // ID único da transação PIX
            $table->decimal('valor', 10, 2); // Valor da cobrança
            $table->string('descricao'); // Descrição da cobrança
            $table->enum('status', ['PENDENTE', 'PAGA', 'EXPIRADA', 'CANCELADA', 'ATIVA', 'CONCLUIDA', 'REMOVIDA_PELO_USUARIO_RECEBEDOR'])->default('PENDENTE');
            $table->text('qr_code')->nullable(); // QR Code em base64
            $table->text('qr_code_text')->nullable(); // Texto do QR Code
            $table->text('pix_copia_cola')->nullable(); // Código PIX para copiar e colar
            $table->timestamp('expira_em')->nullable(); // Data de expiração
            $table->timestamps();

            // Índices para melhor performance
            $table->index(['user_id', 'status']);
            $table->index(['status', 'created_at']);
            $table->index('expira_em');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cobrancas');
    }
};
