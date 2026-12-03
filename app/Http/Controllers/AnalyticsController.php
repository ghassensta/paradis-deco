<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\TrafficSource;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Analytique des ventes : sources de commande (Facebook, Instagram, Google…),
 * campagnes, pages d'arrivée, gouvernorats, heures et fidélité client.
 * Le chiffre d'affaires exclut les commandes annulées.
 */
class AnalyticsController extends Controller
{
    private const PERIODS = ['7' => '7 jours', '30' => '30 jours', '90' => '90 jours', '365' => '12 mois'];

    public function index(Request $request)
    {
        [$start, $end, $period] = $this->period($request);
        $cancelledId = (int) (DB::table('statuts')->where('name', 'like', '%nnul%')->value('id') ?? 0);

        // Toutes les commandes de la période (annulées comprises, pour le taux).
        $orders = Order::query()
            ->whereBetween('created_at', [$start, $end])
            ->get(['id', 'client_id', 'statut_id', 'city', 'source', 'utm_source', 'utm_medium', 'utm_campaign', 'landing_page', 'total_ttc', 'created_at']);

        $valid = $orders->where('statut_id', '!=', $cancelledId)->values();
        $cancelled = $orders->count() - $valid->count();
        $revenue = (float) $valid->sum('total_ttc');

        // Clients ayant déjà commandé avant leur commande de la période.
        $returningIds = $valid->isEmpty() ? collect() : Order::query()
            ->whereIn('client_id', $valid->pluck('client_id')->unique())
            ->where('created_at', '<', $start)
            ->where('statut_id', '!=', $cancelledId)
            ->distinct()
            ->pluck('client_id');

        $kpis = [
            'revenue' => $revenue,
            'orders' => $valid->count(),
            'basket' => $valid->count() ? $revenue / $valid->count() : 0,
            'customers' => $valid->pluck('client_id')->unique()->count(),
            'cancel_rate' => $orders->count() ? $cancelled / $orders->count() * 100 : 0,
            'tracked_rate' => $valid->count() ? $valid->whereNotNull('source')->count() / $valid->count() * 100 : 0,
            'returning' => $returningIds->count(),
        ];

        return view('admin.analytics.index', [
            'period' => $period,
            'periods' => self::PERIODS,
            'start' => $start,
            'end' => $end,
            'kpis' => $kpis,
            'daily' => $this->daily($valid, $start, $end),
            'sources' => $this->bySource($orders, $cancelledId, $revenue),
            'campaigns' => $this->byCampaign($valid),
            'landings' => $this->byLanding($valid),
            'cities' => $this->byCity($valid),
            'hours' => $this->byHour($valid),
            'shopUrl' => url('/'),
        ]);
    }

    /** Période : 7 / 30 / 90 / 365 jours, ou dates personnalisées (du / au). */
    private function period(Request $request): array
    {
        $from = $request->query('du');
        $to = $request->query('au');

        if ($from && $to && strtotime($from) && strtotime($to)) {
            $start = CarbonImmutable::parse($from)->startOfDay();
            $end = CarbonImmutable::parse($to)->endOfDay();
            if ($start->greaterThan($end)) {
                [$start, $end] = [$end->startOfDay(), $start->endOfDay()];
            }

            return [$start, $end, 'custom'];
        }

        $days = array_key_exists((string) $request->query('periode'), self::PERIODS) ? (int) $request->query('periode') : 30;
        $end = CarbonImmutable::now()->endOfDay();

        return [$end->subDays($days - 1)->startOfDay(), $end, (string) $days];
    }

    private function daily(Collection $valid, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $byDay = $valid->groupBy(fn ($o) => $o->created_at->format('Y-m-d'));
        $labels = $revenue = $count = [];

        for ($day = $start; $day->lessThanOrEqualTo($end); $day = $day->addDay()) {
            $key = $day->format('Y-m-d');
            $labels[] = $day->format('d/m');
            $revenue[] = round((float) ($byDay[$key] ?? collect())->sum('total_ttc'), 3);
            $count[] = ($byDay[$key] ?? collect())->count();
        }

        return compact('labels', 'revenue', 'count');
    }

    private function bySource(Collection $orders, int $cancelledId, float $totalRevenue): Collection
    {
        return $orders->groupBy(fn ($o) => $o->source ?: 'unknown')
            ->map(function (Collection $group, string $key) use ($cancelledId, $totalRevenue) {
                $valid = $group->where('statut_id', '!=', $cancelledId);
                $revenue = (float) $valid->sum('total_ttc');

                return [
                    'key' => $key,
                    'label' => $key === 'unknown' ? 'Non suivie (avant le suivi)' : TrafficSource::label($key),
                    'color' => TrafficSource::color($key === 'unknown' ? null : $key),
                    'orders' => $valid->count(),
                    'revenue' => $revenue,
                    'basket' => $valid->count() ? $revenue / $valid->count() : 0,
                    'share' => $totalRevenue > 0 ? $revenue / $totalRevenue * 100 : 0,
                    'cancel_rate' => $group->count() ? ($group->count() - $valid->count()) / $group->count() * 100 : 0,
                ];
            })
            ->sortByDesc('revenue')
            ->values();
    }

    private function byCampaign(Collection $valid): Collection
    {
        return $valid->filter(fn ($o) => $o->utm_campaign || $o->utm_source)
            ->groupBy(fn ($o) => implode('|', [$o->utm_source ?: '—', $o->utm_medium ?: '—', $o->utm_campaign ?: '—']))
            ->map(function (Collection $group, string $key) {
                [$source, $medium, $campaign] = explode('|', $key);

                return [
                    'source' => $source,
                    'medium' => $medium,
                    'campaign' => $campaign,
                    'orders' => $group->count(),
                    'revenue' => (float) $group->sum('total_ttc'),
                ];
            })
            ->sortByDesc('revenue')
            ->take(15)
            ->values();
    }

    private function byLanding(Collection $valid): Collection
    {
        return $valid->whereNotNull('landing_page')
            ->groupBy('landing_page')
            ->map(fn (Collection $group, string $page) => [
                'page' => $page,
                'orders' => $group->count(),
                'revenue' => (float) $group->sum('total_ttc'),
            ])
            ->sortByDesc('orders')
            ->take(10)
            ->values();
    }

    private function byCity(Collection $valid): Collection
    {
        return $valid->groupBy(fn ($o) => $o->city ?: 'Non renseigné')
            ->map(fn (Collection $group, string $city) => [
                'city' => $city,
                'orders' => $group->count(),
                'revenue' => (float) $group->sum('total_ttc'),
            ])
            ->sortByDesc('orders')
            ->take(10)
            ->values();
    }

    private function byHour(Collection $valid): array
    {
        $counts = array_fill(0, 24, 0);
        foreach ($valid as $order) {
            $counts[(int) $order->created_at->format('G')]++;
        }

        return $counts;
    }
}
