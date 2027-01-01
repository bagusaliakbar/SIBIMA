const KPI_ALLOWED_SUFFIX_RE = /^(\s*(%|x|\+|pt|jam|sks|mhs|mahasiswa|tim|kelompok|bab|hari|bln|bulan|thn|tahun|org|orang|proyek|dosen|berkas|dokumen|sesi|data|item|log|unit|\/[\s]*\d+(?:[.,]\d+)?))?$/i;
const KPI_IGNORE_PATTERNS = [
    /^\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4}$/, // Dates: 01/01/2027
    /^\d{4}[\/\-]\d{1,2}[\/\-]\d{1,2}$/,   // ISO dates: 2027-01-01
    /^\d{1,2}:\d{2}(?::\d{2})?$/,           // Times: 12:30
    /^\d{4}\s*\/\s*\d{4}$/,                 // Academic year: 2026/2027
];

export function parseKpiNumber(rawText) {
    if (typeof rawText !== 'string') return null;
    const text = rawText.trim();
    if (!text || text.length > 24) return null;

    for (const pattern of KPI_IGNORE_PATTERNS) {
        if (pattern.test(text)) return null;
    }

    const match = text.match(/^([+\-Rp\s]*)(\d+(?:[.,]\d+)*)(.*)$/);
    if (!match) return null;

    const [, prefix, numStr, suffix] = match;
    if (!KPI_ALLOWED_SUFFIX_RE.test(suffix)) return null;

    // Exclude bare 4-digit calendar years (1900–2099) without prefix/suffix
    if (!prefix.trim() && !suffix.trim() && /^\d{4}$/.test(numStr)) {
        const yearNum = parseInt(numStr, 10);
        if (yearNum >= 1900 && yearNum <= 2099) return null;
    }

    let thousandsSep = '';
    let decimalSep = '';
    let decimals = 0;
    let normalized = numStr;

    const dotCount = (numStr.match(/\./g) || []).length;
    const commaCount = (numStr.match(/,/g) || []).length;

    if (dotCount > 1 && commaCount === 0) {
        thousandsSep = '.';
        normalized = numStr.replace(/\./g, '');
    } else if (commaCount > 1 && dotCount === 0) {
        thousandsSep = ',';
        normalized = numStr.replace(/,/g, '');
    } else if (dotCount > 0 && commaCount > 0) {
        const lastDot = numStr.lastIndexOf('.');
        const lastComma = numStr.lastIndexOf(',');
        if (lastComma > lastDot) {
            thousandsSep = '.';
            decimalSep = ',';
            normalized = numStr.replace(/\./g, '').replace(',', '.');
            decimals = numStr.length - lastComma - 1;
        } else {
            thousandsSep = ',';
            decimalSep = '.';
            normalized = numStr.replace(/,/g, '');
            decimals = numStr.length - lastDot - 1;
        }
    } else if (dotCount === 1) {
        const [intPart, fracPart] = numStr.split('.');
        if (fracPart.length === 3 && intPart.length >= 1 && intPart !== '0') {
            thousandsSep = '.';
            normalized = intPart + fracPart;
        } else {
            decimalSep = '.';
            decimals = fracPart.length;
        }
    } else if (commaCount === 1) {
        const [intPart, fracPart] = numStr.split(',');
        if (fracPart.length === 3 && intPart.length >= 1 && intPart !== '0') {
            thousandsSep = ',';
            normalized = intPart + fracPart;
        } else {
            decimalSep = ',';
            normalized = intPart + '.' + fracPart;
            decimals = fracPart.length;
        }
    }

    const target = Number(normalized);
    if (!Number.isFinite(target) || target <= 0) return null;

    return {
        raw: rawText,
        prefix,
        suffix,
        target,
        decimals,
        thousandsSep,
        decimalSep,
    };
}

export function formatKpiNumber(value, spec) {
    const fixed = spec.decimals > 0
        ? value.toFixed(spec.decimals)
        : Math.round(value).toString();

    let [intPart, fracPart] = fixed.split('.');
    if (spec.thousandsSep) {
        intPart = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, spec.thousandsSep);
    }

    const formatted = fracPart !== undefined && spec.decimalSep
        ? `${intPart}${spec.decimalSep}${fracPart}`
        : intPart;

    return `${spec.prefix}${formatted}${spec.suffix}`;
}

function getTargetTextNode(el) {
    if (el.children.length === 0) {
        return el.firstChild && el.firstChild.nodeType === Node.TEXT_NODE ? el.firstChild : null;
    }
    // Support leading numeric text node followed by unit span, e.g. `12 <span class="text-xs">/ 16</span>`
    const first = el.firstChild;
    if (first && first.nodeType === Node.TEXT_NODE && first.nodeValue.trim() !== '') {
        return first;
    }
    return null;
}

