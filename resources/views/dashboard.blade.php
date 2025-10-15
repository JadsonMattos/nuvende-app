@extends('layouts.app')

@section('title', 'Dashboard - Nuvende PIX')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="bg-white overflow-hidden shadow rounded-lg">
        <div class="px-4 py-5 sm:p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Dashboard</h1>
                    <p class="text-gray-600">Gerencie suas cobranças PIX</p>
                </div>
                <a href="{{ route('cobrancas.create') }}"
                   class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors">
                    <i class="fas fa-plus mr-2"></i>
                    Nova Cobrança
                </a>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-receipt text-blue-600 text-2xl"></i>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                        <dl>
                            <dt class="text-sm font-medium text-gray-500 truncate">Total de Cobranças</dt>
                            <dd class="text-lg font-medium text-gray-900">{{ $stats['total_cobrancas'] }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-clock text-yellow-600 text-2xl"></i>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                        <dl>
                            <dt class="text-sm font-medium text-gray-500 truncate">Pendentes</dt>
                            <dd class="text-lg font-medium text-gray-900">{{ $stats['cobrancas_pendentes'] }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-check-circle text-green-600 text-2xl"></i>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                        <dl>
                            <dt class="text-sm font-medium text-gray-500 truncate">Pagas</dt>
                            <dd class="text-lg font-medium text-gray-900">{{ $stats['cobrancas_pagas'] }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-dollar-sign text-green-600 text-2xl"></i>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                        <dl>
                            <dt class="text-sm font-medium text-gray-500 truncate">Valor Total Pago</dt>
                            <dd class="text-lg font-medium text-gray-900">R$ {{ number_format($stats['valor_total_pago'], 2, ',', '.') }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Charges -->
    <div class="bg-white shadow overflow-hidden sm:rounded-md">
        <div class="px-4 py-5 sm:px-6">
            <h3 class="text-lg leading-6 font-medium text-gray-900">Cobranças Recentes</h3>
            <p class="mt-1 max-w-2xl text-sm text-gray-500">Suas últimas cobranças PIX</p>
        </div>
        <ul class="divide-y divide-gray-200">
            @forelse($cobrancasRecentes as $cobranca)
                <li>
                    <a href="{{ route('cobrancas.show', $cobranca) }}" class="block hover:bg-gray-50">
                        <div class="px-4 py-4 sm:px-6">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0">
                                        @if($cobranca->status === 'PAGA')
                                            <i class="fas fa-check-circle text-green-600 text-xl"></i>
                                        @elseif($cobranca->status === 'PENDENTE')
                                            <i class="fas fa-clock text-yellow-600 text-xl"></i>
                                        @elseif($cobranca->status === 'EXPIRADA')
                                            <i class="fas fa-times-circle text-red-600 text-xl"></i>
                                        @else
                                            <i class="fas fa-question-circle text-gray-600 text-xl"></i>
                                        @endif
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">
                                            {{ $cobranca->descricao }}
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            {{ $cobranca->created_at->format('d/m/Y H:i') }}
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center">
                                    <div class="text-right">
                                        <div class="text-sm font-medium text-gray-900">
                                            R$ {{ number_format($cobranca->valor, 2, ',', '.') }}
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                                @if($cobranca->status === 'PAGA') bg-green-100 text-green-800
                                                @elseif($cobranca->status === 'PENDENTE') bg-yellow-100 text-yellow-800
                                                @elseif($cobranca->status === 'EXPIRADA') bg-red-100 text-red-800
                                                @else bg-gray-100 text-gray-800 @endif">
                                                {{ $cobranca->status }}
                                            </span>
                                        </div>
                                    </div>
                                    <i class="fas fa-chevron-right text-gray-400 ml-2"></i>
                                </div>
                            </div>
                        </div>
                    </a>
                </li>
            @empty
                <li class="px-4 py-8 text-center">
                    <i class="fas fa-receipt text-gray-400 text-4xl mb-4"></i>
                    <p class="text-gray-500">Nenhuma cobrança encontrada</p>
                    <a href="{{ route('cobrancas.create') }}" class="text-blue-600 hover:text-blue-500 mt-2 inline-block">
                        Criar primeira cobrança
                    </a>
                </li>
            @endforelse
        </ul>
    </div>

    <!-- Pending Charges -->
    @if($cobrancasPendentes->count() > 0)
        <div class="bg-white shadow overflow-hidden sm:rounded-md">
            <div class="px-4 py-5 sm:px-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900">Cobranças Pendentes</h3>
                <p class="mt-1 max-w-2xl text-sm text-gray-500">Aguardando pagamento</p>
            </div>
            <ul class="divide-y divide-gray-200">
                @foreach($cobrancasPendentes as $cobranca)
                    <li>
                        <a href="{{ route('cobrancas.show', $cobranca) }}" class="block hover:bg-gray-50">
                            <div class="px-4 py-4 sm:px-6">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-clock text-yellow-600 text-xl"></i>
                                        </div>
                                        <div class="ml-4">
                                            <div class="text-sm font-medium text-gray-900">
                                                {{ $cobranca->descricao }}
                                            </div>
                                            <div class="text-sm text-gray-500">
                                                Criada em {{ $cobranca->created_at->format('d/m/Y H:i') }}
                                                @if($cobranca->expira_em)
                                                    • Expira em {{ $cobranca->expira_em->format('d/m/Y H:i') }}
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center">
                                        <div class="text-right">
                                            <div class="text-sm font-medium text-gray-900">
                                                R$ {{ number_format($cobranca->valor, 2, ',', '.') }}
                                            </div>
                                            <div class="text-sm text-gray-500">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                                    PENDENTE
                                                </span>
                                            </div>
                                        </div>
                                        <i class="fas fa-chevron-right text-gray-400 ml-2"></i>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
@endsection
