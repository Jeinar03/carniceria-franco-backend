@push('scripts')
<script src="{{ asset('plugins/apex/apexcharts.min.js') }}"></script>
<script>
    (function () {
        if (window.__estudioChartsReady || typeof ApexCharts === 'undefined') return;
        window.__estudioChartsReady = true;

        const g = @json($estudio['graficas']);
        const ANTES = '#8d93a8';
        const DESPUES = '#1abc9c';
        const antesDespues = ['Antes (O1)', 'Después (O2)'];

        function barras(selector, categorias, series, formato, opciones = {}) {
            const el = document.querySelector(selector);
            if (!el) return;
            new ApexCharts(el, Object.assign({
                chart: { type: 'bar', height: 300, toolbar: { show: true } },
                series: series,
                xaxis: { categories: categorias },
                yaxis: { labels: { formatter: formato } },
                colors: series.length > 1 ? [ANTES, DESPUES] : [ANTES, DESPUES],
                plotOptions: { bar: { columnWidth: series.length > 1 ? '55%' : '40%', borderRadius: 4, distributed: series.length === 1, dataLabels: { position: 'top' } } },
                dataLabels: { enabled: true, formatter: formato, offsetY: -20, style: { colors: ['#3B3F5C'] } },
                legend: { show: series.length > 1 },
                tooltip: { y: { formatter: formato } },
            }, opciones)).render();
        }

        const min = v => Number(v).toFixed(2) + ' min';
        const pct = v => (Number(v) * 100).toFixed(1) + '%';
        const num = v => Number(v).toFixed(1);
        const pts = v => Number(v).toFixed(2);
        const mxn = v => '$' + Number(v).toFixed(2);

        barras('#chartTiempo', antesDespues, [{ name: 'Minutos', data: g.tiempo }], min);
        barras('#chartErrores', antesDespues, [{ name: 'Tasa de errores', data: g.errores }], pct);
        barras('#chartVolumen', g.volumen.labels, [
            { name: 'Antes (O1)', data: g.volumen.o1 },
            { name: 'Después (O2)', data: g.volumen.o2 },
        ], num);
        barras('#chartSugerencias', ['Antes (O1) sin sugerencias', 'Después (O2)'], [{ name: 'Aceptación', data: g.sugerencias }], pct);
        barras('#chartSatisfaccion', g.satisfaccion.labels, [
            { name: 'Antes (O1)', data: g.satisfaccion.o1 },
            { name: 'Después (O2)', data: g.satisfaccion.o2 },
        ], pts, { yaxis: { min: 0, max: 5, labels: { formatter: pts } } });
        // Solo O1 contra O2 general (antes venia tambien O2 con y sin sugerencias).
        barras('#chartTicket', antesDespues, [{ name: 'Ticket promedio', data: [g.ticket.valores[0], g.ticket.valores[2]] }], mxn);
    })();
</script>
@endpush
