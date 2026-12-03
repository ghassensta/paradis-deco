@extends('admin.layouts.app')

@section('content')
    @php $dt = fn ($v) => number_format((float) $v, 3, ',', ' ') . ' DT'; @endphp

    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="fw-bold mb-1">Factures</h4>
                <p class="text-muted mb-0">Factures sans TVA : total = produits + livraison. Numérotation continue par année.</p>
            </div>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newInvoiceModal">
                <i class="ti ti-plus me-1"></i> Nouvelle facture
            </button>
        </div>

        @if (session('success'))
            <div class="alert alert-success d-flex justify-content-between align-items-center">
                <span>{{ session('success') }}</span>
                @if (session('open_invoice'))
                    <a href="{{ route('factures.pdf', session('open_invoice')) }}" target="_blank" class="btn btn-sm btn-success">Ouvrir le PDF</a>
                @endif
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        {{-- Indicateurs sur la sélection en cours --}}
        <div class="row g-4 mb-4">
            <div class="col-sm-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-body">
                        <span class="text-muted d-block mb-1">Factures</span>
                        <h3 class="mb-0">{{ $totals->count }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-body">
                        <span class="text-muted d-block mb-1">Montant facturé</span>
                        <h3 class="mb-0">{{ $dt($totals->amount) }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-body">
                        <span class="text-muted d-block mb-1">Commandes à facturer</span>
                        <h3 class="mb-0">{{ $billableOrders->count() }}</h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body border-bottom">
                <form method="GET" action="{{ route('factures.index') }}" class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label" for="q">Recherche</label>
                        <input type="search" id="q" name="q" value="{{ $search }}" class="form-control"
                               placeholder="N° de facture, client, téléphone ou n° de commande">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="mois">Mois</label>
                        <input type="month" id="mois" name="mois" value="{{ $month }}" class="form-control">
                    </div>
                    <div class="col-md-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Filtrer</button>
                        @if ($search !== '' || $month)
                            <a href="{{ route('factures.index') }}" class="btn btn-label-secondary">Réinitialiser</a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>N° facture</th>
                            <th>Date</th>
                            <th>Client</th>
                            <th>Commande</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($invoices as $invoice)
                            <tr>
                                <td class="fw-semibold">{{ $invoice->number }}</td>
                                <td>{{ $invoice->issued_at->format('d/m/Y') }}</td>
                                <td>
                                    {{ $invoice->customer_name }}
                                    @if ($invoice->customer_phone)
                                        <div class="text-muted small">{{ $invoice->customer_phone }}</div>
                                    @endif
                                </td>
                                <td>{{ optional($invoice->order)->numero_commande ?? '—' }}</td>
                                <td class="text-end fw-semibold">{{ $dt($invoice->total) }}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('factures.pdf', $invoice) }}" target="_blank" class="btn btn-sm btn-label-primary">
                                        <i class="ti ti-eye me-1"></i> Voir
                                    </a>
                                    <a href="{{ route('factures.pdf', [$invoice, 'download' => 1]) }}" class="btn btn-sm btn-label-secondary">
                                        <i class="ti ti-download me-1"></i> PDF
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-5">
                                    Aucune facture{{ $search !== '' || $month ? ' pour ces critères' : ' pour le moment' }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($invoices->hasPages())
                <div class="card-body border-top">
                    {{ $invoices->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- Émission d'une facture --}}
    <div class="modal fade" id="newInvoiceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('factures.store') }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Nouvelle facture</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    @if ($billableOrders->isEmpty())
                        <p class="text-muted mb-0">Toutes les commandes (hors commandes annulées) ont déjà une facture.</p>
                    @else
                        <label class="form-label" for="order_id">Commande à facturer</label>
                        <select id="order_id" name="order_id" class="form-select" required>
                            <option value="">Choisir une commande…</option>
                            @foreach ($billableOrders as $order)
                                <option value="{{ $order->id }}">
                                    {{ $order->numero_commande }} — {{ $order->client->name ?? 'Client' }} — {{ $dt($order->total_ttc) }} ({{ $order->created_at->format('d/m/Y') }})
                                </option>
                            @endforeach
                        </select>
                        <p class="form-text mb-0">Le numéro de facture est attribué automatiquement. Une commande ne peut avoir qu'une facture.</p>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Annuler</button>
                    @if ($billableOrders->isNotEmpty())
                        <button type="submit" class="btn btn-primary">Émettre la facture</button>
                    @endif
                </div>
            </form>
        </div>
    </div>
@endsection
