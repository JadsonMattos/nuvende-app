@extends('layouts.app')

@section('title', 'Nova Cobrança PIX - Nuvende PIX')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="bg-white shadow overflow-hidden sm:rounded-lg">
        <div class="px-4 py-5 sm:px-6">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg leading-6 font-medium text-gray-900">Nova Cobrança PIX</h3>
                    <p class="mt-1 max-w-2xl text-sm text-gray-500">Crie uma nova cobrança PIX com QR Code dinâmico</p>
                </div>
                <a href="{{ route('dashboard') }}" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </a>
            </div>
        </div>

        <form id="cobrancaForm" class="px-4 py-5 sm:p-6 space-y-6">
            @csrf

            <div>
                <label for="valor" class="block text-sm font-medium text-gray-700">
                    Valor (R$) <span class="text-red-500">*</span>
                </label>
                <div class="mt-1 relative rounded-md shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <span class="text-gray-500 sm:text-sm">R$</span>
                    </div>
                    <input type="number"
                           name="valor"
                           id="valor"
                           step="0.01"
                           min="0.01"
                           max="999999.99"
                           required
                           class="focus:ring-blue-500 focus:border-blue-500 block w-full pl-12 pr-3 py-2 border-gray-300 rounded-md sm:text-sm @error('valor') border-red-500 @enderror"
                           placeholder="0,00">
                </div>
                @error('valor')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="descricao" class="block text-sm font-medium text-gray-700">
                    Descrição <span class="text-red-500">*</span>
                </label>
                <div class="mt-1">
                    <textarea name="descricao"
                              id="descricao"
                              rows="3"
                              maxlength="255"
                              required
                              class="shadow-sm focus:ring-blue-500 focus:border-blue-500 block w-full sm:text-sm border-gray-300 rounded-md @error('descricao') border-red-500 @enderror"
                              placeholder="Descreva o motivo da cobrança..."></textarea>
                </div>
                <p class="mt-2 text-sm text-gray-500">Máximo 255 caracteres</p>
                @error('descricao')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="solicitacao_pagador" class="block text-sm font-medium text-gray-700">
                    Mensagem para o Pagador
                </label>
                <div class="mt-1">
                    <textarea name="solicitacao_pagador"
                              id="solicitacao_pagador"
                              rows="2"
                              maxlength="140"
                              class="shadow-sm focus:ring-blue-500 focus:border-blue-500 block w-full sm:text-sm border-gray-300 rounded-md @error('solicitacao_pagador') border-red-500 @enderror"
                              placeholder="Mensagem que aparecerá para quem vai pagar..."></textarea>
                </div>
                <p class="mt-2 text-sm text-gray-500">Máximo 140 caracteres</p>
                @error('solicitacao_pagador')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="expira_em" class="block text-sm font-medium text-gray-700">
                    Expira em (opcional)
                </label>
                <div class="mt-1">
                    <input type="datetime-local"
                           name="expira_em"
                           id="expira_em"
                           min="{{ now()->addMinutes(1)->format('Y-m-d\TH:i') }}"
                           class="shadow-sm focus:ring-blue-500 focus:border-blue-500 block w-full sm:text-sm border-gray-300 rounded-md @error('expira_em') border-red-500 @enderror">
                </div>
                <p class="mt-2 text-sm text-gray-500">Deixe em branco para expirar em 1 hora</p>
                @error('expira_em')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end space-x-3">
                <a href="{{ route('dashboard') }}"
                   class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors">
                    Cancelar
                </a>
                <button type="submit"
                        id="submitBtn"
                        class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors">
                    <i class="fas fa-qrcode mr-2"></i>
                    Criar Cobrança PIX
                </button>
            </div>
        </form>
    </div>

    <!-- Result Modal -->
    <div id="resultModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden" style="z-index: 1000;">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-green-100">
                    <i class="fas fa-check text-green-600 text-xl"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-900 mt-4">Cobrança Criada!</h3>
                <div class="mt-2 px-7 py-3">
                    <p class="text-sm text-gray-500">Sua cobrança PIX foi criada com sucesso.</p>
                </div>
                <div class="items-center px-4 py-3">
                    <button id="viewCobrancaBtn"
                            class="px-4 py-2 bg-blue-500 text-white text-base font-medium rounded-md w-full shadow-sm hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-300">
                        Ver Cobrança
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('cobrancaForm');
    const submitBtn = document.getElementById('submitBtn');
    const resultModal = document.getElementById('resultModal');
    const viewCobrancaBtn = document.getElementById('viewCobrancaBtn');
    let createdCobrancaId = null;

    form.addEventListener('submit', async function(e) {
        e.preventDefault();

        // Disable submit button
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Criando...';

        try {
            const formData = new FormData(form);
            const data = Object.fromEntries(formData.entries());

            const response = await fetch('{{ route("cobrancas.store") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (result.success) {
                createdCobrancaId = result.cobranca.id;
                resultModal.classList.remove('hidden');
            } else {
                alert('Erro ao criar cobrança: ' + (result.message || 'Erro desconhecido'));
            }
        } catch (error) {
            console.error('Erro:', error);
            alert('Erro ao criar cobrança. Tente novamente.');
        } finally {
            // Re-enable submit button
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-qrcode mr-2"></i>Criar Cobrança PIX';
        }
    });

    viewCobrancaBtn.addEventListener('click', function() {
        if (createdCobrancaId) {
            window.location.href = `/cobrancas/${createdCobrancaId}`;
        }
    });

    // Close modal when clicking outside
    resultModal.addEventListener('click', function(e) {
        if (e.target === resultModal) {
            resultModal.classList.add('hidden');
        }
    });
});
</script>
@endpush
@endsection
