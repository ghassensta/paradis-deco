@extends('admin.layouts.app')

@section('content')
    @php
        $dt = fn ($v) => number_format((float) $v, 3, ',', ' ') . ' DT';
        $pct = fn ($v) => number_format((float) $v, 1, ',', ' ') . ' %';
        $maxHour = max(1, max($hours));
    @endphp

    <div class="container-xxl flex-grow-1 container-p-y">
        {{-- En-tête + période --}}
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <h4 class="fw-bold mb-1">Analytique</h4>
                <p class="text-muted mb-0">
                    Du {{ $start->format('d/m/Y') }} au {{ $end->format('d/m/Y') }} · chiffre d'affaires hors commandes annulées, sans TVA.
                </p>
            </div>
            <form method="GET" action="{{ route('analytique.index') }}" class="d-flex flex-wrap gap-2 align-items-end">
                <div class="btn-group" role="group" aria-label="Période">
                    @foreach ($periods as $value => $label)
                        <a href="{{ route('analytique.index', ['periode' => $value]) }}"
                           class="btn btn-sm {{ $period === (string) $value ? 'btn-primary' : 'btn-label-secondary' }}">{{ $label }}</a>
                    @endforeach
                </div>
                <input type="date" name="du" value="{{ $period === 'custom' ? $start->format('Y-m-d') : '' }}" class="form-control form-control-sm" style="width: 150px" aria-label="Du">
                <input type="date" name="au" value="{{ $period === 'custom' ? $end->format('Y-m-d') : '' }}" class="form-control form-control-sm" style="width: 150px" aria-label="Au">
                <button type="submit" class="btn btn-sm btn-primary">Appliquer</button>
            </form>
        </div>

        {{-- Indicateurs --}}
        <div class="row g-4 mb-4">
            @foreach ([
                ['Chiffre d\'affaires', $dt($kpis['revenue']), null],
                ['Commandes', $kpis['orders'], null],
                ['Panier moyen', $dt($kpis['basket']), null],
                ['Clients', $kpis['customers'], $kpis['returning'] . ' fidèle(s) (déjà clients)'],
                ['Taux d\'annulation', $pct($kpis['cancel_rate']), null],
                ['Commandes avec source', $pct($kpis['tracked_rate']), 'Suivi actif depuis le 04/12/2026'],
            ] as [$label, $value, $hint])
                <div class="col-sm-6 col-xl-2">
                    <div class="card h-100">
                        <div class="card-body">
                            <span class="text-muted d-block small mb-1">{{ $label }}</span>
                            <h4 class="mb-0">{{ $value }}</h4>
                            @if ($hint)<span class="text-muted small">{{ $hint }}</span>@endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row g-4 mb-4">
            {{-- Évolution --}}
            <div class="col-xl-8">
                <div class="card h-100">
                    <div class="card-header"><h5 class="mb-0">Chiffre d'affaires et commandes par jour</h5></div>
                    <div class="card-body"><div id="chartDaily"></div></div>
                </div>
            </div>
            {{-- Répartition des sources --}}
            <div class="col-xl-4">
                <div class="card h-100">
                    <div class="card-header"><h5 class="mb-0">Chiffre d'affaires par source</h5></div>
                    <div class="card-body">
                        @if ($sources->sum('revenue') > 0)
                            <div id="chartSources"></div>
                        @else
                            <p class="text-muted mb-0">Aucune vente sur la période.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Sources de commande --}}
        <div class="card mb-4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h5 class="mb-0">Sources des commandes</h5>
                <span class="text-muted small">Origine de la visite : lien publicitaire, réseau social, moteur de recherche ou accès direct</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Source</th>
                            <th class="text-end">Commandes</th>
                            <th class="text-end">Chiffre d'affaires</th>
                            <th class="text-end">Panier moyen</th>
                            <th style="width: 22%">Part du CA</th>
                            <th class="text-end">Annulations</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sources as $row)
                            <tr>
                                <td><span class="d-inline-block rounded-circle me-2" style="width:10px;height:10px;background:{{ $row['color'] }}"></span>{{ $row['label'] }}</td>
                                <td class="text-end">{{ $row['orders'] }}</td>
                                <td class="text-end fw-semibold">{{ $dt($row['revenue']) }}</td>
                                <td class="text-end">{{ $dt($row['basket']) }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height:6px">
                                            <div class="progress-bar" style="width: {{ $row['share'] }}%; background: {{ $row['color'] }}"></div>
                                        </div>
                                        <span class="small text-muted">{{ $pct($row['share']) }}</span>
                                    </div>
                                </td>
                                <td class="text-end">{{ $pct($row['cancel_rate']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Aucune commande sur la période.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="row g-4 mb-4">
            {{-- Campagnes --}}
            <div class="col-xl-7">
                <div class="card h-100">
                    <div class="card-header"><h5 class="mb-0">Campagnes (liens UTM)</h5></div>
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead class="table-light">
                                <tr><th>Campagne</th><th>Source / support</th><th class="text-end">Commandes</th><th class="text-end">CA</th></tr>
                            </thead>
                            <tbody>
                                @forelse ($campaigns as $row)
                                    <tr>
                                        <td class="fw-semibold">{{ $row['campaign'] }}</td>
                                        <td class="text-muted">{{ $row['source'] }} / {{ $row['medium'] }}</td>
                                        <td class="text-end">{{ $row['orders'] }}</td>
                                        <td class="text-end">{{ $dt($row['revenue']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-muted py-4 text-center">Aucune commande issue d'un lien de campagne. Utilisez le générateur ci-dessous pour vos publications.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            {{-- Pages d'arrivée --}}
            <div class="col-xl-5">
                <div class="card h-100">
                    <div class="card-header"><h5 class="mb-0">Pages d'arrivée qui vendent</h5></div>
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead class="table-light"><tr><th>Page</th><th class="text-end">Commandes</th><th class="text-end">CA</th></tr></thead>
                            <tbody>
                                @forelse ($landings as $row)
                                    <tr>
                                        <td class="text-truncate" style="max-width: 240px"><a href="{{ url($row['page']) }}" target="_blank">{{ $row['page'] }}</a></td>
                                        <td class="text-end">{{ $row['orders'] }}</td>
                                        <td class="text-end">{{ $dt($row['revenue']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-muted py-4 text-center">Pas encore de données.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            {{-- Gouvernorats --}}
            <div class="col-xl-5">
                <div class="card h-100">
                    <div class="card-header"><h5 class="mb-0">Gouvernorats</h5></div>
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead class="table-light"><tr><th>Gouvernorat</th><th class="text-end">Commandes</th><th class="text-end">CA</th></tr></thead>
                            <tbody>
                                @forelse ($cities as $row)
                                    <tr><td>{{ $row['city'] }}</td><td class="text-end">{{ $row['orders'] }}</td><td class="text-end">{{ $dt($row['revenue']) }}</td></tr>
                                @empty
                                    <tr><td colspan="3" class="text-muted py-4 text-center">Aucune commande.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            {{-- Heures --}}
            <div class="col-xl-7">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="mb-0">Heures de commande</h5>
                        <span class="text-muted small">Utile pour programmer vos publications et vos publicités</span>
                    </div>
                    <div class="card-body"><div id="chartHours"></div></div>
                </div>
            </div>
        </div>

        {{-- Générateur de liens suivis --}}
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Générateur de lien suivi</h5>
                <span class="text-muted small">Collez ce lien dans vos publications et publicités : les commandes seront attribuées à la bonne source et à la bonne campagne.</span>
            </div>
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-lg-4">
                        <label class="form-label" for="utmUrl">Page du site</label>
                        <input type="url" id="utmUrl" class="form-control" value="{{ $shopUrl }}">
                    </div>
                    <div class="col-lg-2">
                        <label class="form-label" for="utmSource">Source</label>
                        <select id="utmSource" class="form-select">
                            <option value="facebook|social">Facebook</option>
                            <option value="facebook|paid">Facebook (pub)</option>
                            <option value="instagram|social">Instagram</option>
                            <option value="instagram|paid">Instagram (pub)</option>
                            <option value="tiktok|social">TikTok</option>
                            <option value="tiktok|paid">TikTok (pub)</option>
                            <option value="whatsapp|message">WhatsApp</option>
                            <option value="google|cpc">Google Ads</option>
                            <option value="newsletter|email">E-mail</option>
                        </select>
                    </div>
                    <div class="col-lg-3">
                        <label class="form-label" for="utmCampaign">Nom de la campagne</label>
                        <input type="text" id="utmCampaign" class="form-control" placeholder="ex. soldes-hiver">
                    </div>
                    <div class="col-lg-3">
                        <button type="button" id="utmCopy" class="btn btn-primary w-100">Copier le lien</button>
                    </div>
                    <div class="col-12">
                        <input type="text" id="utmResult" class="form-control bg-light" readonly aria-label="Lien généré">
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script src="{{ asset('assets/vendor/libs/apex-charts/apexcharts.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const gold = '#dfb54e', ink = '#1c1b19';
            const fmt = v => Number(v).toLocaleString('fr-TN', { minimumFractionDigits: 0, maximumFractionDigits: 3 }) + ' DT';

            if (window.ApexCharts) {
                const daily = @json($daily);
                new ApexCharts(document.querySelector('#chartDaily'), {
                    chart: { type: 'line', height: 300, toolbar: { show: false }, fontFamily: 'inherit' },
                    series: [
                        { name: 'Chiffre d\'affaires', type: 'column', data: daily.revenue },
                        { name: 'Commandes', type: 'line', data: daily.count },
                    ],
                    colors: [gold, ink],
                    stroke: { width: [0, 2], curve: 'smooth' },
                    plotOptions: { bar: { borderRadius: 3, columnWidth: '55%' } },
                    labels: daily.labels,
                    xaxis: { tickAmount: Math.min(daily.labels.length, 12), labels: { rotate: 0 } },
                    yaxis: [
                        { labels: { formatter: v => Math.round(v) + ' DT' } },
                        { opposite: true, labels: { formatter: v => Math.round(v) } },
                    ],
                    tooltip: { shared: true, y: { formatter: (v, o) => o.seriesIndex === 0 ? fmt(v) : v } },
                    dataLabels: { enabled: false },
                    legend: { position: 'top' },
                }).render();

                const sources = @json($sources->where('revenue', '>', 0)->values());
                const sourcesEl = document.querySelector('#chartSources');
                if (sourcesEl && sources.length) {
                    new ApexCharts(sourcesEl, {
                        chart: { type: 'donut', height: 300, fontFamily: 'inherit' },
                        series: sources.map(s => Number(s.revenue.toFixed(3))),
                        labels: sources.map(s => s.label),
                        colors: sources.map(s => s.color),
                        legend: { position: 'bottom' },
                        dataLabels: { formatter: v => v.toFixed(0) + ' %' },
                        tooltip: { y: { formatter: fmt } },
                    }).render();
                }

                new ApexCharts(document.querySelector('#chartHours'), {
                    chart: { type: 'bar', height: 260, toolbar: { show: false }, fontFamily: 'inherit' },
                    series: [{ name: 'Commandes', data: @json($hours) }],
                    colors: [gold],
                    plotOptions: { bar: { borderRadius: 3, columnWidth: '60%' } },
                    xaxis: { categories: Array.from({ length: 24 }, (_, h) => h + 'h') },
                    yaxis: { labels: { formatter: v => Math.round(v) } },
                    dataLabels: { enabled: false },
                }).render();
            }

            /* Générateur de lien suivi (UTM) */
            const url = document.getElementById('utmUrl');
            const source = document.getElementById('utmSource');
            const campaign = document.getElementById('utmCampaign');
            const result = document.getElementById('utmResult');
            const slug = v => v.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '');

            const build = () => {
                try {
                    const link = new URL(url.value.trim());
                    const [src, medium] = source.value.split('|');
                    link.searchParams.set('utm_source', src);
                    link.searchParams.set('utm_medium', medium);
                    if (campaign.value.trim()) link.searchParams.set('utm_campaign', slug(campaign.value));
                    else link.searchParams.delete('utm_campaign');
                    result.value = link.toString();
                } catch (e) {
                    result.value = 'Adresse de page invalide';
                }
            };
            [url, source, campaign].forEach(el => el.addEventListener('input', build));
            build();

            document.getElementById('utmCopy').addEventListener('click', async (e) => {
                build();
                try { await navigator.clipboard.writeText(result.value); } catch (err) { result.select(); document.execCommand('copy'); }
                e.target.textContent = 'Lien copié ✓';
                setTimeout(() => { e.target.textContent = 'Copier le lien'; }, 2000);
            });
        });
    </script>
@endsection
