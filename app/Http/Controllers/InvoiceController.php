<?php

namespace App\Http\Controllers;

use App\Models\Configuration;
use App\Models\Invoice;
use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/**
 * Factures (administration) : liste, recherche, émission depuis une commande
 * et PDF. Aucune TVA : total = produits + livraison.
 */
class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $month = $request->query('mois');   // format AAAA-MM

        $query = Invoice::query()->with('order:id,numero_commande');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('number', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_phone', 'like', "%{$search}%")
                  ->orWhereHas('order', fn ($o) => $o->where('numero_commande', 'like', "%{$search}%"));
            });
        }

        if (is_string($month) && preg_match('/^\d{4}-\d{2}$/', $month)) {
            [$y, $m] = explode('-', $month);
            $query->whereYear('issued_at', $y)->whereMonth('issued_at', $m);
        }

        $totals = (clone $query)->selectRaw('COUNT(*) AS count, COALESCE(SUM(total), 0) AS amount')->first();

        $invoices = $query->orderByDesc('issued_at')->orderByDesc('id')->paginate(20)->withQueryString();

        // Commandes facturables : sans facture et non annulées.
        $billableOrders = Order::with(['client:id,name', 'statut:id,name'])
            ->doesntHave('invoice')
            ->latest()
            ->take(200)
            ->get()
            ->filter(fn (Order $order) => Invoice::isInvoiceable($order))
            ->values();

        return view('admin.invoices.index', compact('invoices', 'totals', 'billableOrders', 'search', 'month'));
    }

    /** Émet la facture d'une commande (ou retrouve celle déjà émise). */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
        ], [
            'order_id.required' => 'Choisissez une commande.',
            'order_id.exists' => 'Commande introuvable.',
        ]);

        $order = Order::with('statut')->findOrFail($validated['order_id']);

        if (! Invoice::isInvoiceable($order)) {
            return back()->with('error', "La commande {$order->numero_commande} est annulée : elle ne peut pas être facturée.");
        }

        $alreadyIssued = $order->invoice()->exists();
        $invoice = Invoice::issueFor($order);

        return redirect()
            ->route('factures.index')
            ->with('success', $alreadyIssued
                ? "La commande {$order->numero_commande} a déjà la facture {$invoice->number}."
                : "Facture {$invoice->number} émise pour la commande {$order->numero_commande}.")
            ->with('open_invoice', $invoice->id);
    }

    /** PDF de la facture : affiché dans le navigateur, ou téléchargé avec ?download=1. */
    public function pdf(Request $request, Invoice $facture)
    {
        $pdf = Pdf::loadView('pdf.facture', [
            'doc' => self::documentFromInvoice($facture),
        ]);

        $filename = "facture-{$facture->number}.pdf";

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }

    /** Données communes du gabarit PDF à partir d'une facture. */
    public static function documentFromInvoice(Invoice $invoice): array
    {
        return [
            'type' => 'Facture',
            'number' => $invoice->number,
            'date' => $invoice->issued_at->format('d/m/Y'),
            'order_number' => optional($invoice->order)->numero_commande,
            'customer' => [
                'name' => $invoice->customer_name,
                'phone' => $invoice->customer_phone,
                'email' => $invoice->customer_email,
                'address' => collect([$invoice->customer_address, $invoice->customer_city])->filter()->implode(', '),
            ],
            'lines' => $invoice->lines,
            'subtotal' => (float) $invoice->subtotal,
            'shipping' => (float) $invoice->shipping_cost,
            'total' => (float) $invoice->total,
            'company' => self::company(),
        ];
    }

    /** Coordonnées de la boutique, depuis la configuration. */
    public static function company(): array
    {
        $config = Configuration::first();
        $logo = public_path('assets/img/cover-image-removebg-preview.png');

        return [
            'name' => $config->site_name ?? 'Paradis Déco',
            'address' => collect([$config->address ?? null, $config->city ?? null, 'Tunisie'])->filter()->implode(', '),
            'phone' => $config->support_phone ?? null,
            'email' => $config->support_email ?? null,
            'logo' => is_file($logo) ? $logo : null,
        ];
    }
}
