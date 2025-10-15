@extends('layouts.app')

@section('title', 'Cobrança PIX - Nuvende PIX')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="bg-white shadow overflow-hidden sm:rounded-lg">
        <div class="px-4 py-5 sm:px-6">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg leading-6 font-medium text-gray-900">Cobrança PIX</h3>
                    <p class="mt-1 max-w-2xl text-sm text-gray-500">Detalhes da cobrança e QR Code para pagamento</p>
                </div>
                <div class="flex space-x-3">
                    <button id="refreshStatusBtn"
                            class="inline-flex items-center px-3 py-2 border border-gray-300 shadow-sm text-sm leading-4 font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        <i class="fas fa-sync-alt mr-2"></i>
                        Atualizar Status
                    </button>
                    <a href="{{ route('dashboard') }}"
                       class="inline-flex items-center px-3 py-2 border border-gray-300 shadow-sm text-sm leading-4 font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        <i class="fas fa-arrow-left mr-2"></i>
                        Voltar
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Cobrança Details -->
        <div class="bg-white shadow overflow-hidden sm:rounded-lg">
            <div class="px-4 py-5 sm:px-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900">Detalhes da Cobrança</h3>
            </div>
            <div class="border-t border-gray-200">
                <dl>
                    <div class="bg-gray-50 px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                        <dt class="text-sm font-medium text-gray-500">TXID</dt>
                        <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2 font-mono">{{ $cobranca->txid ?? 'N/A' }}</dd>
                    </div>
                    <div class="bg-white px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                        <dt class="text-sm font-medium text-gray-500">Valor</dt>
                        <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2 font-semibold text-lg">R$ {{ number_format($cobranca->valor, 2, ',', '.') }}</dd>
                    </div>
                    <div class="bg-gray-50 px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                        <dt class="text-sm font-medium text-gray-500">Descrição</dt>
                        <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $cobranca->descricao }}</dd>
                    </div>
                    <div class="bg-white px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                        <dt class="text-sm font-medium text-gray-500">Status</dt>
                        <dd class="mt-1 text-sm sm:mt-0 sm:col-span-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                @if($cobranca->status === 'PAGA') bg-green-100 text-green-800
                                @elseif($cobranca->status === 'PENDENTE') bg-yellow-100 text-yellow-800
                                @elseif($cobranca->status === 'EXPIRADA') bg-red-100 text-red-800
                                @else bg-gray-100 text-gray-800 @endif">
                                @if($cobranca->status === 'PAGA')
                                    <i class="fas fa-check-circle mr-1"></i>
                                @elseif($cobranca->status === 'PENDENTE')
                                    <i class="fas fa-clock mr-1"></i>
                                @elseif($cobranca->status === 'EXPIRADA')
                                    <i class="fas fa-times-circle mr-1"></i>
                                @endif
                                {{ $cobranca->status }}
                            </span>
                        </dd>
                    </div>
                    <div class="bg-gray-50 px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                        <dt class="text-sm font-medium text-gray-500">Criada em</dt>
                        <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $cobranca->created_at->format('d/m/Y H:i:s') }}</dd>
                    </div>
                    @if($cobranca->expira_em)
                        <div class="bg-white px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                            <dt class="text-sm font-medium text-gray-500">Expira em</dt>
                            <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $cobranca->expira_em->format('d/m/Y H:i:s') }}</dd>
                        </div>
                    @endif
                </dl>
            </div>
        </div>

        <!-- QR Code -->
        <div class="bg-white shadow overflow-hidden sm:rounded-lg">
            <div class="px-4 py-5 sm:px-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900">QR Code PIX</h3>
                <p class="mt-1 text-sm text-gray-500">Escaneie o QR Code para pagar</p>
            </div>
            <div class="border-t border-gray-200 px-4 py-5 sm:px-6">
                @if($cobranca->qr_code_text)
                    <div class="text-center">
                        @if(str_starts_with($cobranca->qr_code_text, 'data:image'))
                            <!-- QR Code como imagem base64 -->
                            <img src="{{ $cobranca->qr_code_text }}" alt="QR Code PIX" class="inline-block p-4 bg-white border-2 border-gray-200 rounded-lg max-w-xs">
                        @else
                            <!-- QR Code gerado via JavaScript -->
                            <div id="qrcode" class="inline-block p-4 bg-white border-2 border-gray-200 rounded-lg"></div>
                        @endif
                        <p class="mt-4 text-sm text-gray-600">Escaneie com seu app de pagamento</p>

                        <!-- PIX Copia e Cola -->
                        @if($cobranca->pix_copia_cola)
                            <div class="mt-6">
                                <label class="block text-sm font-medium text-gray-700 mb-2">PIX Copia e Cola</label>
                                <div class="flex">
                                    <input type="text"
                                           id="pixCode"
                                           value="{{ $cobranca->pix_copia_cola }}"
                                           readonly
                                           class="flex-1 px-3 py-2 border border-gray-300 rounded-l-md text-sm font-mono">
                                    <button onclick="copyPixCode()"
                                            class="px-3 py-2 bg-blue-600 text-white rounded-r-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        <i class="fas fa-copy"></i>
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="text-center py-8">
                        <i class="fas fa-qrcode text-gray-400 text-4xl mb-4"></i>
                        <p class="text-gray-500">QR Code não disponível</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Status Updates -->
    <div class="bg-white shadow overflow-hidden sm:rounded-lg">
        <div class="px-4 py-5 sm:px-6">
            <h3 class="text-lg leading-6 font-medium text-gray-900">Histórico de Status</h3>
        </div>
        <div class="border-t border-gray-200">
            <div class="px-4 py-5 sm:px-6">
                <div class="flow-root">
                    <ul class="-mb-8">
                        <li>
                            <div class="relative pb-8">
                                <div class="relative flex space-x-3">
                                    <div>
                                        <span class="h-8 w-8 rounded-full bg-blue-500 flex items-center justify-center ring-8 ring-white">
                                            <i class="fas fa-plus text-white text-sm"></i>
                                        </span>
                                    </div>
                                    <div class="min-w-0 flex-1 pt-1.5 flex justify-between space-x-4">
                                        <div>
                                            <p class="text-sm text-gray-500">Cobrança criada</p>
                                        </div>
                                        <div class="text-right text-sm whitespace-nowrap text-gray-500">
                                            {{ $cobranca->created_at->format('d/m/Y H:i') }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </li>

                        @if($cobranca->status === 'PAGA')
                            <li>
                                <div class="relative">
                                    <div class="relative flex space-x-3">
                                        <div>
                                            <span class="h-8 w-8 rounded-full bg-green-500 flex items-center justify-center ring-8 ring-white">
                                                <i class="fas fa-check text-white text-sm"></i>
                                            </span>
                                        </div>
                                        <div class="min-w-0 flex-1 pt-1.5 flex justify-between space-x-4">
                                            <div>
                                                <p class="text-sm text-gray-500">Pagamento confirmado</p>
                                            </div>
                                            <div class="text-right text-sm whitespace-nowrap text-gray-500">
                                                {{ $cobranca->updated_at->format('d/m/Y H:i') }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </li>
                        @elseif($cobranca->status === 'EXPIRADA')
                            <li>
                                <div class="relative">
                                    <div class="relative flex space-x-3">
                                        <div>
                                            <span class="h-8 w-8 rounded-full bg-red-500 flex items-center justify-center ring-8 ring-white">
                                                <i class="fas fa-times text-white text-sm"></i>
                                            </span>
                                        </div>
                                        <div class="min-w-0 flex-1 pt-1.5 flex justify-between space-x-4">
                                            <div>
                                                <p class="text-sm text-gray-500">Cobrança expirada</p>
                                            </div>
                                            <div class="text-right text-sm whitespace-nowrap text-gray-500">
                                                {{ $cobranca->updated_at->format('d/m/Y H:i') }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </li>
                        @endif
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Generate QR Code
    @if($cobranca->qr_code_text && !str_starts_with($cobranca->qr_code_text, 'data:image'))
        if (typeof QRCode !== 'undefined') {
            QRCode.toCanvas(document.getElementById('qrcode'), '{{ $cobranca->qr_code_text }}', {
                width: 200,
                margin: 2,
                color: {
                    dark: '#000000',
                    light: '#FFFFFF'
                }
            }, function (error) {
                if (error) {
                    console.error('Erro ao gerar QR Code:', error);
                    // Fallback: mostrar texto do QR Code
                    document.getElementById('qrcode').innerHTML = '<div class="p-4 bg-gray-100 rounded"><p class="text-sm text-gray-600">QR Code: {{ $cobranca->qr_code_text }}</p></div>';
                }
            });
        } else {
            console.error('Biblioteca QRCode não carregada');
            // Fallback: mostrar texto do QR Code
            document.getElementById('qrcode').innerHTML = '<div class="p-4 bg-gray-100 rounded"><p class="text-sm text-gray-600">QR Code: {{ $cobranca->qr_code_text }}</p></div>';
        }
    @endif

    // Refresh Status
    document.getElementById('refreshStatusBtn').addEventListener('click', async function() {
        const btn = this;
        const originalText = btn.innerHTML;

        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Atualizando...';

        try {
            const response = await fetch(`{{ route('cobrancas.status', $cobranca) }}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            });

            const result = await response.json();

            if (result.success) {
                // Reload page to show updated status
                window.location.reload();
            } else {
                alert('Erro ao atualizar status: ' + (result.message || 'Erro desconhecido'));
            }
        } catch (error) {
            console.error('Erro:', error);
            alert('Erro ao atualizar status. Tente novamente.');
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    });
});

function copyPixCode() {
    const pixCode = document.getElementById('pixCode');
    pixCode.select();
    pixCode.setSelectionRange(0, 99999); // For mobile devices

    try {
        document.execCommand('copy');

        // Show success message
        const button = event.target.closest('button');
        const originalIcon = button.innerHTML;
        button.innerHTML = '<i class="fas fa-check"></i>';
        button.classList.add('bg-green-600');
        button.classList.remove('bg-blue-600');

        setTimeout(() => {
            button.innerHTML = originalIcon;
            button.classList.remove('bg-green-600');
            button.classList.add('bg-blue-600');
        }, 2000);
    } catch (err) {
        console.error('Erro ao copiar:', err);
        alert('Erro ao copiar código PIX');
    }
}
</script>
@endpush
@endsection
