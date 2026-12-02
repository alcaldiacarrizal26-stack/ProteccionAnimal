@extends('director.layout')

@section('title', 'Informe de gestión')

@section('content')
<style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
:root{--pa-green:#247448;--pa-green-dark:#155638;--pa-pale:#eaf4ed;--pa-gold:#d6a83b;--pa-ink:#24342b;--pa-muted:#68766d;--pa-line:#d9e4dc}
.report-screen-head{display:flex;justify-content:space-between;align-items:flex-start;gap:18px;flex-wrap:wrap;margin-bottom:20px}.report-period-form{display:flex;align-items:end;gap:10px;flex-wrap:wrap;margin-top:14px}.report-period-form label{display:grid;gap:5px;font-size:.86rem;font-weight:700;color:#334155}.report-period-form input{padding:9px 11px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#0f172a}.report-document{max-width:1100px;margin:0 auto;background:#fff;color:var(--pa-ink);border:1px solid #dce5de;box-shadow:0 12px 35px #163d2810;padding:clamp(18px,3vw,42px);font-family:Arial,Helvetica,sans-serif}.report-cover{display:grid;grid-template-columns:100px 1fr 100px;gap:20px;align-items:center;text-align:center;padding:22px 10px 25px;border-bottom:4px solid var(--pa-green);position:relative}.report-cover:after{content:'';position:absolute;bottom:-8px;left:0;width:100%;height:1px;background:var(--pa-gold)}.report-cover img{width:88px;height:88px;object-fit:contain;margin:auto}.report-cover .eyebrow{margin:0;color:var(--pa-green);font-weight:800;text-transform:uppercase;letter-spacing:.12em;font-size:.76rem}.report-cover h1{font-size:clamp(1.5rem,3vw,2.5rem);line-height:1.12;margin:8px 0;color:var(--pa-green-dark);text-transform:uppercase}.report-cover .period{font-size:1rem;font-weight:800;margin:0}.report-cover .institution{font-size:.86rem;color:var(--pa-muted);margin:5px 0 0}.report-meta{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:20px 0}.report-meta div{background:#f5f8f5;border-left:3px solid var(--pa-gold);padding:10px 12px}.report-meta small{display:block;text-transform:uppercase;letter-spacing:.06em;font-size:.68rem;font-weight:800;color:var(--pa-muted);margin-bottom:4px}.report-meta strong{font-size:.9rem}.report-section{margin:26px 0;break-inside:avoid}.report-section-title{display:flex;align-items:center;gap:12px;margin:0 0 13px;padding-bottom:9px;border-bottom:1px solid var(--pa-line);color:var(--pa-green-dark);font-size:1.05rem;text-transform:uppercase;letter-spacing:.035em}.report-section-title:before{content:'';width:7px;height:23px;background:var(--pa-green);border-radius:2px;flex:0 0 auto}.report-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.report-kpi{border:1px solid var(--pa-line);border-top:4px solid var(--pa-green);padding:16px 14px;background:linear-gradient(180deg,#f8fbf8,#fff);min-height:105px}.report-kpi:nth-child(2){border-top-color:#4b8c69}.report-kpi:nth-child(3){border-top-color:var(--pa-gold)}.report-kpi:nth-child(4){border-top-color:#6b8e7b}.report-kpi span{display:block;font-size:.76rem;line-height:1.35;color:var(--pa-muted);font-weight:700;text-transform:uppercase}.report-kpi strong{display:block;font-size:2rem;color:var(--pa-green-dark);margin-top:8px}.report-note{font-size:.8rem;color:var(--pa-muted);margin:10px 0 0;line-height:1.5}.report-table-wrap{overflow-x:auto;border:1px solid var(--pa-line);border-radius:4px}.report-table-wrap table{width:100%;border-collapse:collapse;font-size:.84rem}.report-table-wrap th{background:var(--pa-green);color:#fff;text-align:left;padding:10px 11px;font-size:.72rem;text-transform:uppercase;letter-spacing:.04em}.report-table-wrap td{padding:9px 11px;border-bottom:1px solid #e7eee8;vertical-align:top}.report-table-wrap tbody tr:nth-child(even){background:#f6f9f6}.report-table-wrap tbody tr:last-child td{border-bottom:0}.report-table-wrap .empty{text-align:center;color:var(--pa-muted);font-style:italic;padding:18px}.report-two-col{display:grid;grid-template-columns:1fr 1fr;gap:14px}.report-panel{border:1px solid var(--pa-line);padding:14px;background:#fbfdfb}.report-panel h3{font-size:.9rem;color:var(--pa-green-dark);margin:0 0 12px}.report-chart-row{margin:12px 0}.report-chart-label{display:flex;justify-content:space-between;gap:10px;font-size:.84rem;margin-bottom:6px}.report-chart-label strong{color:var(--pa-green-dark)}.report-bar-track{height:9px;background:#e8eee9;border-radius:20px;overflow:hidden}.report-bar{height:100%;border-radius:20px;background:var(--pa-green)}.report-bar.negative{background:#b9574f}.report-bar.pending{background:var(--pa-gold)}.report-assessment ul{margin:0;padding-left:18px;font-size:.86rem;line-height:1.7}.report-status{display:inline-block;border-radius:20px;padding:4px 9px;font-size:.7rem;font-weight:800;background:#e4f3e8;color:#21633b;text-transform:uppercase}.report-status.pending{background:#fff2cc;color:#805d00}.report-footer{border-top:2px solid var(--pa-green);margin-top:32px;padding-top:14px;display:flex;justify-content:space-between;gap:20px;align-items:end;font-size:.8rem;color:var(--pa-muted)}.report-footer strong{display:block;color:var(--pa-ink);font-size:.9rem}.report-caption{font-size:.72rem;color:var(--pa-muted);margin:8px 0 0}
.report-analytics-grid{display:grid;grid-template-columns:1.15fr .85fr;gap:14px;margin-top:16px}.report-analytics-card{border:1px solid var(--pa-line);background:#fbfdfb;padding:16px;border-radius:5px;min-width:0}.report-analytics-card h3{font-size:.93rem;color:var(--pa-green-dark);margin:0 0 6px}.report-analytics-card .sub{font-size:.77rem;color:var(--pa-muted);line-height:1.45;margin:0 0 14px}.report-hbar{margin:14px 0}.report-hbar-head{display:flex;justify-content:space-between;gap:10px;font-size:.81rem;margin-bottom:6px}.report-hbar-head span{color:var(--pa-ink)}.report-hbar-head strong{color:var(--pa-green-dark);white-space:nowrap}.report-hbar-track{height:12px;background:#e8eee9;border-radius:20px;overflow:hidden}.report-hbar-fill{height:100%;min-width:0;background:var(--pa-green);border-radius:20px}.report-hbar-fill.alt{background:#d6a83b}.report-hbar-fill.blue{background:#5686a6}.report-hbar-fill.red{background:#b9574f}.report-donut-wrap{display:flex;align-items:center;justify-content:center;gap:20px;flex-wrap:wrap}.report-donut{width:164px;height:164px;max-width:100%;border-radius:50%;position:relative;flex:0 0 auto}.report-donut:after{content:'';position:absolute;inset:29%;background:#fff;border-radius:50%;border:1px solid #edf1ed}.report-donut-legend{display:grid;gap:9px;min-width:145px;flex:1}.report-legend-item{display:grid;grid-template-columns:10px 1fr auto;gap:7px;align-items:center;font-size:.78rem}.report-legend-dot{width:10px;height:10px;border-radius:2px}.report-legend-item strong{white-space:nowrap;color:var(--pa-green-dark)}.report-analysis-text{margin-top:14px;padding:13px 15px;background:#f2f7f3;border-left:4px solid var(--pa-gold);font-size:.85rem;line-height:1.65}.report-analysis-text p{margin:0 0 8px}.report-analysis-text p:last-child{margin-bottom:0}.report-analysis-text strong{color:var(--pa-green-dark)}
@media(max-width:700px){.report-analytics-grid{grid-template-columns:1fr}.report-donut{width:145px;height:145px}}
@media print{.report-analytics-card,.report-analysis-text{break-inside:avoid}.report-analytics-grid{gap:8px}.report-analytics-card{padding:10px}.report-donut{width:125px;height:125px}.report-analytics-card h3{font-size:9pt}.report-analytics-card .sub,.report-hbar-head,.report-legend-item,.report-analysis-text{font-size:8pt}}

@media(max-width:700px){.report-cover{grid-template-columns:55px 1fr 55px;gap:8px;padding:14px 0}.report-cover img{width:52px;height:52px}.report-meta{grid-template-columns:1fr}.report-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.report-two-col{grid-template-columns:1fr}.report-footer{align-items:flex-start;flex-direction:column}}
@page{size:A4 portrait;margin:13mm}@media print{body{background:#fff!important}.no-print,.report-screen-head{display:none!important}.report-document{max-width:none;margin:0;border:0;box-shadow:none;padding:0}.report-cover{padding-top:0}.report-section{break-inside:avoid}.report-table-wrap{overflow:visible}.report-table-wrap table{font-size:8.5pt}.report-table-wrap th,.report-table-wrap td{padding:6px 7px}.report-kpi{min-height:80px;padding:10px}.report-kpi strong{font-size:1.5rem}.report-section-title{font-size:10pt}.report-meta{margin:12px 0}.report-footer{margin-top:20px}}
</style>

<div class="d-head report-screen-head no-print">
    <div>
        <h1>Informe de gestión institucional</h1>
        <div class="muted">Formato alineado con el informe trimestral de la Dirección de Protección Animal.</div>
        <form method="GET" action="{{ route('director.estadisticas') }}" class="report-period-form">
            <label>Desde <input type="date" name="fecha_desde" value="{{ $start->format('Y-m-d') }}" required></label>
            <label>Hasta <input type="date" name="fecha_hasta" value="{{ $end->format('Y-m-d') }}" min="{{ $start->format('Y-m-d') }}" required></label>
            <button class="d-btn" type="submit">Generar informe</button>
        </form>
    </div>
    <button class="d-btn" data-print type="button">Imprimir / Guardar PDF</button>
</div>

<article class="report-document">
    <header class="report-cover">
        <img src="{{ asset('images/carrizal.png') }}" alt="Alcaldía del Municipio Carrizal">
        <div>
            <p class="eyebrow">Alcaldía del Municipio Carrizal</p>
            <h1>Informe de gestión</h1>
            <p class="period">Dirección de Protección Animal</p>
            <p class="institution">Período: {{ $start->format('d/m/Y') }} — {{ $end->format('d/m/Y') }}</p>
        </div>
        <img src="{{ asset('images/p_animal.png') }}" alt="Dirección de Protección Animal">
    </header>

    <div class="report-meta">
        <div><small>Período evaluado</small><strong>{{ $start->format('d/m/Y') }} al {{ $end->format('d/m/Y') }}</strong></div>
        <div><small>Fecha de emisión</small><strong>{{ now()->format('d/m/Y H:i') }}</strong></div>
        <div><small>Responsable</small><strong>{{ auth()->user()->nombre }} {{ auth()->user()->apellido }}</strong></div>
    </div>

    <section class="report-section">
        <h2 class="report-section-title">Resumen de atención del período</h2>
        <div class="report-kpis">
            <div class="report-kpi"><span>Atenciones veterinarias registradas</span><strong>{{ number_format($veterinaryTotal) }}</strong></div>
            <div class="report-kpi"><span>Esterilizaciones registradas</span><strong>{{ number_format($sterilizationTotal) }}</strong></div>
            <div class="report-kpi"><span>Asesorías / denuncias recibidas</span><strong>{{ number_format($caseTotal) }}</strong></div>
            <div class="report-kpi"><span>Vacunaciones antirrábicas</span><strong>{{ number_format($vaccinationTotal) }}</strong></div>
        </div>
        <p class="report-note">Los totales se calculan con los registros guardados en el sistema dentro del período seleccionado. Son actividades registradas individualmente; no equivalen necesariamente a participantes únicos ni a jornadas realizadas.</p>
    </section>


    @php
        $activityMetrics = [
            ['label' => 'Atenciones veterinarias', 'value' => (int) $veterinaryTotal, 'color' => '#247448'],
            ['label' => 'Esterilizaciones', 'value' => (int) $sterilizationTotal, 'color' => '#d6a83b'],
            ['label' => 'Reportes ciudadanos', 'value' => (int) $caseTotal, 'color' => '#5686a6'],
            ['label' => 'Vacunaciones antirrábicas', 'value' => (int) $vaccinationTotal, 'color' => '#7b6aa6'],
            ['label' => 'Campañas registradas', 'value' => (int) $campaignTotal, 'color' => '#d17b50'],
        ];
        $activityTotal = array_sum(array_column($activityMetrics, 'value'));
        $activityMaximum = max(array_column($activityMetrics, 'value') ?: [0]);
        $leadingActivity = collect($activityMetrics)->sortByDesc('value')->first();
        $leadingShare = $activityTotal > 0 ? round(($leadingActivity['value'] / $activityTotal) * 100, 1) : 0;

        // La dona representa únicamente el estado de los reportes ciudadanos; no repite la composición de actividades.
        $caseResolvedCount = $caseItems->filter(fn ($item) => strtolower((string) $item->estado) === 'resuelto')->count();
        $casePendingCount = $caseItems->filter(fn ($item) => strtolower((string) $item->estado) === 'pendiente')->count();
        $caseRejectedCount = $caseItems->filter(fn ($item) => in_array(strtolower((string) $item->estado), ['rechazada', 'rechazado'], true))->count();
        $caseOtherCount = max(0, $caseTotal - $caseResolvedCount - $casePendingCount - $caseRejectedCount);
        $caseStatusMetrics = [
            ['label' => 'Resueltos', 'value' => $caseResolvedCount, 'color' => '#247448'],
            ['label' => 'Pendientes', 'value' => $casePendingCount, 'color' => '#d6a83b'],
            ['label' => 'Rechazados', 'value' => $caseRejectedCount, 'color' => '#b9574f'],
            ['label' => 'Otros estados', 'value' => $caseOtherCount, 'color' => '#8a9a90'],
        ];
        $caseDonutTotal = array_sum(array_column($caseStatusMetrics, 'value'));
        $donutStops = [];
        $donutCursor = 0;
        foreach ($caseStatusMetrics as $metric) {
            $share = $caseDonutTotal > 0 ? ($metric['value'] / $caseDonutTotal) * 100 : 0;
            $donutStops[] = $metric['color'].' '.$donutCursor.'% '.($donutCursor + $share).'%';
            $donutCursor += $share;
        }
        $donutStyle = $caseDonutTotal > 0 ? 'conic-gradient('.implode(', ', $donutStops).')' : 'conic-gradient(#e8eee9 0% 100%)';
        $caseResolvedPercent = $caseTotal > 0 ? round($caseResolvedCount / $caseTotal * 100, 1) : 0;

        // Tendencia mensual: muestra el volumen total por mes, distinto del gráfico comparativo por área.
        $monthlyActivity = [];
        $monthCursor = $start->copy()->startOfMonth();
        $lastMonth = $end->copy()->startOfMonth();
        while ($monthCursor->lte($lastMonth) && count($monthlyActivity) < 24) {
            $monthKey = $monthCursor->format('Y-m');
            $monthlyActivity[] = [
                'label' => ucfirst($monthCursor->locale('es')->translatedFormat('M y')),
                'value' => $veterinaryItems->filter(fn ($item) => \Carbon\Carbon::parse($item->attended_at)->format('Y-m') === $monthKey)->count()
                    + $sterilizationItems->filter(fn ($item) => \Carbon\Carbon::parse($item->sterilized_at)->format('Y-m') === $monthKey)->count()
                    + $vaccinationItems->filter(fn ($item) => \Carbon\Carbon::parse($item->vaccinated_at)->format('Y-m') === $monthKey)->count()
                    + $caseItems->filter(fn ($item) => \Carbon\Carbon::parse($item->created_at)->format('Y-m') === $monthKey)->count()
                    + $campaignItems->filter(fn ($item) => \Carbon\Carbon::parse($item->created_at)->format('Y-m') === $monthKey)->count(),
            ];
            $monthCursor->addMonth();
        }
        $monthlyMaximum = max(array_column($monthlyActivity, 'value') ?: [0]);
        $monthlyTotal = array_sum(array_column($monthlyActivity, 'value'));
        $bestMonth = collect($monthlyActivity)->sortByDesc('value')->first();
    @endphp

    <style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        @foreach ($activityMetrics as $index => $metric)
            .report-activity-{{ $index }} { width: {{ $activityMaximum > 0 ? ($metric['value'] / $activityMaximum) * 100 : 0 }}%; background: {{ $metric['color'] }}; }
        @endforeach
        .report-donut { background: {{ $donutStyle }}; }
        @foreach ($caseStatusMetrics as $index => $metric)
            .report-legend-color-{{ $index }} { background: {{ $metric['color'] }}; }
        @endforeach
        @foreach ($monthlyActivity as $index => $month)
            .report-month-{{ $index }} { width: {{ $monthlyMaximum > 0 ? ($month['value'] / $monthlyMaximum) * 100 : 0 }}%; }
        @endforeach
    </style>

    <section class="report-section">
        <h2 class="report-section-title">Análisis gráfico de resultados</h2>
        <p class="report-note">Los gráficos presentan tres perspectivas diferentes: comparación por área de trabajo, distribución del estado de los reportes y evolución mensual de la actividad. Las cifras corresponden a registros del sistema durante el período elegido y no equivalen necesariamente a animales únicos ni a personas beneficiadas.</p>
        <div class="report-analytics-grid">
            <div class="report-analytics-card">
                <h3>Gráfico de barras · Actividad por área</h3>
                <p class="sub">Compara cuántos registros se generaron en cada módulo operativo.</p>
                @foreach($activityMetrics as $metric)
                    <div class="report-hbar">
                        <div class="report-hbar-head"><span>{{ $metric['label'] }}</span><strong>{{ number_format($metric['value']) }}</strong></div>
                        <div class="report-hbar-track"><div class="report-hbar-fill report-activity-{{ $loop->index }}"></div></div>
                    </div>
                @endforeach
            </div>
            <div class="report-analytics-card">
                <h3>Gráfico de dona · Estado de reportes</h3>
                <p class="sub">Muestra cómo se distribuyen los reportes ciudadanos según su estado registrado.</p>
                <div class="report-donut-wrap">
                    <div class="report-donut" role="img" aria-label="Distribución de reportes ciudadanos por estado"></div>
                    <div class="report-donut-legend">
                        @foreach($caseStatusMetrics as $metric)
                            @php($metricPercent = $caseDonutTotal > 0 ? round($metric['value'] / $caseDonutTotal * 100, 1) : 0)
                            <div class="report-legend-item"><span class="report-legend-dot report-legend-color-{{ $loop->index }}"></span><span>{{ $metric['label'] }}</span><strong>{{ number_format($metric['value']) }} · {{ $metricPercent }}%</strong></div>
                        @endforeach
                    </div>
                </div>
                <p class="report-caption">Reportes incluidos: <strong>{{ number_format($caseTotal) }}</strong>.</p>
            </div>
        </div>

        <div class="report-analytics-card report-monthly-card">
            <h3>Gráfico de barras · Evolución mensual</h3>
            <p class="sub">Suma por mes las atenciones veterinarias, esterilizaciones, vacunaciones, reportes ciudadanos y campañas registradas. Permite observar variaciones en el tiempo, no solo comparar áreas.</p>
            @forelse($monthlyActivity as $month)
                <div class="report-hbar">
                    <div class="report-hbar-head"><span>{{ $month['label'] }}</span><strong>{{ number_format($month['value']) }}</strong></div>
                    <div class="report-hbar-track"><div class="report-hbar-fill blue report-month-{{ $loop->index }}"></div></div>
                </div>
            @empty
                <p class="report-caption">No hay meses disponibles para el período seleccionado.</p>
            @endforelse
        </div>

        <div class="report-analysis-text">
            <p><strong>Resultados positivos de atención animal.</strong> Durante el período se registraron <strong>{{ number_format($veterinaryTotal) }}</strong> atenciones veterinarias, <strong>{{ number_format($sterilizationTotal) }}</strong> esterilizaciones y <strong>{{ number_format($vaccinationTotal) }}</strong> vacunaciones antirrábicas. Estos registros evidencian actividad operativa en atención, prevención y control sanitario. Las atenciones documentan intervenciones veterinarias, las esterilizaciones aportan a la prevención de camadas no planificadas y las vacunaciones contribuyen a las acciones preventivas frente a la rabia. Las cifras deben interpretarse como procedimientos registrados, no como número de animales únicos, ya que un animal puede aparecer en más de un módulo.</p>
            <p><strong>Participación y educación comunitaria.</strong> Se contabilizaron <strong>{{ number_format($campaignTotal) }}</strong> campañas o actividades registradas en el período. Mantener estos registros permite documentar las acciones de información y participación comunitaria y contrastarlas con las atenciones clínicas y preventivas. Para evaluar alcance con mayor precisión, conviene registrar también asistencia y resultados de cada actividad cuando esos datos estén disponibles en el sistema.</p>
            <p><strong>Seguimiento de reportes ciudadanos.</strong> De los <strong>{{ number_format($caseTotal) }}</strong> reportes recibidos en el período, <strong>{{ number_format($caseResolvedCount) }}</strong> figuran como resueltos ({{ $caseResolvedPercent }}%). @if($caseTotal === 0)No se recibieron reportes en el rango seleccionado; por tanto, no hay una base para calcular la proporción de resolución.@elseif($caseResolvedCount > 0)La existencia de casos marcados como resueltos constituye un resultado positivo de seguimiento administrativo. Se recomienda conservar la evidencia de las actuaciones y revisar los pendientes para evitar que permanezcan sin actualización.@endif @if($casePendingCount > 0)Actualmente hay <strong>{{ number_format($casePendingCount) }}</strong> reportes pendientes que requieren revisión y actualización de estado.@endif @if($caseRejectedCount > 0) Se registran <strong>{{ number_format($caseRejectedCount) }}</strong> reportes rechazados; conviene mantener documentado el motivo de cada decisión.@endif</p>
            <p><strong>Comportamiento mensual.</strong> En el período se contabilizaron <strong>{{ number_format($monthlyTotal) }}</strong> registros de actividad entre los cinco módulos incluidos en la tendencia. @if($bestMonth && $bestMonth['value'] > 0)El mes con mayor volumen fue <strong>{{ $bestMonth['label'] }}</strong>, con <strong>{{ number_format($bestMonth['value']) }}</strong> registros. Esta variación puede ayudar a identificar períodos de mayor demanda o de mayor carga de información; no demuestra por sí sola un aumento de animales beneficiados.@elseNo se registraron actividades en los módulos incluidos en el rango consultado. Se recomienda verificar las fechas seleccionadas y la actualización de los registros.@endif</p>
            <p><strong>Alcance de los indicadores.</strong> El sistema no configura metas programadas para estas áreas; por ello, este informe describe actividad registrada y seguimiento, pero no declara porcentajes de cumplimiento de metas. Los resultados positivos se basan en registros existentes y no sustituyen indicadores de impacto como animales únicos atendidos, cobertura poblacional o seguimiento clínico.</p>
        </div>
    </section>

    <section class="report-section">
        <h2 class="report-section-title">Cuadro de gestión y cumplimiento</h2>
        <p class="report-note">Este cuadro usa indicadores que sí se consultan en los módulos actuales. No muestra metas programadas porque el sistema no mantiene una meta numérica para cada área.</p>
        <div class="report-table-wrap"><table>
            <thead><tr><th>Área / módulo</th><th>Dato registrado en el sistema</th><th>Total del período</th><th>Lectura del indicador</th></tr></thead>
            <tbody>
                <tr><td>Censo de animales</td><td>Nuevos registros de animales (por fecha de creación)</td><td>{{ number_format($animalTotal) }}</td><td>Permite observar la incorporación de animales al censo durante el rango consultado.</td></tr>
                <tr><td>Atención veterinaria</td><td>Atenciones con fecha de atención registrada</td><td>{{ number_format($veterinaryTotal) }}</td><td>Refleja el volumen de atenciones documentadas, no necesariamente animales únicos.</td></tr>
                <tr><td>Esterilizaciones</td><td>Procedimientos con fecha de esterilización registrada</td><td>{{ number_format($sterilizationTotal) }}</td><td>Cuantifica los procedimientos de esterilización registrados.</td></tr>
                <tr><td>Vacunación antirrábica</td><td>Vacunaciones con fecha de aplicación registrada</td><td>{{ number_format($vaccinationTotal) }}</td><td>Refleja las aplicaciones registradas en el módulo de vacunación.</td></tr>
                <tr><td>Reportes ciudadanos</td><td>Reportes recibidos / casos registrados</td><td>{{ number_format($caseTotal) }}</td><td>Permite revisar el volumen de casos y su seguimiento por estado.</td></tr>
                <tr><td>Campañas y actividades</td><td>Registros de campañas creados durante el período</td><td>{{ number_format($campaignTotal) }}</td><td>Documenta las campañas registradas; no equivale a participantes o asistentes.</td></tr>
            </tbody>
        </table></div>
    </section>

    <section class="report-section">
        <h2 class="report-section-title">Jornadas de atención veterinaria comunitaria</h2>
        <div class="report-table-wrap"><table>
            <thead><tr><th>Fecha</th><th>Animal / planilla</th><th>Motivo de atención</th><th>Diagnóstico</th><th>Veterinario</th></tr></thead>
            <tbody>@forelse($veterinaryItems as $item)
                <tr><td>{{ $item->attended_at?->format('d/m/Y') }}</td><td>{{ $item->animal?->nombre ?: 'No indicado' }}{{ $item->animal?->numero_planilla ? ' · '.$item->animal->numero_planilla : '' }}</td><td>{{ $item->reason ?: 'No indicado' }}</td><td>{{ $item->diagnosis ?: 'No indicado' }}</td><td>{{ $item->veterinarian ?: 'No indicado' }}</td></tr>
            @empty<tr><td colspan="5" class="empty">No hay atenciones veterinarias registradas en el período.</td></tr>@endforelse</tbody>
        </table></div>
    </section>

    <section class="report-section">
        <h2 class="report-section-title">Jornadas de esterilización</h2>
        <div class="report-table-wrap"><table>
            <thead><tr><th>Fecha</th><th>Animal / planilla</th><th>Observaciones</th><th>Responsable del registro</th></tr></thead>
            <tbody>@forelse($sterilizationItems as $item)
                <tr><td>{{ $item->sterilized_at?->format('d/m/Y') }}</td><td>{{ $item->animal?->nombre ?: 'No indicado' }}{{ $item->animal?->numero_planilla ? ' · '.$item->animal->numero_planilla : '' }}</td><td>{{ $item->notes ?: '—' }}</td><td>{{ $item->recorder?->nombre ?? '—' }}</td></tr>
            @empty<tr><td colspan="4" class="empty">No hay esterilizaciones registradas en el período.</td></tr>@endforelse</tbody>
        </table></div>
    </section>

    <section class="report-section">
        <h2 class="report-section-title">Asesorías legales y denuncias</h2>
        <div class="report-table-wrap"><table>
            <thead><tr><th>Fecha</th><th>Número</th><th>Tipo de reporte</th><th>Lugar</th><th>Estado</th></tr></thead>
            <tbody>@forelse($caseItems as $item)
                <tr><td>{{ $item->created_at?->format('d/m/Y') }}</td><td>{{ $item->numero_reporte }}</td><td>{{ $item->tipo }}</td><td>{{ $item->ubicacion }}</td><td>{{ ucfirst(str_replace('_',' ',$item->estado)) }}</td></tr>
            @empty<tr><td colspan="5" class="empty">No hay reportes ciudadanos registrados en el período.</td></tr>@endforelse</tbody>
        </table></div>
    </section>

    <section class="report-section">
        <h2 class="report-section-title">Vacunación antirrábica</h2>
        <div class="report-table-wrap"><table>
            <thead><tr><th>Fecha</th><th>Animal / planilla</th><th>Vacuna</th><th>Entidad de salud</th></tr></thead>
            <tbody>@forelse($vaccinationItems as $item)
                <tr><td>{{ $item->vaccinated_at?->format('d/m/Y') }}</td><td>{{ $item->animal?->nombre ?: 'No indicado' }}{{ $item->animal?->numero_planilla ? ' · '.$item->animal->numero_planilla : '' }}</td><td>{{ $item->vaccine_name ?: 'No indicado' }}</td><td>{{ $item->health_entity ?: 'No indicado' }}</td></tr>
            @empty<tr><td colspan="4" class="empty">No hay vacunaciones registradas en el período.</td></tr>@endforelse</tbody>
        </table></div>
    </section>

    <section class="report-section">
        <h2 class="report-section-title">Formación para educación, cuidado y alimentación animal</h2>
        <div class="report-table-wrap"><table>
            <thead><tr><th>Fecha de actividad</th><th>Actividad</th><th>Tipo</th><th>Lugar</th><th>Estado</th></tr></thead>
            <tbody>@forelse($campaignItems as $item)
                <tr><td>{{ $item->fecha_inicio?->format('d/m/Y') ?: ($item->created_at?->format('d/m/Y') ?: '—') }}</td><td>{{ $item->titulo }}</td><td>{{ ucfirst($item->tipo) }}</td><td>{{ $item->ubicacion ?: 'No indicado' }}</td><td>{{ ucfirst($item->estado) }}</td></tr>
            @empty<tr><td colspan="5" class="empty">No hay campañas registradas en el período.</td></tr>@endforelse</tbody>
        </table></div>
    </section>

    <footer class="report-footer">
        <div><strong>Dirección de Protección Animal</strong>Alcaldía del Municipio Carrizal<br>Documento generado el {{ now()->format('d/m/Y H:i') }}</div>
        <div>Documento generado por el sistema</div>
    </footer>
</article>
@endsection