<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class CobrancaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('cobrancas.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('cobrancas.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // TODO: Implementar criação de cobrança
        return redirect()->route('cobrancas.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return view('cobrancas.show', compact('id'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        return view('cobrancas.edit', compact('id'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        // TODO: Implementar atualização de cobrança
        return redirect()->route('cobrancas.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        // TODO: Implementar exclusão de cobrança
        return redirect()->route('cobrancas.index');
    }

    /**
     * Retorna o status de uma cobrança
     */
    public function status(string $id)
    {
        // TODO: Implementar consulta de status na API Nuvende
        return response()->json(['status' => 'pending']);
    }

    /**
     * Retorna o QR Code de uma cobrança
     */
    public function qrCode(string $id)
    {
        // TODO: Implementar geração de QR Code
        return response()->json(['qr_code' => '']);
    }

    /**
     * Lista cobranças (API)
     */
    public function list(Request $request)
    {
        // TODO: Implementar listagem de cobranças
        return response()->json([]);
    }
}

