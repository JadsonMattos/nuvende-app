@extends('layouts.app')

@section('title', 'Cobranças PIX - Nuvende PIX')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="bg-white shadow overflow-hidden sm:rounded-lg">
        <div class="px-4 py-5 sm:px-6">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg leading-6 font-medium text-gray-900">Todas as Cobranças</h3>
                    <p class="mt-1 max-w-2xl text-sm text-gray-500">Gerencie todas as suas cobranças PIX</p>
                </div>
                <a href="{{ route('cobrancas.create') }}"
                   class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors">
                    <i class="fas fa-plus mr-2"></i>
                    Nova Cobrança
                </a>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white shadow overflow-hidden sm:rounded-lg">
        <div class="px-4 py-5 sm:px-6">
            <h3 class="text-lg leading-6 font-medium text-gray-900">Filtros</h3>
        </div>
        <div class="border-t border-gray-200 px-4 py-5 sm:px-6">
            <form method="GET" action="{{ route('cobrancas.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
                    <select name="status" id="status" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm rounded-md">
                        <option value="">Todos</option>
                        <option value="PENDENTE" {{ request('status') === 'PENDENTE' ? 'selected' : '' }}>Pendente</option>
                        <option value="PAGA" {{ request('status') === 'PAGA' ? 'selected' : '' }}>Paga</option>
                        <option value="EXPIRADA" {{ request('status') === 'EXPIRADA' ? 'selected' : '' }}>Expirada</option>
                    </select>
                </div>

                <div>
                    <label for="data_inicio" class="block text-sm font-medium text-gray-700">Data Início</label>
                    <input type="date"
                           name="data_inicio"
                           id="data_inicio"
                           value="{{ request('data_inicio') }}"
                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="data_fim" class="block text-sm font-medium text-gray-700">Data Fim</label>
                    <input type="date"
                           name="data_fim"
                           id="data_fim"
                           value="{{ request('data_fim') }}"
                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div class="flex items-end">
                    <button type="submit"
                            class="w-full inline-flex justify-center items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        <i class="fas fa-search mr-2"></i>
                        Filtrar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Cobranças List -->
    <div class="bg-white shadow overflow-hidden sm:rounded-md">
        <ul class="divide-y divide-gray-200">
            @forelse($cobrancas as $cobranca)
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
                                            TXID: {{ $cobranca->txid ?? 'N/A' }}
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
                                        </div>
                                    </div>
                                    <i class="fas fa-chevron-right text-gray-400 ml-4"></i>
                                </div>
                            </div>
                        </div>
                    </a>
                </li>
            @empty
                <li class="px-4 py-8 text-center">
                    <i class="fas fa-receipt text-gray-400 text-4xl mb-4"></i>
                    <p class="text-gray-500">Nenhuma cobrança encontrada</p>
                    @if(request()->hasAny(['status', 'data_inicio', 'data_fim']))
                        <a href="{{ route('cobrancas.index') }}" class="text-blue-600 hover:text-blue-500 mt-2 inline-block">
                            Limpar filtros
                        </a>
                    @else
                        <a href="{{ route('cobrancas.create') }}" class="text-blue-600 hover:text-blue-500 mt-2 inline-block">
                            Criar primeira cobrança
                        </a>
                    @endif
                </li>
            @endforelse
        </ul>
    </div>

    <!-- Pagination -->
    @if($cobrancas->hasPages())
        <div class="bg-white px-4 py-3 flex items-center justify-between border-t border-gray-200 sm:px-6">
            <div class="flex-1 flex justify-between sm:hidden">
                @if($cobrancas->onFirstPage())
                    <span class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-500 bg-white cursor-not-allowed">
                        Anterior
                    </span>
                @else
                    <a href="{{ $cobrancas->previousPageUrl() }}" class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                        Anterior
                    </a>
                @endif

                @if($cobrancas->hasMorePages())
                    <a href="{{ $cobrancas->nextPageUrl() }}" class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                        Próximo
                    </a>
                @else
                    <span class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-500 bg-white cursor-not-allowed">
                        Próximo
                    </span>
                @endif
            </div>
            <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm text-gray-700">
                        Mostrando
                        <span class="font-medium">{{ $cobrancas->firstItem() }}</span>
                        até
                        <span class="font-medium">{{ $cobrancas->lastItem() }}</span>
                        de
                        <span class="font-medium">{{ $cobrancas->total() }}</span>
                        resultados
                    </p>
                </div>
                <div>
                    {{ $cobrancas->links() }}
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