export function animateKpiElement(el) {
    if (!el || el.dataset.kpiAnimated === '1') return;
    if (el.hasAttribute('data-no-kpi') || el.classList.contains('no-kpi')) return;

    const textNode = getTargetTextNode(el);
    if (!textNode) return;

    const originalText = textNode.nodeValue;
    const spec = parseKpiNumber(originalText);
    if (!spec) return;

    el.dataset.kpiAnimated = '1';
    el.classList.add('tabular-nums');

    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const magnitude = Math.min(1, Math.log10(Math.max(10, spec.target)) / 4);
    const duration = Math.round(650 + magnitude * 200);
    const startTime = performance.now();

    const step = (now) => {
        const progress = Math.min(1, (now - startTime) / duration);
        const eased = 1 - Math.pow(1 - progress, 3); // cubic ease-out

        if (progress < 1) {
            textNode.nodeValue = formatKpiNumber(spec.target * eased, spec);
            requestAnimationFrame(step);
        } else {
            textNode.nodeValue = originalText; // lossless restore
        }
    };

    textNode.nodeValue = formatKpiNumber(0, spec);
    requestAnimationFrame(step);
}

const KPI_EXCLUDE_ANCESTOR_SELECTOR = 'table, nav, header, button, form, code, pre, svg, [contenteditable], .tox';
const KPI_AUTO_SELECTOR = [
    '[x-kpi]',
    '[data-kpi-counter]',
    'p[class*="text-xl"][class*="font-bold"]',
    'p[class*="text-xl"][class*="font-extrabold"]',
    'p[class*="text-xl"][class*="font-black"]',
    'p[class*="text-2xl"][class*="font-bold"]',
    'p[class*="text-2xl"][class*="font-extrabold"]',
    'p[class*="text-2xl"][class*="font-black"]',
    'p[class*="text-3xl"][class*="font-bold"]',
    'p[class*="text-3xl"][class*="font-extrabold"]',
    'p[class*="text-3xl"][class*="font-black"]',
    'p[class*="text-4xl"][class*="font-bold"]',
    'p[class*="text-4xl"][class*="font-extrabold"]',
    'p[class*="text-4xl"][class*="font-black"]',
    'div[class*="text-xl"][class*="font-bold"]',
    'div[class*="text-xl"][class*="font-extrabold"]',
    'div[class*="text-xl"][class*="font-black"]',
    'div[class*="text-2xl"][class*="font-bold"]',
    'div[class*="text-2xl"][class*="font-extrabold"]',
    'div[class*="text-2xl"][class*="font-black"]',
    'div[class*="text-3xl"][class*="font-bold"]',
    'div[class*="text-3xl"][class*="font-extrabold"]',
    'div[class*="text-3xl"][class*="font-black"]',
    'div[class*="text-4xl"][class*="font-bold"]',
    'div[class*="text-4xl"][class*="font-extrabold"]',
    'div[class*="text-4xl"][class*="font-black"]',
    'span[class*="text-xl"][class*="font-bold"]',
    'span[class*="text-xl"][class*="font-extrabold"]',
    'span[class*="text-xl"][class*="font-black"]',
    'span[class*="text-2xl"][class*="font-bold"]',
    'span[class*="text-2xl"][class*="font-extrabold"]',
    'span[class*="text-2xl"][class*="font-black"]',
    'span[class*="text-3xl"][class*="font-bold"]',
    'span[class*="text-3xl"][class*="font-extrabold"]',
    'span[class*="text-3xl"][class*="font-black"]',
    'span[class*="text-4xl"][class*="font-bold"]',
    'span[class*="text-4xl"][class*="font-extrabold"]',
    'span[class*="text-4xl"][class*="font-black"]',
].join(',');

let kpiObserver = null;

function isEligibleKpiElement(el) {
    if (el.dataset.kpiAnimated === '1') return false;
    if (el.hasAttribute('data-no-kpi') || el.classList.contains('no-kpi')) return false;
    if (el.hasAttribute('x-text') || el.classList.contains('ny-year-shimmer')) return false;
    if (el.closest(KPI_EXCLUDE_ANCESTOR_SELECTOR)) return false;

    const textNode = getTargetTextNode(el);
    if (!textNode) return false;
    return parseKpiNumber(textNode.nodeValue) !== null;
}

export function initKpiCounters(root = document) {
    const start = () => {
        const candidates = root.querySelectorAll(KPI_AUTO_SELECTOR);
        if (!candidates.length) return;

        if (!('IntersectionObserver' in window)) {
            candidates.forEach((el) => {
                if (isEligibleKpiElement(el)) animateKpiElement(el);
            });
            return;
        }

        if (!kpiObserver) {
            kpiObserver = new IntersectionObserver(
                (entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            kpiObserver.unobserve(entry.target);
                            animateKpiElement(entry.target);
                        }
                    });
                },
                { threshold: 0.12 }
            );
        }

        candidates.forEach((el) => {
            if (isEligibleKpiElement(el)) {
                kpiObserver.observe(el);
            }
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start, { once: true });
    } else {
        start();
    }
}

export function registerKpiDirective(Alpine) {
    Alpine.directive('kpi', (el) => {
        if ('IntersectionObserver' in window) {
            const obs = new IntersectionObserver(
                (entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            obs.disconnect();
                            animateKpiElement(el);
                        }
                    });
                },
                { threshold: 0.12 }
            );
            obs.observe(el);
        } else {
            animateKpiElement(el);
        }
    });
}
