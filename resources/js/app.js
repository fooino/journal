import '@fontsource-variable/inter';
import Chart from 'chart.js/auto';
import './timeline';
import 'emoji-picker-element';

const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC';

document.documentElement.dataset.timezone = timezone;
document.cookie = `taursa_timezone=${encodeURIComponent(timezone)}; path=/; max-age=31536000; SameSite=Lax`;

document.addEventListener('livewire:init', () => {
    Livewire.hook('request', ({ options }) => {
        options.headers['X-Timezone'] = timezone;
    });
});

Chart.defaults.font.family = "'Inter Variable', 'SF Pro Text', -apple-system, sans-serif";
Chart.defaults.font.size = 11;
Chart.defaults.color = '#8c8c96';

const charts = new Map();

function chartConfig(el) {
    try {
        return JSON.parse(el.dataset.chart || '{}');
    } catch {
        return null;
    }
}

function renderChart(el) {
    if (!el || el.tagName !== 'CANVAS') return;

    const config = chartConfig(el);
    if (!config) return;

    const key = el.dataset.chartKey || el.id;
    const existing = charts.get(key);

    if (existing && existing.__raw === el.dataset.chart) {
        return;
    }

    if (existing) {
        existing.destroy();
    }

    const chart = new Chart(el, config);
    chart.__raw = el.dataset.chart;
    charts.set(key, chart);
}

function initCharts(root = document) {
    root.querySelectorAll('canvas[data-chart]').forEach(renderChart);
}

document.addEventListener('DOMContentLoaded', () => initCharts());
document.addEventListener('livewire:navigated', () => initCharts());

document.addEventListener('livewire:init', () => {
    Livewire.hook('morph.updated', ({ el }) => {
        if (el.matches?.('canvas[data-chart]')) {
            renderChart(el);
        }
        el.querySelectorAll?.('canvas[data-chart]').forEach(renderChart);
    });
});

window.TaursaCharts = {
    render: renderChart,
    init: initCharts,
};

const toastRegion = () => document.getElementById('toast-region');

function showToast({ message = '', variant = 'default', timeout = 3800 } = {}) {
    const region = toastRegion();
    if (!region || !message) return;

    const toast = document.createElement('div');
    toast.className =
        'animate-taursa-in pointer-events-auto flex items-start gap-3 border border-line bg-elevated px-4 py-3 text-sm text-ink shadow-2xl';
    toast.innerHTML = `
        <span class="mt-1 size-1.5 shrink-0 rounded-full ${
            variant === 'success' ? 'bg-positive' : variant === 'danger' ? 'bg-negative' : 'bg-brand'
        }"></span>
        <span class="flex-1 leading-5">${String(message)
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')}</span>
        <button type="button" class="text-muted transition-colors hover:text-ink" aria-label="Dismiss">&times;</button>
    `;

    const remove = () => {
        toast.classList.add('opacity-0', 'translate-y-1');
        window.setTimeout(() => toast.remove(), 180);
    };

    toast.querySelector('button')?.addEventListener('click', remove);
    region.appendChild(toast);
    window.setTimeout(remove, timeout);
}

document.addEventListener('livewire:init', () => {
    Livewire.on('notify', (event) => {
        const payload = Array.isArray(event) ? event[0] : event;
        showToast(payload);
    });
});


function formatNumberInput(value, trimFraction = false) {
    let raw = String(value ?? '').replace(/[,\s]/g, '');
    if (raw === '') return '';

    const negative = raw.startsWith('-');
    raw = raw.replace(/^[+-]/, '');

    const hasDecimal = raw.includes('.');
    const [integerPart, ...fractionParts] = raw.split('.');
    let integer = integerPart.replace(/\D/g, '') || '0';
    let fraction = fractionParts.join('').replace(/\D/g, '');

    if (trimFraction) {
        fraction = fraction.replace(/0+$/, '');
    }

    integer = integer.replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, ',');

    const decimal = fraction !== '' || (hasDecimal && !trimFraction) ? `.${fraction}` : '';

    return `${negative ? '-' : ''}${integer}${decimal}`;
}

function formatNumberInputElement(el, trimFraction = false) {
    const oldValue = el.value;
    const caret = el.selectionStart ?? oldValue.length;
    const beforeCaret = oldValue.slice(0, caret);
    const digitsBefore = (beforeCaret.match(/\d/g) || []).length;
    const dotBefore = beforeCaret.includes('.');
    const formatted = formatNumberInput(oldValue, trimFraction);

    if (formatted === oldValue) return;

    el.value = formatted;

    if (document.activeElement === el) {
        let digits = 0;
        let position = 0;

        while (position < formatted.length) {
            if (/\d/.test(formatted[position])) digits++;
            position++;

            if (digits >= digitsBefore) {
                if (dotBefore && formatted[position] === '.') position++;
                break;
            }
        }

        el.setSelectionRange(position, position);
    }
}

function formatNumberInputs(root = document) {
    if (root.matches?.('input[data-number]')) {
        formatNumberInputElement(root, true);
    }

    root.querySelectorAll?.('input[data-number]').forEach((el) => formatNumberInputElement(el, true));
}

document.addEventListener('DOMContentLoaded', () => scheduleNumberFormatting());
document.addEventListener('livewire:navigated', () => scheduleNumberFormatting());

document.addEventListener('input', (event) => {
    if (!(event.target instanceof HTMLInputElement) || !event.target.matches('input[data-number]')) return;

    formatNumberInputElement(event.target, false);
}, true);

document.addEventListener('blur', (event) => {
    if (!(event.target instanceof HTMLInputElement) || !event.target.matches('input[data-number]')) return;

    formatNumberInputElement(event.target, true);
}, true);

function scheduleNumberFormatting(root = document) {
    requestAnimationFrame(() => {
        formatNumberInputs(root);
        requestAnimationFrame(() => formatNumberInputs(root));
    });
}

document.addEventListener('livewire:init', () => {
    Livewire.hook('morph.updated', ({ el }) => scheduleNumberFormatting(el));
    Livewire.hook('morphed', ({ el }) => scheduleNumberFormatting(el));
});

document.addEventListener('alpine:init', () => {
    Alpine.data('dropdown', () => ({
        open: false,
        toggle() {
            this.open = !this.open;
        },
        close() {
            this.open = false;
        },
    }));

    Alpine.data('modal', () => ({
        open: false,
        show() {
            this.open = true;
            document.body.classList.add('overflow-hidden');
        },
        hide() {
            this.open = false;
            document.body.classList.remove('overflow-hidden');
        },
    }));

    Alpine.data('copied', () => ({
        copied: false,
        copy(text) {
            navigator.clipboard?.writeText(text);
            this.copied = true;
            window.setTimeout(() => (this.copied = false), 1400);
        },
    }));
});
