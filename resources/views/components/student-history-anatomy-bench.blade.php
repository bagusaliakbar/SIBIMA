@props([
    'stages' => [],
    'activeStageIndex' => 0,
    'progressPercent' => 0,
    'stageLabel' => 'Bimbingan Proposal',
])

@php
    $activeStage = $stages[$activeStageIndex] ?? [
        'code' => '01',
        'label' => $stageLabel,
        'pct' => $progressPercent,
        'detail' => '',
    ];
    $initialReadout = sprintf('%s · %s · %s%%', $activeStage['code'] ?? '01', \Illuminate\Support\Str::lower($activeStage['label'] ?? 'judul & sk'), $activeStage['pct'] ?? $progressPercent);
@endphp

@once
    @push('styles')
        <style>
.iso{
  --anatomy-page:#0b0b0b;--anatomy-card:#131313;--anatomy-text:#a3a3a3;--anatomy-strong:#e6e6e6;--anatomy-muted:#6e6e6e;
  --anatomy-paper:#131313;--anatomy-face:#1b1b1b;--anatomy-top:#1c1c1c;
  --anatomy-shade-0:#0f0f0f;--anatomy-shade-1:#121212;--anatomy-shade-2:#151515;--anatomy-shade-3:#181818;
  --anatomy-lit-top:#262626;--anatomy-lit-shade:#1d1d1d;
  --anatomy-hi:#d4d4d4;--anatomy-mid:#6a6a6a;--anatomy-lo:#3e3e3e;--anatomy-faint:#2a2a2a;--anatomy-lit:#ffffff;
  --anatomy-halo:#050505;--anatomy-halo-opacity:.9;--anatomy-dot:#e6e6e6;
  --anatomy-red:#ff6b6b;--anatomy-green:#6be0a0;--anatomy-blue:#6b9bff;
  --anatomy-weight:.6px;--anatomy-ease:cubic-bezier(.32,.72,0,1);
  --anatomy-mono:ui-monospace,"SF Mono",Menlo,Consolas,monospace;
  --anatomy-lift:inset 0 1px 0 0 #ffffff0a,inset 0 0 0 1px #ffffff06,0 0 0 1px #00000026,0 1px 1px -.5px #00000014,0 3px 3px -1.5px #00000014,0 6px 6px -3px #00000014,0 12px 12px -6px #00000014;
}
.iso[data-theme="light"]{
  --anatomy-page:#f2f2ef;--anatomy-card:#fbfbfa;--anatomy-text:#57575a;--anatomy-strong:#18181a;--anatomy-muted:#8c8c90;
  --anatomy-paper:#fbfbfa;--anatomy-face:#ffffff;--anatomy-top:#ffffff;
  --anatomy-shade-0:#dcdcd9;--anatomy-shade-1:#e5e5e2;--anatomy-shade-2:#ededea;--anatomy-shade-3:#f4f4f1;
  --anatomy-lit-top:#ffffff;--anatomy-lit-shade:#eeeeeb;
  --anatomy-hi:#26262a;--anatomy-mid:#8a8a8f;--anatomy-lo:#b4b4b8;--anatomy-faint:#d4d4d6;--anatomy-lit:#000000;
  --anatomy-halo:#8a8a80;--anatomy-halo-opacity:.32;--anatomy-dot:#3a3a3e;
  --anatomy-red:#e5484d;--anatomy-green:#30a46c;--anatomy-blue:#3e63dd;
  --anatomy-lift:inset 0 1px 0 0 #ffffff,0 0 0 1px #0000000f,0 1px 1px -.5px #0000000a,0 3px 3px -1.5px #0000000a,0 6px 6px -3px #0000000a,0 12px 12px -6px #0000000a;
}
.iso-svg{display:block;width:100%;height:auto;overflow:visible}
.iso-svg path,.iso-svg circle{vector-effect:non-scaling-stroke}
.iso-fill{fill:var(--anatomy-paper);stroke:none}
.iso-solid[data-lit]>.iso-fill{fill:var(--anatomy-face)}
.iso-shade,.iso-top{stroke:none}
.iso-shade[data-shade="0"]{fill:var(--anatomy-shade-0)}
.iso-shade[data-shade="1"]{fill:var(--anatomy-shade-1)}
.iso-shade[data-shade="2"]{fill:var(--anatomy-shade-2)}
.iso-shade[data-shade="3"]{fill:var(--anatomy-shade-3)}
.iso-top{fill:var(--anatomy-top)}
.iso-solid[data-lit]>.iso-top{fill:var(--anatomy-lit-top)}
.iso-solid[data-lit]>.iso-shade{fill:var(--anatomy-lit-shade)}
.iso-solid[data-seamless]>.iso-shade,.iso-solid[data-seamless]>.iso-top{stroke-width:.4;stroke-linejoin:round}
.iso-solid[data-seamless]>.iso-shade[data-shade="0"]{stroke:var(--anatomy-shade-0)}
.iso-solid[data-seamless]>.iso-shade[data-shade="1"]{stroke:var(--anatomy-shade-1)}
.iso-solid[data-seamless]>.iso-shade[data-shade="2"]{stroke:var(--anatomy-shade-2)}
.iso-solid[data-seamless]>.iso-shade[data-shade="3"]{stroke:var(--anatomy-shade-3)}
.iso-solid[data-seamless]>.iso-top{stroke:var(--anatomy-top)}
.iso-solid[data-seamless][data-lit]>.iso-top{stroke:var(--anatomy-lit-top)}
.iso-solid[data-seamless][data-lit]>.iso-shade{stroke:var(--anatomy-lit-shade)}
.iso-solid[data-lit]>.iso-edge{stroke:var(--anatomy-lit)}
.iso-halo{fill:var(--anatomy-halo);stroke:none;filter:blur(9px);opacity:var(--anatomy-halo-opacity);transform:translateY(3px)}
.iso-line{fill:none;stroke:var(--anatomy-lo);stroke-width:var(--anatomy-weight);stroke-linecap:round;stroke-linejoin:round}
.iso-line[data-tone="hi"]{stroke:var(--anatomy-hi)}
.iso-line[data-tone="mid"]{stroke:var(--anatomy-mid)}
.iso-line[data-tone="lo"]{stroke:var(--anatomy-lo)}
.iso-line[data-tone="faint"]{stroke:var(--anatomy-faint)}
.iso-line[data-tone="lit"]{stroke:var(--anatomy-lit)}
.iso-line[data-tone="red"]{stroke:var(--anatomy-red)}
.iso-line[data-tone="green"]{stroke:var(--anatomy-green)}
.iso-line[data-tone="blue"]{stroke:var(--anatomy-blue)}
.iso-line[data-dotted]{stroke-dasharray:.01 3.5;stroke-width:1}
.iso-line[data-dashed]{stroke-dasharray:3 3}
.iso-line[data-flow]{stroke-dasharray:2 6}
.iso-wire-end{fill:var(--anatomy-paper);stroke:var(--anatomy-lo);stroke-width:var(--anatomy-weight)}
.iso-wire[data-tone="hi"] .iso-wire-end{stroke:var(--anatomy-hi)}
.iso-wire[data-tone="mid"] .iso-wire-end{stroke:var(--anatomy-mid)}
.iso-wire[data-tone="faint"] .iso-wire-end{stroke:var(--anatomy-faint)}
.iso-wire[data-tone="lit"] .iso-wire-end{stroke:var(--anatomy-lit)}
.iso-dots circle{fill:var(--anatomy-dot);stroke:none;opacity:.32}
.iso-dots[data-tone="hi"] circle{opacity:.85}
.iso-dots[data-tone="mid"] circle{opacity:.45}
.iso-dots[data-tone="lo"] circle{opacity:.22}
.iso-dots[data-tone="faint"] circle{opacity:.12}
.iso-face-text{fill:var(--anatomy-mid);font-family:var(--anatomy-mono);letter-spacing:.04em}
.iso-face-text[data-tone="hi"]{fill:var(--anatomy-hi)}
.iso-face-text[data-tone="lo"]{fill:var(--anatomy-lo)}
.iso-face-text[data-tone="faint"]{fill:var(--anatomy-faint)}
.tb-body{fill:var(--anatomy-shade-2);stroke:none}
.tb-shine{fill:var(--anatomy-top);stroke:none}
.tb-shade{fill:var(--anatomy-shade-0);stroke:none}
.tb-ring{fill:none;stroke:var(--anatomy-lo);stroke-width:.45;stroke-linecap:butt;stroke-linejoin:round}
.tb-ring[data-tone="mid"]{stroke:var(--anatomy-mid)}
.tb-ring[data-tone="faint"]{stroke:var(--anatomy-faint)}
.tb-ring[data-tone="hi"]{stroke:var(--anatomy-hi)}
@keyframes iso-flow{to{stroke-dashoffset:-32}}
@keyframes iso-pulse{0%,100%{opacity:.18}12%{opacity:1}40%{opacity:.18}}
.iso-line[data-flow]{animation:iso-flow 1600ms linear infinite}
.iso-dots circle[data-pulse]{animation:iso-pulse 1600ms steps(1,end) infinite;animation-delay:var(--pulse-at,0ms)}
.iso-figure{margin:32px 0 36px}
.iso-plate{position:relative;padding:52px 24px;border-radius:0;background:var(--anatomy-card);box-shadow:0 0 0 1px var(--anatomy-mid);--anatomy-paper:var(--anatomy-card)}
.iso-plate-corners{position:absolute;inset:18px 20px;pointer-events:none}
.iso-plate-corner{position:absolute;color:var(--anatomy-muted);font-family:var(--anatomy-mono);font-size:10.5px;line-height:1;letter-spacing:.04em;white-space:nowrap}
.iso-plate-corner[data-corner="fig"]{top:0;left:0;color:var(--anatomy-text)}
.iso-plate-corner[data-corner="title"]{top:0;right:0;text-transform:uppercase;letter-spacing:.1em}
.iso-plate-corner[data-corner="hint"]{bottom:0;left:0;text-transform:uppercase;letter-spacing:.1em}
.iso-plate-corner[data-corner="readout"]{right:0;bottom:0;color:var(--anatomy-text);font-variant-numeric:tabular-nums}
.iso-plate .iso-svg{margin:0 auto}
.iso-legend{display:grid;gap:8px;margin-top:12px;color:var(--anatomy-muted);font-size:13px;line-height:1.55}
.iso-keys{display:flex;flex-wrap:wrap;gap:6px 18px}
.iso-key{display:inline-flex;align-items:center;gap:7px}
.iso-swatch{width:16px;height:10px;flex:none;overflow:visible}
.iso-swatch path{fill:none;stroke:var(--anatomy-hi);stroke-width:1;vector-effect:non-scaling-stroke;stroke-linejoin:round;stroke-linecap:round}
.iso-swatch[data-mark="raised"] path,.iso-swatch[data-mark="flat"] path{stroke:var(--anatomy-mid)}
.iso-swatch[data-mark="lit"] path{stroke:var(--anatomy-lit)}
.iso-swatch[data-mark="dim"] path{stroke:var(--anatomy-lo)}
.iso-swatch[data-mark="dotted"] path{stroke-dasharray:.01 3;stroke-width:1.4}
.iso-swatch[data-mark="dashed"] path{stroke-dasharray:3 2.5}
.iso-swatch[data-mark="red"] path{stroke:var(--anatomy-red)}
.iso-swatch[data-mark="green"] path{stroke:var(--anatomy-green)}
.iso-swatch[data-mark="blue"] path{stroke:var(--anatomy-blue)}
.iso-swatch-crease{stroke:var(--anatomy-lo)!important}
@media (max-width:560px){.iso-plate{padding:48px 12px 70px}.iso-plate-corner[data-corner="hint"]{bottom:18px}}
@media (prefers-reduced-motion:reduce){.iso-line[data-flow],.iso-dots circle[data-pulse]{animation:none}}
            .iso-figure { margin: 0; }
            .iso-plate {
                border-radius: 16px;
                padding: 46px 20px 44px;
                box-shadow: 0 0 0 1px rgba(148, 163, 184, 0.25);
            }
            .iso-plate-corner { font-size: 11px !important; }
            .iso-legend { font-size: 12px; margin-top: 10px; }
            @media (max-width: 640px) {
                .iso-plate { padding: 42px 10px 64px; }
                .iso-plate-corner[data-corner="hint"] { bottom: 18px; }
            }
        </style>
    @endpush
@endonce

<section
    id="anatomy-bench-root"
    class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-6 shadow-sm space-y-5"
>
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="space-y-1 min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-orange-50 text-orange-700 border border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60">
                    <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span>
                    Instrumen Progres Skripsi
                </span>
                <span id="anatomy-stage-detail" class="text-xs text-slate-500 dark:text-slate-400">
                    {{ $activeStage['detail'] ?? '' }}
                </span>
            </div>
            <h2 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">
                Tahap Aktif: <span id="anatomy-stage-heading">{{ ($activeStage['code'] ?? '01') . ' · ' . ($activeStage['label'] ?? $stageLabel) }}</span>
            </h2>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <span class="inline-flex items-center px-3 h-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 text-xs font-bold text-slate-700 dark:text-slate-200 tabular-nums">
                Progres: <span id="anatomy-pct-pill" class="ml-1 text-orange-600 dark:text-orange-400">{{ $progressPercent }}%</span>
            </span>
            <button
                id="anatomy-tour-btn"
                type="button"
                class="h-9 px-3.5 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition-colors cursor-pointer"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span id="anatomy-tour-label">Putar Tur</span>
            </button>
        </div>
    </div>

    <div class="iso" data-theme="light">
        <figure class="iso-figure">
            <div class="iso-plate">
                <div class="iso-plate-corners" aria-hidden="true">
                    <span class="iso-plate-corner" data-corner="fig">FIG. 01</span>
                    <span class="iso-plate-corner" data-corner="title">THESIS INDEXING BENCH</span>
                    <span class="iso-plate-corner" data-corner="hint">SERET REL / KLIK BLOK TAHAP</span>
                    <span class="iso-plate-corner" data-corner="readout" data-readout>{{ $initialReadout }}</span>
                </div>
                <div
                    id="anatomy-iso-stage"
                    class="iso-stage focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/60 rounded-lg"
                    tabindex="0"
                    role="slider"
                    aria-label="Instrumen progres 7 tahap skripsi SIBIMA"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-valuenow="{{ $progressPercent }}"
                    style="cursor: ew-resize"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="iso-svg" viewBox="0 0 640 380" role="img" aria-label="Instrumen isometrik perjalanan skripsi SIBIMA. Kereta pembawa 7 blok tahap skripsi bergeser sepanjang rel di bawah jarum ukur."><path class="iso-halo" d="M125.7 192.8L126 191.7L126.7 190.7L127.8 189.8L129.2 189L245.5 136.7L247.2 136.1L249.1 135.6L251.1 135.4L253.3 135.3L255.3 135.5L257.3 135.8L259.1 136.4L260.7 137.1L511.6 276.4L512.8 277.3L513.7 278.2L514.2 279.2L514.3 280.3L514.3 294.3L514 295.4L513.3 296.4L512.2 297.3L510.8 298L394.5 350.4L392.8 351L390.9 351.5L388.9 351.7L386.7 351.8L384.7 351.6L382.7 351.3L380.9 350.7L379.3 350L128.4 210.7L127.2 209.8L126.3 208.9L125.8 207.8L125.7 206.8Z"/><g class="iso-solid"><path class="iso-fill" d="M241.9 165.9L242.3 164.7L243.4 163.6L245 162.7L247 162L249.3 161.6L251.8 161.5L254.2 161.7L256.4 162.2L258.3 163L259.7 164L260.5 165.2L260.7 166.4L260.7 168.3L260.3 169.5L259.2 170.6L257.6 171.6L255.6 172.3L253.3 172.7L250.8 172.8L248.4 172.5L246.2 172L244.3 171.2L242.9 170.2L242.1 169L241.9 167.8Z"/><path class="iso-shade" data-shade="0" d="M257.6 171.6L255.6 172.3L255.6 170.4L257.6 169.7ZM260.7 168.3L260.3 169.5L260.3 167.6L260.7 166.4ZM260.3 169.5L259.2 170.6L259.2 168.8L260.3 167.6ZM259.2 170.6L257.6 171.6L257.6 169.7L259.2 168.8Z"/><path class="iso-shade" data-shade="1" d="M255.6 172.3L253.3 172.7L253.3 170.8L255.6 170.4ZM253.3 172.7L250.8 172.8L250.8 170.9L253.3 170.8Z"/><path class="iso-shade" data-shade="2" d="M250.8 172.8L248.4 172.5L248.4 170.7L250.8 170.9ZM248.4 172.5L246.2 172L246.2 170.1L248.4 170.7Z"/><path class="iso-shade" data-shade="3" d="M246.2 172L244.3 171.2L244.3 169.3L246.2 170.1ZM244.3 171.2L242.9 170.2L242.9 168.3L244.3 169.3ZM242.9 170.2L242.1 169L242.1 167.2L242.9 168.3ZM242.1 169L241.9 167.8L241.9 165.9L242.1 167.2Z"/><path class="iso-top" d="M257.6 169.7L255.6 170.4L253.3 170.8L250.8 170.9L248.4 170.7L246.2 170.1L244.3 169.3L242.9 168.3L242.1 167.2L241.9 165.9L242.3 164.7L243.4 163.6L245 162.7L247 162L249.3 161.6L251.8 161.5L254.2 161.7L256.4 162.2L258.3 163L259.7 164L260.5 165.2L260.7 166.4L260.3 167.6L259.2 168.8Z"/><path class="iso-line iso-crease" data-tone="faint" d="M260.7 166.4L260.3 167.6L259.2 168.8L257.6 169.7L255.6 170.4L253.3 170.8L250.8 170.9L248.4 170.7L246.2 170.1L244.3 169.3L242.9 168.3L242.1 167.2L241.9 165.9"/><path class="iso-line iso-edge" data-tone="lo" d="M241.9 165.9L242.3 164.7L243.4 163.6L245 162.7L247 162L249.3 161.6L251.8 161.5L254.2 161.7L256.4 162.2L258.3 163L259.7 164L260.5 165.2L260.7 166.4M260.7 168.3L260.3 169.5L259.2 170.6L257.6 171.6L255.6 172.3L253.3 172.7L250.8 172.8L248.4 172.5L246.2 172L244.3 171.2L242.9 170.2L242.1 169L241.9 167.8M241.9 165.9L241.9 167.8M260.7 166.4L260.7 168.3"/></g><g class="iso-solid"><path class="iso-fill" d="M244 162L244.4 161.1L245.2 160.2L246.4 159.5L248 159L249.8 158.7L251.7 158.6L253.5 158.8L255.3 159.2L256.7 159.8L257.8 160.6L258.4 161.5L258.6 162.4L258.6 166.4L258.2 167.3L257.4 168.2L256.2 168.9L254.6 169.4L252.8 169.8L250.9 169.8L249 169.7L247.3 169.2L245.9 168.6L244.8 167.8L244.2 166.9L244 166Z"/><path class="iso-shade" data-shade="0" d="M256.2 168.9L254.6 169.4L254.6 165.5L256.2 164.9ZM258.6 166.4L258.2 167.3L258.2 163.3L258.6 162.4ZM258.2 167.3L257.4 168.2L257.4 164.2L258.2 163.3ZM257.4 168.2L256.2 168.9L256.2 164.9L257.4 164.2Z"/><path class="iso-shade" data-shade="1" d="M254.6 169.4L252.8 169.8L252.8 165.8L254.6 165.5ZM252.8 169.8L250.9 169.8L250.9 165.9L252.8 165.8Z"/><path class="iso-shade" data-shade="2" d="M250.9 169.8L249 169.7L249 165.7L250.9 165.9ZM249 169.7L247.3 169.2L247.3 165.3L249 165.7Z"/><path class="iso-shade" data-shade="3" d="M247.3 169.2L245.9 168.6L245.9 164.7L247.3 165.3ZM245.9 168.6L244.8 167.8L244.8 163.9L245.9 164.7ZM244.8 167.8L244.2 166.9L244.2 163L244.8 163.9ZM244.2 166.9L244 166L244 162L244.2 163Z"/><path class="iso-top" d="M256.2 164.9L254.6 165.5L252.8 165.8L250.9 165.9L249 165.7L247.3 165.3L245.9 164.7L244.8 163.9L244.2 163L244 162L244.4 161.1L245.2 160.2L246.4 159.5L248 159L249.8 158.7L251.7 158.6L253.5 158.8L255.3 159.2L256.7 159.8L257.8 160.6L258.4 161.5L258.6 162.4L258.2 163.3L257.4 164.2Z"/><path class="iso-line iso-crease" data-tone="faint" d="M258.6 162.4L258.2 163.3L257.4 164.2L256.2 164.9L254.6 165.5L252.8 165.8L250.9 165.9L249 165.7L247.3 165.3L245.9 164.7L244.8 163.9L244.2 163L244 162"/><path class="iso-line iso-edge" data-tone="mid" d="M244 162L244.4 161.1L245.2 160.2L246.4 159.5L248 159L249.8 158.7L251.7 158.6L253.5 158.8L255.3 159.2L256.7 159.8L257.8 160.6L258.4 161.5L258.6 162.4M258.6 166.4L258.2 167.3L257.4 168.2L256.2 168.9L254.6 169.4L252.8 169.8L250.9 169.8L249 169.7L247.3 169.2L245.9 168.6L244.8 167.8L244.2 166.9L244 166M244 162L244 166M258.6 162.4L258.6 166.4"/></g><g class="iso-solid"><path class="iso-fill" d="M153.7 205.6L154.1 204.4L155.2 203.3L156.8 202.4L158.8 201.7L161.1 201.3L163.6 201.2L166 201.4L168.2 201.9L170.1 202.7L171.5 203.8L172.3 204.9L172.5 206.1L172.5 208L172.1 209.2L171 210.3L169.4 211.3L167.4 212L165.1 212.4L162.6 212.5L160.2 212.3L158 211.7L156.1 210.9L154.7 209.9L153.9 208.7L153.7 207.5Z"/><path class="iso-shade" data-shade="0" d="M169.4 211.3L167.4 212L167.4 210.1L169.4 209.4ZM172.5 208L172.1 209.2L172.1 207.4L172.5 206.1ZM172.1 209.2L171 210.3L171 208.5L172.1 207.4ZM171 210.3L169.4 211.3L169.4 209.4L171 208.5Z"/><path class="iso-shade" data-shade="1" d="M167.4 212L165.1 212.4L165.1 210.5L167.4 210.1ZM165.1 212.4L162.6 212.5L162.6 210.6L165.1 210.5Z"/><path class="iso-shade" data-shade="2" d="M162.6 212.5L160.2 212.3L160.2 210.4L162.6 210.6ZM160.2 212.3L158 211.7L158 209.9L160.2 210.4Z"/><path class="iso-shade" data-shade="3" d="M158 211.7L156.1 210.9L156.1 209.1L158 209.9ZM156.1 210.9L154.7 209.9L154.7 208L156.1 209.1ZM154.7 209.9L153.9 208.7L153.9 206.9L154.7 208ZM153.9 208.7L153.7 207.5L153.7 205.6L153.9 206.9Z"/><path class="iso-top" d="M169.4 209.4L167.4 210.1L165.1 210.5L162.6 210.6L160.2 210.4L158 209.9L156.1 209.1L154.7 208L153.9 206.9L153.7 205.6L154.1 204.4L155.2 203.3L156.8 202.4L158.8 201.7L161.1 201.3L163.6 201.2L166 201.4L168.2 201.9L170.1 202.7L171.5 203.8L172.3 204.9L172.5 206.1L172.1 207.4L171 208.5Z"/><path class="iso-line iso-crease" data-tone="faint" d="M172.5 206.1L172.1 207.4L171 208.5L169.4 209.4L167.4 210.1L165.1 210.5L162.6 210.6L160.2 210.4L158 209.9L156.1 209.1L154.7 208L153.9 206.9L153.7 205.6"/><path class="iso-line iso-edge" data-tone="lo" d="M153.7 205.6L154.1 204.4L155.2 203.3L156.8 202.4L158.8 201.7L161.1 201.3L163.6 201.2L166 201.4L168.2 201.9L170.1 202.7L171.5 203.8L172.3 204.9L172.5 206.1M172.5 208L172.1 209.2L171 210.3L169.4 211.3L167.4 212L165.1 212.4L162.6 212.5L160.2 212.3L158 211.7L156.1 210.9L154.7 209.9L153.9 208.7L153.7 207.5M153.7 205.6L153.7 207.5M172.5 206.1L172.5 208"/></g><g class="iso-solid"><path class="iso-fill" d="M155.8 201.7L156.2 200.8L157 199.9L158.2 199.2L159.8 198.7L161.6 198.4L163.5 198.3L165.3 198.5L167.1 198.9L168.5 199.5L169.6 200.3L170.2 201.2L170.4 202.1L170.4 206.1L170 207L169.2 207.9L168 208.6L166.4 209.1L164.6 209.5L162.7 209.5L160.8 209.4L159.1 209L157.7 208.3L156.6 207.5L156 206.7L155.8 205.7Z"/><path class="iso-shade" data-shade="0" d="M168 208.6L166.4 209.1L166.4 205.2L168 204.6ZM170.4 206.1L170 207L170 203.1L170.4 202.1ZM170 207L169.2 207.9L169.2 203.9L170 203.1ZM169.2 207.9L168 208.6L168 204.6L169.2 203.9Z"/><path class="iso-shade" data-shade="1" d="M166.4 209.1L164.6 209.5L164.6 205.5L166.4 205.2ZM164.6 209.5L162.7 209.5L162.7 205.6L164.6 205.5Z"/><path class="iso-shade" data-shade="2" d="M162.7 209.5L160.8 209.4L160.8 205.4L162.7 205.6ZM160.8 209.4L159.1 209L159.1 205L160.8 205.4Z"/><path class="iso-shade" data-shade="3" d="M159.1 209L157.7 208.3L157.7 204.4L159.1 205ZM157.7 208.3L156.6 207.5L156.6 203.6L157.7 204.4ZM156.6 207.5L156 206.7L156 202.7L156.6 203.6ZM156 206.7L155.8 205.7L155.8 201.7L156 202.7Z"/><path class="iso-top" d="M168 204.6L166.4 205.2L164.6 205.5L162.7 205.6L160.8 205.4L159.1 205L157.7 204.4L156.6 203.6L156 202.7L155.8 201.7L156.2 200.8L157 199.9L158.2 199.2L159.8 198.7L161.6 198.4L163.5 198.3L165.3 198.5L167.1 198.9L168.5 199.5L169.6 200.3L170.2 201.2L170.4 202.1L170 203.1L169.2 203.9Z"/><path class="iso-line iso-crease" data-tone="faint" d="M170.4 202.1L170 203.1L169.2 203.9L168 204.6L166.4 205.2L164.6 205.5L162.7 205.6L160.8 205.4L159.1 205L157.7 204.4L156.6 203.6L156 202.7L155.8 201.7"/><path class="iso-line iso-edge" data-tone="mid" d="M155.8 201.7L156.2 200.8L157 199.9L158.2 199.2L159.8 198.7L161.6 198.4L163.5 198.3L165.3 198.5L167.1 198.9L168.5 199.5L169.6 200.3L170.2 201.2L170.4 202.1M170.4 206.1L170 207L169.2 207.9L168 208.6L166.4 209.1L164.6 209.5L162.7 209.5L160.8 209.4L159.1 209L157.7 208.3L156.6 207.5L156 206.7L155.8 205.7M155.8 201.7L155.8 205.7M170.4 202.1L170.4 206.1"/></g><g class="iso-solid"><path class="iso-fill" d="M467.5 291.2L467.9 290L469 288.9L470.6 288L472.6 287.3L474.9 286.9L477.4 286.8L479.8 287L482 287.5L483.9 288.3L485.3 289.3L486.1 290.5L486.3 291.7L486.3 293.6L485.9 294.8L484.8 295.9L483.2 296.8L481.2 297.5L478.9 298L476.4 298.1L474 297.8L471.8 297.3L469.9 296.5L468.5 295.5L467.7 294.3L467.5 293.1Z"/><path class="iso-shade" data-shade="0" d="M483.2 296.8L481.2 297.5L481.2 295.7L483.2 295ZM486.3 293.6L485.9 294.8L485.9 292.9L486.3 291.7ZM485.9 294.8L484.8 295.9L484.8 294L485.9 292.9ZM484.8 295.9L483.2 296.8L483.2 295L484.8 294Z"/><path class="iso-shade" data-shade="1" d="M481.2 297.5L478.9 298L478.9 296.1L481.2 295.7ZM478.9 298L476.4 298.1L476.4 296.2L478.9 296.1Z"/><path class="iso-shade" data-shade="2" d="M476.4 298.1L474 297.8L474 296L476.4 296.2ZM474 297.8L471.8 297.3L471.8 295.4L474 296Z"/><path class="iso-shade" data-shade="3" d="M471.8 297.3L469.9 296.5L469.9 294.6L471.8 295.4ZM469.9 296.5L468.5 295.5L468.5 293.6L469.9 294.6ZM468.5 295.5L467.7 294.3L467.7 292.5L468.5 293.6ZM467.7 294.3L467.5 293.1L467.5 291.2L467.7 292.5Z"/><path class="iso-top" d="M483.2 295L481.2 295.7L478.9 296.1L476.4 296.2L474 296L471.8 295.4L469.9 294.6L468.5 293.6L467.7 292.5L467.5 291.2L467.9 290L469 288.9L470.6 288L472.6 287.3L474.9 286.9L477.4 286.8L479.8 287L482 287.5L483.9 288.3L485.3 289.3L486.1 290.5L486.3 291.7L485.9 292.9L484.8 294Z"/><path class="iso-line iso-crease" data-tone="faint" d="M486.3 291.7L485.9 292.9L484.8 294L483.2 295L481.2 295.7L478.9 296.1L476.4 296.2L474 296L471.8 295.4L469.9 294.6L468.5 293.6L467.7 292.5L467.5 291.2"/><path class="iso-line iso-edge" data-tone="lo" d="M467.5 291.2L467.9 290L469 288.9L470.6 288L472.6 287.3L474.9 286.9L477.4 286.8L479.8 287L482 287.5L483.9 288.3L485.3 289.3L486.1 290.5L486.3 291.7M486.3 293.6L485.9 294.8L484.8 295.9L483.2 296.8L481.2 297.5L478.9 298L476.4 298.1L474 297.8L471.8 297.3L469.9 296.5L468.5 295.5L467.7 294.3L467.5 293.1M467.5 291.2L467.5 293.1M486.3 291.7L486.3 293.6"/></g><g class="iso-solid"><path class="iso-fill" d="M469.6 287.3L470 286.4L470.8 285.5L472 284.8L473.6 284.3L475.4 283.9L477.3 283.9L479.2 284L480.9 284.4L482.3 285.1L483.4 285.8L484 286.7L484.2 287.7L484.2 291.7L483.8 292.6L483 293.5L481.8 294.2L480.2 294.7L478.4 295L476.5 295.1L474.7 294.9L472.9 294.5L471.5 293.9L470.4 293.1L469.8 292.2L469.6 291.3Z"/><path class="iso-shade" data-shade="0" d="M481.8 294.2L480.2 294.7L480.2 290.7L481.8 290.2ZM484.2 291.7L483.8 292.6L483.8 288.6L484.2 287.7ZM483.8 292.6L483 293.5L483 289.5L483.8 288.6ZM483 293.5L481.8 294.2L481.8 290.2L483 289.5Z"/><path class="iso-shade" data-shade="1" d="M480.2 294.7L478.4 295L478.4 291.1L480.2 290.7ZM478.4 295L476.5 295.1L476.5 291.1L478.4 291.1Z"/><path class="iso-shade" data-shade="2" d="M476.5 295.1L474.7 294.9L474.7 291L476.5 291.1ZM474.7 294.9L472.9 294.5L472.9 290.6L474.7 291Z"/><path class="iso-shade" data-shade="3" d="M472.9 294.5L471.5 293.9L471.5 289.9L472.9 290.6ZM471.5 293.9L470.4 293.1L470.4 289.2L471.5 289.9ZM470.4 293.1L469.8 292.2L469.8 288.3L470.4 289.2ZM469.8 292.2L469.6 291.3L469.6 287.3L469.8 288.3Z"/><path class="iso-top" d="M481.8 290.2L480.2 290.7L478.4 291.1L476.5 291.1L474.7 291L472.9 290.6L471.5 289.9L470.4 289.2L469.8 288.3L469.6 287.3L470 286.4L470.8 285.5L472 284.8L473.6 284.3L475.4 283.9L477.3 283.9L479.2 284L480.9 284.4L482.3 285.1L483.4 285.8L484 286.7L484.2 287.7L483.8 288.6L483 289.5Z"/><path class="iso-line iso-crease" data-tone="faint" d="M484.2 287.7L483.8 288.6L483 289.5L481.8 290.2L480.2 290.7L478.4 291.1L476.5 291.1L474.7 291L472.9 290.6L471.5 289.9L470.4 289.2L469.8 288.3L469.6 287.3"/><path class="iso-line iso-edge" data-tone="mid" d="M469.6 287.3L470 286.4L470.8 285.5L472 284.8L473.6 284.3L475.4 283.9L477.3 283.9L479.2 284L480.9 284.4L482.3 285.1L483.4 285.8L484 286.7L484.2 287.7M484.2 291.7L483.8 292.6L483 293.5L481.8 294.2L480.2 294.7L478.4 295L476.5 295.1L474.7 294.9L472.9 294.5L471.5 293.9L470.4 293.1L469.8 292.2L469.6 291.3M469.6 287.3L469.6 291.3M484.2 287.7L484.2 291.7"/></g><g class="iso-solid"><path class="iso-fill" d="M379.3 330.9L379.7 329.7L380.8 328.6L382.4 327.7L384.4 327L386.7 326.6L389.2 326.5L391.6 326.7L393.8 327.2L395.7 328L397.1 329L397.9 330.2L398.1 331.4L398.1 333.3L397.7 334.5L396.6 335.6L395 336.6L393 337.3L390.7 337.7L388.2 337.8L385.8 337.5L383.6 337L381.7 336.2L380.3 335.2L379.5 334L379.3 332.8Z"/><path class="iso-shade" data-shade="0" d="M395 336.6L393 337.3L393 335.4L395 334.7ZM398.1 333.3L397.7 334.5L397.7 332.6L398.1 331.4ZM397.7 334.5L396.6 335.6L396.6 333.8L397.7 332.6ZM396.6 335.6L395 336.6L395 334.7L396.6 333.8Z"/><path class="iso-shade" data-shade="1" d="M393 337.3L390.7 337.7L390.7 335.8L393 335.4ZM390.7 337.7L388.2 337.8L388.2 335.9L390.7 335.8Z"/><path class="iso-shade" data-shade="2" d="M388.2 337.8L385.8 337.5L385.8 335.7L388.2 335.9ZM385.8 337.5L383.6 337L383.6 335.1L385.8 335.7Z"/><path class="iso-shade" data-shade="3" d="M383.6 337L381.7 336.2L381.7 334.3L383.6 335.1ZM381.7 336.2L380.3 335.2L380.3 333.3L381.7 334.3ZM380.3 335.2L379.5 334L379.5 332.2L380.3 333.3ZM379.5 334L379.3 332.8L379.3 330.9L379.5 332.2Z"/><path class="iso-top" d="M395 334.7L393 335.4L390.7 335.8L388.2 335.9L385.8 335.7L383.6 335.1L381.7 334.3L380.3 333.3L379.5 332.2L379.3 330.9L379.7 329.7L380.8 328.6L382.4 327.7L384.4 327L386.7 326.6L389.2 326.5L391.6 326.7L393.8 327.2L395.7 328L397.1 329L397.9 330.2L398.1 331.4L397.7 332.6L396.6 333.8Z"/><path class="iso-line iso-crease" data-tone="faint" d="M398.1 331.4L397.7 332.6L396.6 333.8L395 334.7L393 335.4L390.7 335.8L388.2 335.9L385.8 335.7L383.6 335.1L381.7 334.3L380.3 333.3L379.5 332.2L379.3 330.9"/><path class="iso-line iso-edge" data-tone="lo" d="M379.3 330.9L379.7 329.7L380.8 328.6L382.4 327.7L384.4 327L386.7 326.6L389.2 326.5L391.6 326.7L393.8 327.2L395.7 328L397.1 329L397.9 330.2L398.1 331.4M398.1 333.3L397.7 334.5L396.6 335.6L395 336.6L393 337.3L390.7 337.7L388.2 337.8L385.8 337.5L383.6 337L381.7 336.2L380.3 335.2L379.5 334L379.3 332.8M379.3 330.9L379.3 332.8M398.1 331.4L398.1 333.3"/></g><g class="iso-solid"><path class="iso-fill" d="M381.4 327L381.8 326.1L382.6 325.2L383.8 324.5L385.4 324L387.2 323.6L389.1 323.6L391 323.7L392.7 324.2L394.1 324.8L395.2 325.6L395.8 326.5L396 327.4L396 331.4L395.6 332.3L394.8 333.2L393.6 333.9L392 334.4L390.2 334.7L388.3 334.8L386.5 334.6L384.7 334.2L383.3 333.6L382.2 332.8L381.6 331.9L381.4 331Z"/><path class="iso-shade" data-shade="0" d="M393.6 333.9L392 334.4L392 330.5L393.6 329.9ZM396 331.4L395.6 332.3L395.6 328.3L396 327.4ZM395.6 332.3L394.8 333.2L394.8 329.2L395.6 328.3ZM394.8 333.2L393.6 333.9L393.6 329.9L394.8 329.2Z"/><path class="iso-shade" data-shade="1" d="M392 334.4L390.2 334.7L390.2 330.8L392 330.5ZM390.2 334.7L388.3 334.8L388.3 330.8L390.2 330.8Z"/><path class="iso-shade" data-shade="2" d="M388.3 334.8L386.5 334.6L386.5 330.7L388.3 330.8ZM386.5 334.6L384.7 334.2L384.7 330.3L386.5 330.7Z"/><path class="iso-shade" data-shade="3" d="M384.7 334.2L383.3 333.6L383.3 329.6L384.7 330.3ZM383.3 333.6L382.2 332.8L382.2 328.9L383.3 329.6ZM382.2 332.8L381.6 331.9L381.6 328L382.2 328.9ZM381.6 331.9L381.4 331L381.4 327L381.6 328Z"/><path class="iso-top" d="M393.6 329.9L392 330.5L390.2 330.8L388.3 330.8L386.5 330.7L384.7 330.3L383.3 329.6L382.2 328.9L381.6 328L381.4 327L381.8 326.1L382.6 325.2L383.8 324.5L385.4 324L387.2 323.6L389.1 323.6L391 323.7L392.7 324.2L394.1 324.8L395.2 325.6L395.8 326.5L396 327.4L395.6 328.3L394.8 329.2Z"/><path class="iso-line iso-crease" data-tone="faint" d="M396 327.4L395.6 328.3L394.8 329.2L393.6 329.9L392 330.5L390.2 330.8L388.3 330.8L386.5 330.7L384.7 330.3L383.3 329.6L382.2 328.9L381.6 328L381.4 327"/><path class="iso-line iso-edge" data-tone="mid" d="M381.4 327L381.8 326.1L382.6 325.2L383.8 324.5L385.4 324L387.2 323.6L389.1 323.6L391 323.7L392.7 324.2L394.1 324.8L395.2 325.6L395.8 326.5L396 327.4M396 331.4L395.6 332.3L394.8 333.2L393.6 333.9L392 334.4L390.2 334.7L388.3 334.8L386.5 334.6L384.7 334.2L383.3 333.6L382.2 332.8L381.6 331.9L381.4 331M381.4 327L381.4 331M396 327.4L396 331.4"/></g><g class="iso-solid"><path class="iso-fill" d="M125.7 186.9L126.2 185.5L127.4 184.3L129.2 183.2L245.5 130.9L247.8 130.1L250.4 129.6L253.3 129.5L256 129.7L258.6 130.3L260.7 131.3L511.6 270.6L513.2 271.7L514.1 273.1L514.3 274.5L514.3 288.5L513.8 289.9L512.6 291.1L510.8 292.2L394.5 344.6L392.2 345.3L389.6 345.8L386.7 345.9L384 345.7L381.4 345.1L379.3 344.2L128.4 204.8L126.8 203.7L125.9 202.3L125.7 200.9Z"/><path class="iso-shade" data-shade="0" d="M514.3 288.5L513.8 289.9L513.8 275.9L514.3 274.5ZM513.8 289.9L512.6 291.1L512.6 277.1L513.8 275.9ZM512.6 291.1L510.8 292.2L510.8 278.2L512.6 277.1ZM510.8 292.2L394.5 344.6L394.5 330.5L510.8 278.2ZM394.5 344.6L392.2 345.3L392.2 331.3L394.5 330.5Z"/><path class="iso-shade" data-shade="1" d="M392.2 345.3L389.6 345.8L389.6 331.8L392.2 331.3ZM389.6 345.8L386.7 345.9L386.7 331.9L389.6 331.8Z"/><path class="iso-shade" data-shade="2" d="M386.7 345.9L384 345.7L384 331.7L386.7 331.9ZM384 345.7L381.4 345.1L381.4 331L384 331.7Z"/><path class="iso-shade" data-shade="3" d="M381.4 345.1L379.3 344.2L379.3 330.1L381.4 331ZM379.3 344.2L128.4 204.8L128.4 190.8L379.3 330.1ZM128.4 204.8L126.8 203.7L126.8 189.7L128.4 190.8ZM126.8 203.7L125.9 202.3L125.9 188.3L126.8 189.7ZM125.9 202.3L125.7 200.9L125.7 186.9L125.9 188.3Z"/><path class="iso-top" d="M511.6 270.6L513.2 271.7L514.1 273.1L514.3 274.5L513.8 275.9L512.6 277.1L510.8 278.2L394.5 330.5L392.2 331.3L389.6 331.8L386.7 331.9L384 331.7L381.4 331L379.3 330.1L128.4 190.8L126.8 189.7L125.9 188.3L125.7 186.9L126.2 185.5L127.4 184.3L129.2 183.2L245.5 130.9L247.8 130.1L250.4 129.6L253.3 129.5L256 129.7L258.6 130.3L260.7 131.3Z"/><path class="iso-line iso-crease" data-tone="faint" d="M514.3 274.5L513.8 275.9L512.6 277.1L510.8 278.2L394.5 330.5L392.2 331.3L389.6 331.8L386.7 331.9L384 331.7L381.4 331L379.3 330.1L128.4 190.8L126.8 189.7L125.9 188.3L125.7 186.9"/><path class="iso-line iso-bevel" data-tone="faint" d="M514.3 274.5L511.8 275.5L510.8 276.5L509.2 277.4L393.2 329.7L391.2 330.4L389.1 330.7L386.9 330.8L384.6 330.6L382.6 330.1L380.8 329.4L130.1 190.2L128.7 189.2L128 188.1L125.7 186.9"/><path class="iso-line iso-edge" data-tone="mid" d="M125.7 186.9L126.2 185.5L127.4 184.3L129.2 183.2L245.5 130.9L247.8 130.1L250.4 129.6L253.3 129.5L256 129.7L258.6 130.3L260.7 131.3L511.6 270.6L513.2 271.7L514.1 273.1L514.3 274.5M514.3 288.5L513.8 289.9L512.6 291.1L510.8 292.2L394.5 344.6L392.2 345.3L389.6 345.8L386.7 345.9L384 345.7L381.4 345.1L379.3 344.2L128.4 204.8L126.8 203.7L125.9 202.3L125.7 200.9M514.3 274.5L514.3 288.5M125.7 186.9L125.7 200.9"/></g><path class="iso-line" data-tone="lo" d="M506.6 272.8L507.2 273.3L507.5 273.8L507.6 274.3L507.4 274.8L507 275.3L506.3 275.7L390 328L389.1 328.3L388.1 328.5L387.1 328.5L386.1 328.4L385.1 328.2L384.3 327.9L133.4 188.6L132.8 188.1L132.5 187.6L132.4 187.1L132.6 186.6L133 186.1L133.7 185.7L250 133.4L250.9 133.1L251.9 132.9L252.9 132.8L253.9 132.9L254.9 133.2L255.7 133.5Z"/><path class="iso-line" data-tone="lo" d="M254.5 137.9L253.3 138.2L252 138.2L250.8 138L249.9 137.5L249.5 136.9L249.7 136.2L250.5 135.7L251.7 135.3L253 135.3L254.2 135.6L255.1 136.1L255.5 136.7L255.2 137.3ZM501.7 275.2L500.6 275.5L499.3 275.5L498.1 275.3L497.2 274.8L496.8 274.2L497 273.5L497.8 273L498.9 272.7L500.2 272.6L501.5 272.9L502.4 273.4L502.7 274L502.5 274.6ZM142.2 188.4L141.1 188.7L139.8 188.8L138.5 188.5L137.6 188L137.3 187.4L137.5 186.7L138.3 186.2L139.4 185.9L140.7 185.8L141.9 186.1L142.8 186.6L143.2 187.2L143 187.9ZM389.5 325.7L388.3 326L387 326.1L385.8 325.8L384.9 325.3L384.5 324.7L384.8 324.1L385.5 323.5L386.7 323.2L388 323.2L389.2 323.4L390.1 323.9L390.5 324.5L390.3 325.2Z"/><g class="iso-dots" data-tone="mid"><circle cx="252.5" cy="136.8" r="0.5"/><circle cx="499.8" cy="274.1" r="0.5"/><circle cx="140.2" cy="187.3" r="0.5"/><circle cx="387.5" cy="324.6" r="0.5"/></g><g class="iso-solid"><path class="iso-fill" d="M144.2 190.7L144.3 190.4L144.7 190.1L149.7 187.8L150.3 187.7L151 187.7L151.6 187.9L386.2 318.2L386.5 318.5L386.5 319.2L386.5 319.5L386.1 319.8L381.1 322.1L380.5 322.2L379.8 322.2L379.2 322L144.6 191.7L144.2 191.4Z"/><path class="iso-shade" data-shade="0" d="M386.5 319.2L386.5 319.5L386.5 318.8L386.5 318.5ZM386.5 319.5L386.1 319.8L386.1 319.1L386.5 318.8ZM386.1 319.8L381.1 322.1L381.1 321.4L386.1 319.1Z"/><path class="iso-shade" data-shade="1" d="M381.1 322.1L380.5 322.2L380.5 321.5L381.1 321.4Z"/><path class="iso-shade" data-shade="2" d="M380.5 322.2L379.8 322.2L379.8 321.5L380.5 321.5Z"/><path class="iso-shade" data-shade="3" d="M379.8 322.2L379.2 322L379.2 321.3L379.8 321.5ZM379.2 322L144.6 191.7L144.6 191L379.2 321.3ZM144.6 191.7L144.2 191.4L144.2 190.7L144.6 191Z"/><path class="iso-top" d="M386.2 318.2L386.5 318.5L386.5 318.8L386.1 319.1L381.1 321.4L380.5 321.5L379.8 321.5L379.2 321.3L144.6 191L144.2 190.7L144.3 190.4L144.7 190.1L149.7 187.8L150.3 187.7L151 187.7L151.6 187.9Z"/><path class="iso-line iso-edge" data-tone="lo" d="M144.2 190.7L144.3 190.4L144.7 190.1L149.7 187.8L150.3 187.7L151 187.7L151.6 187.9L386.2 318.2L386.5 318.5M386.5 319.2L386.5 319.5L386.1 319.8L381.1 322.1L380.5 322.2L379.8 322.2L379.2 322L144.6 191.7L144.2 191.4M386.5 318.5L386.5 319.2M144.2 190.7L144.2 191.4"/></g><path class="iso-line" data-tone="lo" d="M153.5 189.7L151.5 190.6M157.1 191.7L155.1 192.6M160.7 193.7L158.7 194.6M164.3 195.7L162.3 196.6M171.5 199.7L169.5 200.7M175.1 201.8L173.1 202.7M178.7 203.8L176.7 204.7M182.4 205.8L180.3 206.7M189.6 209.8L187.6 210.7M193.2 211.8L191.2 212.7M196.8 213.8L194.8 214.7M200.4 215.8L198.4 216.7M207.6 219.8L205.6 220.7M211.2 221.8L209.2 222.7M214.8 223.8L212.8 224.7M218.4 225.8L216.4 226.7M225.7 229.8L223.7 230.7M229.3 231.8L227.3 232.7M232.9 233.8L230.9 234.7M236.5 235.8L234.5 236.7M243.7 239.8L241.7 240.7M247.3 241.8L245.3 242.7M250.9 243.8L248.9 244.8M254.5 245.9L252.5 246.8M261.8 249.9L259.8 250.8M265.4 251.9L263.4 252.8M269 253.9L267 254.8M272.6 255.9L270.6 256.8M279.8 259.9L277.8 260.8M283.4 261.9L281.4 262.8M287 263.9L285 264.8M290.6 265.9L288.6 266.8M297.9 269.9L295.9 270.8M301.5 271.9L299.5 272.8M305.1 273.9L303.1 274.8M308.7 275.9L306.7 276.8M315.9 279.9L313.9 280.8M319.5 281.9L317.5 282.8M323.1 283.9L321.1 284.8M326.7 285.9L324.7 286.8M334 290L332 290.9M337.6 292L335.6 292.9M341.2 294L339.2 294.9M344.8 296L342.8 296.9M352 300L350 300.9M355.6 302L353.6 302.9M359.2 304L357.2 304.9M362.8 306L360.8 306.9M370.1 310L368.1 310.9M373.7 312L371.7 312.9M377.3 314L375.3 314.9M380.9 316L378.9 316.9"/><path class="iso-line" data-tone="mid" d="M167.9 197.7L164.3 199.4M186 207.8L182.4 209.4M204 217.8L200.4 219.4M222.1 227.8L218.5 229.4M240.1 237.8L236.5 239.5M258.2 247.9L254.5 249.5M276.2 257.9L272.6 259.5M294.3 267.9L290.6 269.5M312.3 277.9L308.7 279.5M330.4 287.9L326.7 289.6M348.4 298L344.8 299.6M366.4 308L362.8 309.6"/><g class="iso-dots" data-tone="mid"><circle cx="149" cy="189.9" r="0.45"/><circle cx="381.8" cy="319.2" r="0.45"/></g><text class="iso-face-text" data-tone="lo" transform="matrix(0.902 0.501 -1.002 0.451 256.705 142.02)" font-size="2.3" text-anchor="start">SIBIMA BENCH</text><g class="iso-solid"><path class="iso-fill" d="M297 197.2L297.1 196.8L297.4 196.5L300.4 195.2L301.1 195L301.8 195L302.3 195.2L463 284.4L463.3 284.7L463.3 288.2L463.3 288.6L462.9 288.9L459.9 290.2L459.2 290.4L458.6 290.4L458 290.2L297.3 201L297 200.7Z"/><path class="iso-shade" data-shade="0" d="M463.3 288.2L463.3 288.6L463.3 285.1L463.3 284.7ZM463.3 288.6L462.9 288.9L462.9 285.4L463.3 285.1ZM462.9 288.9L459.9 290.2L459.9 286.7L462.9 285.4Z"/><path class="iso-shade" data-shade="1" d="M459.9 290.2L459.2 290.4L459.2 286.9L459.9 286.7Z"/><path class="iso-shade" data-shade="2" d="M459.2 290.4L458.6 290.4L458.6 286.9L459.2 286.9Z"/><path class="iso-shade" data-shade="3" d="M458.6 290.4L458 290.2L458 286.7L458.6 286.9ZM458 290.2L297.3 201L297.3 197.5L458 286.7ZM297.3 201L297 200.7L297 197.2L297.3 197.5Z"/><path class="iso-top" d="M463 284.4L463.3 284.7L463.3 285.1L462.9 285.4L459.9 286.7L459.2 286.9L458.6 286.9L458 286.7L297.3 197.5L297 197.2L297.1 196.8L297.4 196.5L300.4 195.2L301.1 195L301.8 195L302.3 195.2Z"/><path class="iso-line iso-crease" data-tone="faint" d="M463.3 284.7L463.3 285.1L462.9 285.4L459.9 286.7L459.2 286.9L458.6 286.9L458 286.7L297.3 197.5L297 197.2"/><path class="iso-line iso-bevel" data-tone="faint" d="M463.3 284.7L462.7 285L462.5 285.2L459.6 286.5L459.1 286.6L458.7 286.6L458.3 286.5L297.8 197.3L297 197.2"/><path class="iso-line iso-edge" data-tone="mid" d="M297 197.2L297.1 196.8L297.4 196.5L300.4 195.2L301.1 195L301.8 195L302.3 195.2L463 284.4L463.3 284.7M463.3 288.2L463.3 288.6L462.9 288.9L459.9 290.2L459.2 290.4L458.6 290.4L458 290.2L297.3 201L297 200.7M463.3 284.7L463.3 288.2M297 197.2L297 200.7"/></g><g class="iso-dots" data-tone="mid"><circle cx="304.3" cy="198.9" r="0.4"/><circle cx="380.2" cy="240.9" r="0.4"/><circle cx="456" cy="283" r="0.4"/></g><g class="iso-solid"><path class="iso-fill" d="M261.9 213L262 212.6L262.4 212.3L265.4 211L266 210.8L266.7 210.8L267.3 211L427.9 300.2L428.2 300.5L428.2 304L428.2 304.4L427.8 304.7L424.8 306L424.2 306.2L423.5 306.2L422.9 306L262.3 216.8L261.9 216.5Z"/><path class="iso-shade" data-shade="0" d="M428.2 304L428.2 304.4L428.2 300.9L428.2 300.5ZM428.2 304.4L427.8 304.7L427.8 301.2L428.2 300.9ZM427.8 304.7L424.8 306L424.8 302.5L427.8 301.2Z"/><path class="iso-shade" data-shade="1" d="M424.8 306L424.2 306.2L424.2 302.7L424.8 302.5Z"/><path class="iso-shade" data-shade="2" d="M424.2 306.2L423.5 306.2L423.5 302.7L424.2 302.7Z"/><path class="iso-shade" data-shade="3" d="M423.5 306.2L422.9 306L422.9 302.5L423.5 302.7ZM422.9 306L262.3 216.8L262.3 213.3L422.9 302.5ZM262.3 216.8L261.9 216.5L261.9 213L262.3 213.3Z"/><path class="iso-top" d="M427.9 300.2L428.2 300.5L428.2 300.9L427.8 301.2L424.8 302.5L424.2 302.7L423.5 302.7L422.9 302.5L262.3 213.3L261.9 213L262 212.6L262.4 212.3L265.4 211L266 210.8L266.7 210.8L267.3 211Z"/><path class="iso-line iso-crease" data-tone="faint" d="M428.2 300.5L428.2 300.9L427.8 301.2L424.8 302.5L424.2 302.7L423.5 302.7L422.9 302.5L262.3 213.3L261.9 213"/><path class="iso-line iso-bevel" data-tone="faint" d="M428.2 300.5L427.7 300.8L427.4 301L424.5 302.3L424.1 302.4L423.6 302.4L423.2 302.3L262.7 213.1L261.9 213"/><path class="iso-line iso-edge" data-tone="mid" d="M261.9 213L262 212.6L262.4 212.3L265.4 211L266 210.8L266.7 210.8L267.3 211L427.9 300.2L428.2 300.5M428.2 304L428.2 304.4L427.8 304.7L424.8 306L424.2 306.2L423.5 306.2L422.9 306L262.3 216.8L261.9 216.5M428.2 300.5L428.2 304M261.9 213L261.9 216.5"/></g><g class="iso-dots" data-tone="mid"><circle cx="269.3" cy="214.6" r="0.4"/><circle cx="345.1" cy="256.7" r="0.4"/><circle cx="420.9" cy="298.8" r="0.4"/></g><g class="iso-solid"><path class="iso-fill" d="M254.5 207.2L254.6 206.8L255 206.4L298.7 186.7L299.5 186.5L300.3 186.6L301 186.8L303.4 188.1L303.7 188.5L303.7 196.6L303.7 197.1L303.2 197.4L259.5 217.1L258.8 217.3L258 217.2L257.3 217L254.9 215.7L254.5 215.3Z"/><path class="iso-shade" data-shade="0" d="M303.7 196.6L303.7 197.1L303.7 188.9L303.7 188.5ZM303.7 197.1L303.2 197.4L303.2 189.2L303.7 188.9ZM303.2 197.4L259.5 217.1L259.5 208.9L303.2 189.2Z"/><path class="iso-shade" data-shade="1" d="M259.5 217.1L258.8 217.3L258.8 209.1L259.5 208.9Z"/><path class="iso-shade" data-shade="2" d="M258.8 217.3L258 217.2L258 209.1L258.8 209.1Z"/><path class="iso-shade" data-shade="3" d="M258 217.2L257.3 217L257.3 208.8L258 209.1ZM257.3 217L254.9 215.7L254.9 207.5L257.3 208.8ZM254.9 215.7L254.5 215.3L254.5 207.2L254.9 207.5Z"/><path class="iso-top" d="M303.4 188.1L303.7 188.5L303.7 188.9L303.2 189.2L259.5 208.9L258.8 209.1L258 209.1L257.3 208.8L254.9 207.5L254.5 207.2L254.6 206.8L255 206.4L298.7 186.7L299.5 186.5L300.3 186.6L301 186.8Z"/><path class="iso-line iso-crease" data-tone="faint" d="M303.7 188.5L303.7 188.9L303.2 189.2L259.5 208.9L258.8 209.1L258 209.1L257.3 208.8L254.9 207.5L254.5 207.2"/><path class="iso-line iso-bevel" data-tone="faint" d="M303.7 188.5L303.1 188.8L302.7 189L259.2 208.6L258.7 208.8L258.2 208.8L257.7 208.6L255.5 207.4L254.5 207.2"/><path class="iso-line iso-edge" data-tone="mid" d="M254.5 207.2L254.6 206.8L255 206.4L298.7 186.7L299.5 186.5L300.3 186.6L301 186.8L303.4 188.1L303.7 188.5M303.7 196.6L303.7 197.1L303.2 197.4L259.5 217.1L258.8 217.3L258 217.2L257.3 217L254.9 215.7L254.5 215.3M303.7 188.5L303.7 196.6M254.5 207.2L254.5 215.3"/></g><g class="iso-dots" data-tone="mid"><circle cx="297.2" cy="189.7" r="0.45"/><circle cx="261.1" cy="205.9" r="0.45"/></g><g class="iso-solid"><path class="iso-fill" d="M421.5 299.9L421.5 299.5L422 299.1L465.7 279.4L466.4 279.2L467.3 279.3L468 279.5L470.3 280.8L470.7 281.2L470.7 289.3L470.7 289.8L470.2 290.1L426.5 309.8L425.8 310L424.9 310L424.2 309.7L421.9 308.4L421.5 308.1Z"/><path class="iso-shade" data-shade="0" d="M470.7 289.3L470.7 289.8L470.7 281.6L470.7 281.2ZM470.7 289.8L470.2 290.1L470.2 281.9L470.7 281.6ZM470.2 290.1L426.5 309.8L426.5 301.6L470.2 281.9Z"/><path class="iso-shade" data-shade="1" d="M426.5 309.8L425.8 310L425.8 301.8L426.5 301.6Z"/><path class="iso-shade" data-shade="2" d="M425.8 310L424.9 310L424.9 301.8L425.8 301.8Z"/><path class="iso-shade" data-shade="3" d="M424.9 310L424.2 309.7L424.2 301.6L424.9 301.8ZM424.2 309.7L421.9 308.4L421.9 300.3L424.2 301.6ZM421.9 308.4L421.5 308.1L421.5 299.9L421.9 300.3Z"/><path class="iso-top" d="M470.3 280.8L470.7 281.2L470.7 281.6L470.2 281.9L426.5 301.6L425.8 301.8L424.9 301.8L424.2 301.6L421.9 300.3L421.5 299.9L421.5 299.5L422 299.1L465.7 279.4L466.4 279.2L467.3 279.3L468 279.5Z"/><path class="iso-line iso-crease" data-tone="faint" d="M470.7 281.2L470.7 281.6L470.2 281.9L426.5 301.6L425.8 301.8L424.9 301.8L424.2 301.6L421.9 300.3L421.5 299.9"/><path class="iso-line iso-bevel" data-tone="faint" d="M470.7 281.2L470 281.5L469.7 281.7L426.1 301.3L425.6 301.5L425.1 301.5L424.6 301.3L422.4 300.1L421.5 299.9"/><path class="iso-line iso-edge" data-tone="mid" d="M421.5 299.9L421.5 299.5L422 299.1L465.7 279.4L466.4 279.2L467.3 279.3L468 279.5L470.3 280.8L470.7 281.2M470.7 289.3L470.7 289.8L470.2 290.1L426.5 309.8L425.8 310L424.9 310L424.2 309.7L421.9 308.4L421.5 308.1M470.7 281.2L470.7 289.3M421.5 299.9L421.5 308.1"/></g><g class="iso-dots" data-tone="mid"><circle cx="464.1" cy="282.4" r="0.45"/><circle cx="428" cy="298.6" r="0.45"/></g><g class="iso-solid"><path class="iso-fill" d="M179.8 159.3L180.2 158.5L181.1 157.9L219.2 140.7L220.6 140.3L222.1 140.2L223.7 140.4L224.9 140.9L259.2 159.9L260 160.6L260.3 161.4L260.3 174.2L259.9 175L258.9 175.6L220.8 192.8L219.5 193.2L217.9 193.3L216.4 193.1L215.1 192.6L180.8 173.6L180 172.9L179.8 172.1Z"/><path class="iso-shade" data-shade="0" d="M260.3 174.2L259.9 175L259.9 162.1L260.3 161.4ZM259.9 175L258.9 175.6L258.9 162.8L259.9 162.1ZM258.9 175.6L220.8 192.8L220.8 179.9L258.9 162.8ZM220.8 192.8L219.5 193.2L219.5 180.3L220.8 179.9Z"/><path class="iso-shade" data-shade="1" d="M219.5 193.2L217.9 193.3L217.9 180.4L219.5 180.3Z"/><path class="iso-shade" data-shade="2" d="M217.9 193.3L216.4 193.1L216.4 180.2L217.9 180.4Z"/><path class="iso-shade" data-shade="3" d="M216.4 193.1L215.1 192.6L215.1 179.8L216.4 180.2ZM215.1 192.6L180.8 173.6L180.8 160.7L215.1 179.8ZM180.8 173.6L180 172.9L180 160L180.8 160.7ZM180 172.9L179.8 172.1L179.8 159.3L180 160Z"/><path class="iso-top" d="M259.2 159.9L260 160.6L260.3 161.4L259.9 162.1L258.9 162.8L220.8 179.9L219.5 180.3L217.9 180.4L216.4 180.2L215.1 179.8L180.8 160.7L180 160L179.8 159.3L180.2 158.5L181.1 157.9L219.2 140.7L220.6 140.3L222.1 140.2L223.7 140.4L224.9 140.9Z"/><path class="iso-line iso-crease" data-tone="faint" d="M260.3 161.4L259.9 162.1L258.9 162.8L220.8 179.9L219.5 180.3L217.9 180.4L216.4 180.2L215.1 179.8L180.8 160.7L180 160L179.8 159.3"/><path class="iso-line iso-bevel" data-tone="faint" d="M260.3 161.4L258.9 161.9L258.1 162.4L220.2 179.5L219.1 179.8L218 179.9L216.9 179.8L215.9 179.4L181.7 160.4L181 159.9L179.8 159.3"/><path class="iso-line iso-edge" data-tone="mid" d="M179.8 159.3L180.2 158.5L181.1 157.9L219.2 140.7L220.6 140.3L222.1 140.2L223.7 140.4L224.9 140.9L259.2 159.9L260 160.6L260.3 161.4M260.3 174.2L259.9 175L258.9 175.6L220.8 192.8L219.5 193.2L217.9 193.3L216.4 193.1L215.1 192.6L180.8 173.6L180 172.9L179.8 172.1M260.3 161.4L260.3 174.2M179.8 159.3L179.8 172.1"/></g><g class="iso-solid"><path class="iso-fill" d="M180.9 146.4L181.2 145.9L181.9 145.4L219.9 128.3L220.9 128L222.1 127.9L223.2 128L224.1 128.4L258.4 147.4L259 147.9L259.2 148.5L259.2 161.3L258.9 161.9L258.2 162.4L220.1 179.5L219.1 179.8L218 179.9L216.9 179.8L215.9 179.4L181.6 160.4L181 159.9L180.9 159.3Z"/><path class="iso-shade" data-shade="0" d="M259.2 161.3L258.9 161.9L258.9 149.1L259.2 148.5ZM258.9 161.9L258.2 162.4L258.2 149.5L258.9 149.1ZM258.2 162.4L220.1 179.5L220.1 166.7L258.2 149.5ZM220.1 179.5L219.1 179.8L219.1 167L220.1 166.7Z"/><path class="iso-shade" data-shade="1" d="M219.1 179.8L218 179.9L218 167L219.1 167Z"/><path class="iso-shade" data-shade="2" d="M218 179.9L216.9 179.8L216.9 166.9L218 167Z"/><path class="iso-shade" data-shade="3" d="M216.9 179.8L215.9 179.4L215.9 166.6L216.9 166.9ZM215.9 179.4L181.6 160.4L181.6 147.5L215.9 166.6ZM181.6 160.4L181 159.9L181 147L181.6 147.5ZM181 159.9L180.9 159.3L180.9 146.4L181 147Z"/><path class="iso-top" d="M258.4 147.4L259 147.9L259.2 148.5L258.9 149.1L258.2 149.5L220.1 166.7L219.1 167L218 167L216.9 166.9L215.9 166.6L181.6 147.5L181 147L180.9 146.4L181.2 145.9L181.9 145.4L219.9 128.3L220.9 128L222.1 127.9L223.2 128L224.1 128.4Z"/><path class="iso-line iso-crease" data-tone="faint" d="M259.2 148.5L258.9 149.1L258.2 149.5L220.1 166.7L219.1 167L218 167L216.9 166.9L215.9 166.6L181.6 147.5L181 147L180.9 146.4"/><path class="iso-line iso-bevel" data-tone="faint" d="M259.2 148.5L257.9 148.8L257.4 149.2L219.5 166.2L218.8 166.5L218 166.5L217.3 166.4L216.7 166.2L182.5 147.2L182.1 146.8L180.9 146.4"/><path class="iso-line iso-edge" data-tone="mid" d="M180.9 146.4L181.2 145.9L181.9 145.4L219.9 128.3L220.9 128L222.1 127.9L223.2 128L224.1 128.4L258.4 147.4L259 147.9L259.2 148.5M259.2 161.3L258.9 161.9L258.2 162.4L220.1 179.5L219.1 179.8L218 179.9L216.9 179.8L215.9 179.4L181.6 160.4L181 159.9L180.9 159.3M259.2 148.5L259.2 161.3M180.9 146.4L180.9 159.3"/></g><path class="iso-line" data-tone="faint" d="M256.2 148.4L218.1 165.6L183.8 146.5L221.9 129.4Z"/><g class="iso-dots" data-tone="mid"><circle cx="221.7" cy="131.3" r="0.45"/><circle cx="187.6" cy="146.6" r="0.45"/><circle cx="252.4" cy="148.3" r="0.45"/></g><g class="iso-solid"><path class="iso-fill" d="M213.9 151.7L214.2 150.7L215.2 149.7L216.5 148.9L218.3 148.3L220.3 148L222.4 147.9L224.4 148.1L226.3 148.5L228 149.2L229.1 150.1L229.9 151.1L230 152.1L230 156.8L229.6 157.8L228.7 158.8L227.4 159.6L225.6 160.2L223.6 160.6L221.5 160.6L219.4 160.4L217.5 160L215.9 159.3L214.7 158.4L214 157.4L213.9 156.4Z"/><path class="iso-shade" data-shade="0" d="M227.4 159.6L225.6 160.2L225.6 155.5L227.4 154.9ZM230 156.8L229.6 157.8L229.6 153.2L230 152.1ZM229.6 157.8L228.7 158.8L228.7 154.1L229.6 153.2ZM228.7 158.8L227.4 159.6L227.4 154.9L228.7 154.1Z"/><path class="iso-shade" data-shade="1" d="M225.6 160.2L223.6 160.6L223.6 155.9L225.6 155.5ZM223.6 160.6L221.5 160.6L221.5 156L223.6 155.9Z"/><path class="iso-shade" data-shade="2" d="M221.5 160.6L219.4 160.4L219.4 155.8L221.5 156ZM219.4 160.4L217.5 160L217.5 155.3L219.4 155.8Z"/><path class="iso-shade" data-shade="3" d="M217.5 160L215.9 159.3L215.9 154.6L217.5 155.3ZM215.9 159.3L214.7 158.4L214.7 153.8L215.9 154.6ZM214.7 158.4L214 157.4L214 152.8L214.7 153.8ZM214 157.4L213.9 156.4L213.9 151.7L214 152.8Z"/><path class="iso-top" d="M227.4 154.9L225.6 155.5L223.6 155.9L221.5 156L219.4 155.8L217.5 155.3L215.9 154.6L214.7 153.8L214 152.8L213.9 151.7L214.2 150.7L215.2 149.7L216.5 148.9L218.3 148.3L220.3 148L222.4 147.9L224.4 148.1L226.3 148.5L228 149.2L229.1 150.1L229.9 151.1L230 152.1L229.6 153.2L228.7 154.1Z"/><path class="iso-line iso-crease" data-tone="faint" d="M230 152.1L229.6 153.2L228.7 154.1L227.4 154.9L225.6 155.5L223.6 155.9L221.5 156L219.4 155.8L217.5 155.3L215.9 154.6L214.7 153.8L214 152.8L213.9 151.7"/><path class="iso-line iso-edge" data-tone="mid" d="M213.9 151.7L214.2 150.7L215.2 149.7L216.5 148.9L218.3 148.3L220.3 148L222.4 147.9L224.4 148.1L226.3 148.5L228 149.2L229.1 150.1L229.9 151.1L230 152.1M230 156.8L229.6 157.8L228.7 158.8L227.4 159.6L225.6 160.2L223.6 160.6L221.5 160.6L219.4 160.4L217.5 160L215.9 159.3L214.7 158.4L214 157.4L213.9 156.4M213.9 151.7L213.9 156.4M230 152.1L230 156.8"/></g><path class="iso-line" data-tone="lo" d="M227.4 159.1L227.4 155.4M225.9 159.7L225.9 155.9M224.2 160L224.2 156.3M222.4 160.2L222.4 156.4M220.6 160.1L220.6 156.4M218.9 159.9L218.9 156.1M217.3 159.4L217.3 155.7M215.9 158.8L215.9 155.1M214.9 158.1L214.9 154.4M214.2 157.3L214.2 153.5M229.9 156.8L229.9 153.1M229.4 157.7L229.4 153.9M228.6 158.5L228.6 154.7"/><path class="iso-line" data-tone="hi" d="M221.9 151.9L227.4 154.9"/><g class="iso-dots" data-tone="hi"><circle cx="221.9" cy="151.9" r="0.5"/></g><g class="iso-solid"><path class="iso-fill" d="M213.3 142.9L213.5 141.9L214.3 141L215.5 140.3L217.1 139.8L218.9 139.5L220.9 139.5L222.7 139.7L224.3 140.2L225.6 140.9L226.5 141.8L226.8 142.7L226.8 147.4L226.5 148.4L225.8 149.2L224.5 150L222.9 150.5L221.1 150.8L219.2 150.8L217.3 150.6L215.7 150.1L214.4 149.3L213.6 148.5L213.3 147.5Z"/><path class="iso-shade" data-shade="0" d="M224.5 150L222.9 150.5L222.9 145.8L224.5 145.3ZM226.8 147.4L226.5 148.4L226.5 143.7L226.8 142.7ZM226.5 148.4L225.8 149.2L225.8 144.6L226.5 143.7ZM225.8 149.2L224.5 150L224.5 145.3L225.8 144.6Z"/><path class="iso-shade" data-shade="1" d="M222.9 150.5L221.1 150.8L221.1 146.1L222.9 145.8ZM221.1 150.8L219.2 150.8L219.2 146.1L221.1 146.1Z"/><path class="iso-shade" data-shade="2" d="M219.2 150.8L217.3 150.6L217.3 145.9L219.2 146.1Z"/><path class="iso-shade" data-shade="3" d="M217.3 150.6L215.7 150.1L215.7 145.4L217.3 145.9ZM215.7 150.1L214.4 149.3L214.4 144.7L215.7 145.4ZM214.4 149.3L213.6 148.5L213.6 143.8L214.4 144.7ZM213.6 148.5L213.3 147.5L213.3 142.9L213.6 143.8Z"/><path class="iso-top" d="M224.5 145.3L222.9 145.8L221.1 146.1L219.2 146.1L217.3 145.9L215.7 145.4L214.4 144.7L213.6 143.8L213.3 142.9L213.5 141.9L214.3 141L215.5 140.3L217.1 139.8L218.9 139.5L220.9 139.5L222.7 139.7L224.3 140.2L225.6 140.9L226.5 141.8L226.8 142.7L226.5 143.7L225.8 144.6Z"/><path class="iso-line iso-crease" data-tone="faint" d="M226.8 142.7L226.5 143.7L225.8 144.6L224.5 145.3L222.9 145.8L221.1 146.1L219.2 146.1L217.3 145.9L215.7 145.4L214.4 144.7L213.6 143.8L213.3 142.9"/><path class="iso-line iso-edge" data-tone="mid" d="M213.3 142.9L213.5 141.9L214.3 141L215.5 140.3L217.1 139.8L218.9 139.5L220.9 139.5L222.7 139.7L224.3 140.2L225.6 140.9L226.5 141.8L226.8 142.7M226.8 147.4L226.5 148.4L225.8 149.2L224.5 150L222.9 150.5L221.1 150.8L219.2 150.8L217.3 150.6L215.7 150.1L214.4 149.3L213.6 148.5L213.3 147.5M213.3 142.9L213.3 147.5M226.8 142.7L226.8 147.4"/></g><g class="iso-solid"><path class="iso-fill" d="M215.7 58.7L215.9 58.1L216.4 57.6L217.1 57.1L218.2 56.8L219.3 56.6L220.6 56.6L221.7 56.7L222.8 57L223.6 57.5L224.1 58.1L224.3 58.7L224.3 142.8L224.2 143.4L223.7 143.9L222.9 144.4L221.9 144.7L220.7 144.9L219.5 144.9L218.3 144.8L217.3 144.5L216.4 144L215.9 143.4L215.7 142.8Z"/><path class="iso-shade" data-shade="0" d="M222.9 144.4L221.9 144.7L221.9 60.6L222.9 60.3ZM224.3 142.8L224.2 143.4L224.2 59.3L224.3 58.7ZM224.2 143.4L223.7 143.9L223.7 59.8L224.2 59.3ZM223.7 143.9L222.9 144.4L222.9 60.3L223.7 59.8Z"/><path class="iso-shade" data-shade="1" d="M221.9 144.7L220.7 144.9L220.7 60.8L221.9 60.6ZM220.7 144.9L219.5 144.9L219.5 60.8L220.7 60.8Z"/><path class="iso-shade" data-shade="2" d="M219.5 144.9L218.3 144.8L218.3 60.7L219.5 60.8Z"/><path class="iso-shade" data-shade="3" d="M218.3 144.8L217.3 144.5L217.3 60.4L218.3 60.7ZM217.3 144.5L216.4 144L216.4 59.9L217.3 60.4ZM216.4 144L215.9 143.4L215.9 59.4L216.4 59.9ZM215.9 143.4L215.7 142.8L215.7 58.7L215.9 59.4Z"/><path class="iso-top" d="M222.9 60.3L221.9 60.6L220.7 60.8L219.5 60.8L218.3 60.7L217.3 60.4L216.4 59.9L215.9 59.4L215.7 58.7L215.9 58.1L216.4 57.6L217.1 57.1L218.2 56.8L219.3 56.6L220.6 56.6L221.7 56.7L222.8 57L223.6 57.5L224.1 58.1L224.3 58.7L224.2 59.3L223.7 59.8Z"/><path class="iso-line iso-edge" data-tone="mid" d="M215.7 58.7L215.9 58.1L216.4 57.6L217.1 57.1L218.2 56.8L219.3 56.6L220.6 56.6L221.7 56.7L222.8 57L223.6 57.5L224.1 58.1L224.3 58.7M224.3 142.8L224.2 143.4L223.7 143.9L222.9 144.4L221.9 144.7L220.7 144.9L219.5 144.9L218.3 144.8L217.3 144.5L216.4 144L215.9 143.4L215.7 142.8M215.7 58.7L215.7 142.8M224.3 58.7L224.3 142.8"/></g><path class="iso-line" data-tone="faint" d="M224.3 110.1L224.2 110.6L223.9 111L223.4 111.4L222.7 111.8L221.9 112L221 112.2L220 112.3L219.1 112.2L218.2 112L217.3 111.8L216.7 111.4L216.1 111L215.8 110.6L215.7 110.1M224.3 84.4L224.2 84.9L223.9 85.3L223.4 85.7L222.7 86.1L221.9 86.3L221 86.5L220 86.6L219.1 86.5L218.2 86.3L217.3 86.1L216.7 85.7L216.1 85.3L215.8 84.9L215.7 84.4"/><g class="iso-solid"><path class="iso-fill" d="M208.1 44.4L208.4 43.7L209.2 43.2L218.2 39.1L219.4 38.8L220.7 38.7L221.9 38.9L223 39.3L231.1 43.8L231.8 44.3L232 45L232 59L231.6 59.7L230.9 60.2L221.8 64.2L220.7 64.6L219.4 64.7L218.1 64.5L217.1 64.1L209 59.6L208.3 59L208.1 58.4Z"/><path class="iso-shade" data-shade="0" d="M232 59L231.6 59.7L231.6 45.6L232 45ZM231.6 59.7L230.9 60.2L230.9 46.2L231.6 45.6ZM230.9 60.2L221.8 64.2L221.8 50.2L230.9 46.2ZM221.8 64.2L220.7 64.6L220.7 50.6L221.8 50.2Z"/><path class="iso-shade" data-shade="1" d="M220.7 64.6L219.4 64.7L219.4 50.7L220.7 50.6Z"/><path class="iso-shade" data-shade="2" d="M219.4 64.7L218.1 64.5L218.1 50.5L219.4 50.7Z"/><path class="iso-shade" data-shade="3" d="M218.1 64.5L217.1 64.1L217.1 50.1L218.1 50.5ZM217.1 64.1L209 59.6L209 45.6L217.1 50.1ZM209 59.6L208.3 59L208.3 45L209 45.6ZM208.3 59L208.1 58.4L208.1 44.4L208.3 45Z"/><path class="iso-top" d="M231.1 43.8L231.8 44.3L232 45L231.6 45.6L230.9 46.2L221.8 50.2L220.7 50.6L219.4 50.7L218.1 50.5L217.1 50.1L209 45.6L208.3 45L208.1 44.4L208.4 43.7L209.2 43.2L218.2 39.1L219.4 38.8L220.7 38.7L221.9 38.9L223 39.3Z"/><path class="iso-line iso-crease" data-tone="faint" d="M232 45L231.6 45.6L230.9 46.2L221.8 50.2L220.7 50.6L219.4 50.7L218.1 50.5L217.1 50.1L209 45.6L208.3 45L208.1 44.4"/><path class="iso-line iso-bevel" data-tone="faint" d="M232 45L230.9 45.5L230.3 45.9L221.4 49.9L220.4 50.2L219.4 50.3L218.5 50.1L217.6 49.8L209.6 45.4L209 44.9L208.1 44.4"/><path class="iso-line iso-edge" data-tone="mid" d="M208.1 44.4L208.4 43.7L209.2 43.2L218.2 39.1L219.4 38.8L220.7 38.7L221.9 38.9L223 39.3L231.1 43.8L231.8 44.3L232 45M232 59L231.6 59.7L230.9 60.2L221.8 64.2L220.7 64.6L219.4 64.7L218.1 64.5L217.1 64.1L209 59.6L208.3 59L208.1 58.4M232 45L232 59M208.1 44.4L208.1 58.4"/></g><g class="iso-solid"><path class="iso-fill" d="M215.7 28.4L215.9 27.8L216.4 27.2L217.1 26.7L218.2 26.4L219.3 26.2L220.6 26.2L221.7 26.4L222.8 26.7L223.6 27.1L224.1 27.7L224.3 28.3L224.3 44.6L224.2 45.3L223.7 45.8L222.9 46.3L221.9 46.6L220.7 46.8L219.5 46.8L218.3 46.7L217.3 46.3L216.4 45.9L215.9 45.3L215.7 44.7Z"/><path class="iso-shade" data-shade="0" d="M222.9 46.3L221.9 46.6L221.9 30.3L222.9 29.9ZM224.3 44.6L224.2 45.3L224.2 28.9L224.3 28.3ZM224.2 45.3L223.7 45.8L223.7 29.5L224.2 28.9ZM223.7 45.8L222.9 46.3L222.9 29.9L223.7 29.5Z"/><path class="iso-shade" data-shade="1" d="M221.9 46.6L220.7 46.8L220.7 30.5L221.9 30.3ZM220.7 46.8L219.5 46.8L219.5 30.5L220.7 30.5Z"/><path class="iso-shade" data-shade="2" d="M219.5 46.8L218.3 46.7L218.3 30.3L219.5 30.5Z"/><path class="iso-shade" data-shade="3" d="M218.3 46.7L217.3 46.3L217.3 30L218.3 30.3ZM217.3 46.3L216.4 45.9L216.4 29.5L217.3 30ZM216.4 45.9L215.9 45.3L215.9 29L216.4 29.5ZM215.9 45.3L215.7 44.7L215.7 28.4L215.9 29Z"/><path class="iso-top" d="M222.9 29.9L221.9 30.3L220.7 30.5L219.5 30.5L218.3 30.3L217.3 30L216.4 29.5L215.9 29L215.7 28.4L215.9 27.8L216.4 27.2L217.1 26.7L218.2 26.4L219.3 26.2L220.6 26.2L221.7 26.4L222.8 26.7L223.6 27.1L224.1 27.7L224.3 28.3L224.2 28.9L223.7 29.5Z"/><path class="iso-line iso-edge" data-tone="mid" d="M215.7 28.4L215.9 27.8L216.4 27.2L217.1 26.7L218.2 26.4L219.3 26.2L220.6 26.2L221.7 26.4L222.8 26.7L223.6 27.1L224.1 27.7L224.3 28.3M224.3 44.6L224.2 45.3L223.7 45.8L222.9 46.3L221.9 46.6L220.7 46.8L219.5 46.8L218.3 46.7L217.3 46.3L216.4 45.9L215.9 45.3L215.7 44.7M215.7 28.4L215.7 44.7M224.3 28.3L224.3 44.6"/></g><g class="iso-solid"><path class="iso-fill" d="M214.9 26L215.1 25.3L215.7 24.7L216.6 24.1L217.8 23.7L219.2 23.5L220.7 23.5L222.1 23.6L223.3 24L224.3 24.6L224.9 25.2L225.2 26L225.2 28.3L225 29L224.4 29.7L223.5 30.2L222.2 30.6L220.9 30.9L219.4 30.9L218 30.7L216.7 30.3L215.8 29.8L215.1 29.1L214.9 28.4Z"/><path class="iso-shade" data-shade="0" d="M223.5 30.2L222.2 30.6L222.2 28.3L223.5 27.9ZM225.2 28.3L225 29L225 26.7L225.2 26ZM225 29L224.4 29.7L224.4 27.3L225 26.7ZM224.4 29.7L223.5 30.2L223.5 27.9L224.4 27.3Z"/><path class="iso-shade" data-shade="1" d="M222.2 30.6L220.9 30.9L220.9 28.5L222.2 28.3ZM220.9 30.9L219.4 30.9L219.4 28.5L220.9 28.5Z"/><path class="iso-shade" data-shade="2" d="M219.4 30.9L218 30.7L218 28.4L219.4 28.5Z"/><path class="iso-shade" data-shade="3" d="M218 30.7L216.7 30.3L216.7 28L218 28.4ZM216.7 30.3L215.8 29.8L215.8 27.4L216.7 28ZM215.8 29.8L215.1 29.1L215.1 26.8L215.8 27.4ZM215.1 29.1L214.9 28.4L214.9 26L215.1 26.8Z"/><path class="iso-top" d="M223.5 27.9L222.2 28.3L220.9 28.5L219.4 28.5L218 28.4L216.7 28L215.8 27.4L215.1 26.8L214.9 26L215.1 25.3L215.7 24.7L216.6 24.1L217.8 23.7L219.2 23.5L220.7 23.5L222.1 23.6L223.3 24L224.3 24.6L224.9 25.2L225.2 26L225 26.7L224.4 27.3Z"/><path class="iso-line iso-crease" data-tone="faint" d="M225.2 26L225 26.7L224.4 27.3L223.5 27.9L222.2 28.3L220.9 28.5L219.4 28.5L218 28.4L216.7 28L215.8 27.4L215.1 26.8L214.9 26"/><path class="iso-line iso-edge" data-tone="mid" d="M214.9 26L215.1 25.3L215.7 24.7L216.6 24.1L217.8 23.7L219.2 23.5L220.7 23.5L222.1 23.6L223.3 24L224.3 24.6L224.9 25.2L225.2 26M225.2 28.3L225 29L224.4 29.7L223.5 30.2L222.2 30.6L220.9 30.9L219.4 30.9L218 30.7L216.7 30.3L215.8 29.8L215.1 29.1L214.9 28.4M214.9 26L214.9 28.4M225.2 26L225.2 28.3"/></g><g class="iso-solid"><path class="iso-fill" d="M224.5 54.6L224.6 53.9L225.3 53.3L227.3 52.4L228.6 52.1L230 52.1L231.2 52.5L347.6 117.2L348.2 117.8L348.2 122.5L348.1 123.2L347.4 123.7L345.4 124.6L344.1 125L342.7 124.9L341.6 124.5L225.1 59.9L224.5 59.3Z"/><path class="iso-shade" data-shade="0" d="M348.2 122.5L348.1 123.2L348.1 118.5L348.2 117.8ZM348.1 123.2L347.4 123.7L347.4 119.1L348.1 118.5ZM347.4 123.7L345.4 124.6L345.4 120L347.4 119.1Z"/><path class="iso-shade" data-shade="1" d="M345.4 124.6L344.1 125L344.1 120.3L345.4 120Z"/><path class="iso-shade" data-shade="2" d="M344.1 125L342.7 124.9L342.7 120.2L344.1 120.3Z"/><path class="iso-shade" data-shade="3" d="M342.7 124.9L341.6 124.5L341.6 119.9L342.7 120.2ZM341.6 124.5L225.1 59.9L225.1 55.2L341.6 119.9ZM225.1 59.9L224.5 59.3L224.5 54.6L225.1 55.2Z"/><path class="iso-top" d="M347.6 117.2L348.2 117.8L348.1 118.5L347.4 119.1L345.4 120L344.1 120.3L342.7 120.2L341.6 119.9L225.1 55.2L224.5 54.6L224.6 53.9L225.3 53.3L227.3 52.4L228.6 52.1L230 52.1L231.2 52.5Z"/><path class="iso-line iso-crease" data-tone="faint" d="M348.2 117.8L348.1 118.5L347.4 119.1L345.4 120L344.1 120.3L342.7 120.2L341.6 119.9L225.1 55.2L224.5 54.6"/><path class="iso-line iso-bevel" data-tone="faint" d="M348.2 117.8L347.5 118.4L346.9 118.8L345 119.7L344 120L342.9 119.9L342 119.6L225.7 55L224.5 54.6"/><path class="iso-line iso-edge" data-tone="mid" d="M224.5 54.6L224.6 53.9L225.3 53.3L227.3 52.4L228.6 52.1L230 52.1L231.2 52.5L347.6 117.2L348.2 117.8M348.2 122.5L348.1 123.2L347.4 123.7L345.4 124.6L344.1 125L342.7 124.9L341.6 124.5L225.1 59.9L224.5 59.3M348.2 117.8L348.2 122.5M224.5 54.6L224.5 59.3"/></g><g class="iso-dots" data-tone="mid"><circle cx="230.9" cy="55.4" r="0.45"/><circle cx="286.4" cy="86.2" r="0.45"/><circle cx="341.9" cy="117" r="0.45"/></g><g class="iso-solid"><path class="iso-fill" d="M209.2 52L209.5 51.6L210.9 51L211.7 50.9L212.5 51L213.6 51.7L213.8 52L213.8 56.7L213.5 57.1L212.1 57.7L211.3 57.9L210.5 57.7L209.5 57.1L209.2 56.7Z"/><path class="iso-shade" data-shade="0" d="M213.8 56.7L213.5 57.1L213.5 52.4L213.8 52ZM213.5 57.1L212.1 57.7L212.1 53L213.5 52.4Z"/><path class="iso-shade" data-shade="1" d="M212.1 57.7L211.3 57.9L211.3 53.2L212.1 53Z"/><path class="iso-shade" data-shade="2" d="M211.3 57.9L210.5 57.7L210.5 53L211.3 53.2Z"/><path class="iso-shade" data-shade="3" d="M210.5 57.7L209.5 57.1L209.5 52.4L210.5 53ZM209.5 57.1L209.2 56.7L209.2 52L209.5 52.4Z"/><path class="iso-top" d="M213.6 51.7L213.8 52L213.5 52.4L212.1 53L211.3 53.2L210.5 53L209.5 52.4L209.2 52L209.5 51.6L210.9 51L211.7 50.9L212.5 51Z"/><path class="iso-line iso-edge" data-tone="mid" d="M209.2 52L209.5 51.6L210.9 51L211.7 50.9L212.5 51L213.6 51.7L213.8 52M213.8 56.7L213.5 57.1L212.1 57.7L211.3 57.9L210.5 57.7L209.5 57.1L209.2 56.7M213.8 52L213.8 56.7M209.2 52L209.2 56.7"/></g><g class="iso-solid"><path class="iso-fill" d="M205.1 51.9L205.5 51.3L206.3 50.9L207.3 50.5L208.5 50.4L209.7 50.5L210.8 50.8L211.6 51.2L212 51.8L212.1 52.4L212.1 59.4L211.7 60L210.9 60.5L209.9 60.8L208.7 60.9L207.5 60.8L206.4 60.6L205.6 60.1L205.2 59.5L205.1 58.9Z"/><path class="iso-shade" data-shade="0" d="M210.9 60.5L209.9 60.8L209.9 53.8L210.9 53.5ZM212.1 59.4L211.7 60L211.7 53L212.1 52.4ZM211.7 60L210.9 60.5L210.9 53.5L211.7 53Z"/><path class="iso-shade" data-shade="1" d="M209.9 60.8L208.7 60.9L208.7 53.9L209.9 53.8Z"/><path class="iso-shade" data-shade="2" d="M208.7 60.9L207.5 60.8L207.5 53.8L208.7 53.9ZM207.5 60.8L206.4 60.6L206.4 53.5L207.5 53.8Z"/><path class="iso-shade" data-shade="3" d="M206.4 60.6L205.6 60.1L205.6 53.1L206.4 53.5ZM205.6 60.1L205.2 59.5L205.2 52.5L205.6 53.1ZM205.2 59.5L205.1 58.9L205.1 51.9L205.2 52.5Z"/><path class="iso-top" d="M210.9 53.5L209.9 53.8L208.7 53.9L207.5 53.8L206.4 53.5L205.6 53.1L205.2 52.5L205.1 51.9L205.5 51.3L206.3 50.9L207.3 50.5L208.5 50.4L209.7 50.5L210.8 50.8L211.6 51.2L212 51.8L212.1 52.4L211.7 53Z"/><path class="iso-line iso-crease" data-tone="faint" d="M212.1 52.4L211.7 53L210.9 53.5L209.9 53.8L208.7 53.9L207.5 53.8L206.4 53.5L205.6 53.1L205.2 52.5L205.1 51.9"/><path class="iso-line iso-edge" data-tone="mid" d="M205.1 51.9L205.5 51.3L206.3 50.9L207.3 50.5L208.5 50.4L209.7 50.5L210.8 50.8L211.6 51.2L212 51.8L212.1 52.4M212.1 59.4L211.7 60L210.9 60.5L209.9 60.8L208.7 60.9L207.5 60.8L206.4 60.6L205.6 60.1L205.2 59.5L205.1 58.9M205.1 51.9L205.1 58.9M212.1 52.4L212.1 59.4"/></g><path class="iso-line" data-tone="lo" d="M210.9 60L210.9 53.9M209.8 60.4L209.8 54.3M208.4 60.5L208.4 54.4M207.1 60.3L207.1 54.2M206 59.9L206 53.8M205.3 59.3L205.3 53.2M211.8 59.5L211.8 53.4"/><g data-part="carriage" transform="translate(83.02 46.1)"><path class="iso-halo" d="M249.4 208L293.5 188.2L374.7 233.3L374.7 233.4L330.6 253.3L249.4 208.2Z" style="filter:blur(4px)"/><g class="iso-solid"><path class="iso-fill" d="M245.4 202.2L245.8 201.4L246.7 200.8L290.8 181L292.2 180.6L293.7 180.4L295.3 180.6L296.5 181.1L377.7 226.2L378.6 226.9L378.8 227.7L378.8 233.5L378.4 234.3L377.4 234.9L333.3 254.8L332 255.2L330.4 255.3L328.9 255.1L327.6 254.6L246.4 209.5L245.6 208.8L245.4 208Z"/><path class="iso-shade" data-shade="0" d="M378.8 233.5L378.4 234.3L378.4 228.4L378.8 227.7ZM378.4 234.3L377.4 234.9L377.4 229.1L378.4 228.4ZM377.4 234.9L333.3 254.8L333.3 248.9L377.4 229.1ZM333.3 254.8L332 255.2L332 249.3L333.3 248.9Z"/><path class="iso-shade" data-shade="1" d="M332 255.2L330.4 255.3L330.4 249.4L332 249.3Z"/><path class="iso-shade" data-shade="2" d="M330.4 255.3L328.9 255.1L328.9 249.2L330.4 249.4Z"/><path class="iso-shade" data-shade="3" d="M328.9 255.1L327.6 254.6L327.6 248.8L328.9 249.2ZM327.6 254.6L246.4 209.5L246.4 203.7L327.6 248.8ZM246.4 209.5L245.6 208.8L245.6 203L246.4 203.7ZM245.6 208.8L245.4 208L245.4 202.2L245.6 203Z"/><path class="iso-top" d="M377.7 226.2L378.6 226.9L378.8 227.7L378.4 228.4L377.4 229.1L333.3 248.9L332 249.3L330.4 249.4L328.9 249.2L327.6 248.8L246.4 203.7L245.6 203L245.4 202.2L245.8 201.4L246.7 200.8L290.8 181L292.2 180.6L293.7 180.4L295.3 180.6L296.5 181.1Z"/><path class="iso-line iso-crease" data-tone="faint" d="M378.8 227.7L378.4 228.4L377.4 229.1L333.3 248.9L332 249.3L330.4 249.4L328.9 249.2L327.6 248.8L246.4 203.7L245.6 203L245.4 202.2"/><path class="iso-line iso-bevel" data-tone="faint" d="M378.8 227.7L377.7 228.3L376.8 228.8L332.9 248.6L331.7 248.9L330.5 249L329.2 248.9L328.2 248.5L247.1 203.4L246.4 202.9L245.4 202.2"/><path class="iso-line iso-edge" data-tone="mid" d="M245.4 202.2L245.8 201.4L246.7 200.8L290.8 181L292.2 180.6L293.7 180.4L295.3 180.6L296.5 181.1L377.7 226.2L378.6 226.9L378.8 227.7M378.8 233.5L378.4 234.3L377.4 234.9L333.3 254.8L332 255.2L330.4 255.3L328.9 255.1L327.6 254.6L246.4 209.5L245.6 208.8L245.4 208M378.8 227.7L378.8 233.5M245.4 202.2L245.4 208"/></g><g class="iso-dots" data-tone="lo"><circle cx="255.3" cy="206" r="0.4"/><circle cx="277" cy="218" r="0.4"/><circle cx="302.3" cy="232.1" r="0.4"/><circle cx="323.9" cy="244.1" r="0.4"/></g><path class="iso-line" data-tone="faint" d="M284.3 183.9L370.9 232"/><path class="iso-line" data-tone="faint" d="M253.2 197.9L339.9 246"/><g data-block-index="0"><g class="iso-solid"><path class="iso-fill" d="M263.4 193.9L263.9 193.4L285.9 183.5L286.9 183.3L287.8 183.5L295.4 187.7L295.8 188.2L295.8 194.1L295.3 194.5L273.3 204.5L272.3 204.6L271.4 204.4L263.8 200.2L263.4 199.7Z"/><path class="iso-shade" data-shade="0" d="M295.8 194.1L295.3 194.5L295.3 188.7L295.8 188.2ZM295.3 194.5L273.3 204.5L273.3 198.6L295.3 188.7Z"/><path class="iso-shade" data-shade="1" d="M273.3 204.5L272.3 204.6L272.3 198.8L273.3 198.6Z"/><path class="iso-shade" data-shade="2" d="M272.3 204.6L271.4 204.4L271.4 198.6L272.3 198.8Z"/><path class="iso-shade" data-shade="3" d="M271.4 204.4L263.8 200.2L263.8 194.4L271.4 198.6ZM263.8 200.2L263.4 199.7L263.4 193.9L263.8 194.4Z"/><path class="iso-top" d="M295.4 187.7L295.8 188.2L295.3 188.7L273.3 198.6L272.3 198.8L271.4 198.6L263.8 194.4L263.4 193.9L263.9 193.4L285.9 183.5L286.9 183.3L287.8 183.5Z"/><path class="iso-line iso-crease" data-tone="lo" d="M295.8 188.2L295.3 188.7L273.3 198.6L272.3 198.8L271.4 198.6L263.8 194.4L263.4 193.9"/><path class="iso-line iso-bevel" data-tone="lo" d="M295.8 188.2L294.8 188.5L272.9 198.3L272.3 198.5L271.8 198.3L264.4 194.2L263.4 193.9"/><path class="iso-line" data-tone="faint" d="M293.5 188.2L272.4 197.6L265.7 193.9L286.8 184.5Z"/><path class="iso-line iso-edge" data-tone="lo" d="M263.4 193.9L263.9 193.4L285.9 183.5L286.9 183.3L287.8 183.5L295.4 187.7L295.8 188.2M295.8 194.1L295.3 194.5L273.3 204.5L272.3 204.6L271.4 204.4L263.8 200.2L263.4 199.7M295.8 188.2L295.8 194.1M263.4 193.9L263.4 199.7"/></g><circle class="iso-dot" data-done-dot="0" cx="279.59" cy="191.06" r="0.65" data-tone="hi" style="display:none"/><text class="iso-face-text" data-tone="lo" transform="matrix(0.902 0.501 -1.002 0.451 265.959 202.917)" font-size="2.2" text-anchor="middle">01</text></g><g data-block-index="1"><g class="iso-solid"><path class="iso-fill" d="M274.3 195.2L274.7 194.8L296.8 184.8L297.7 184.7L298.7 184.9L306.2 189.1L306.6 189.6L306.6 200.1L306.1 200.6L284.1 210.5L283.1 210.7L282.2 210.4L274.6 206.2L274.3 205.7Z"/><path class="iso-shade" data-shade="0" d="M306.6 200.1L306.1 200.6L306.1 190L306.6 189.6ZM306.1 200.6L284.1 210.5L284.1 200L306.1 190Z"/><path class="iso-shade" data-shade="1" d="M284.1 210.5L283.1 210.7L283.1 200.1L284.1 200Z"/><path class="iso-shade" data-shade="2" d="M283.1 210.7L282.2 210.4L282.2 199.9L283.1 200.1Z"/><path class="iso-shade" data-shade="3" d="M282.2 210.4L274.6 206.2L274.6 195.7L282.2 199.9ZM274.6 206.2L274.3 205.7L274.3 195.2L274.6 195.7Z"/><path class="iso-top" d="M306.2 189.1L306.6 189.6L306.1 190L284.1 200L283.1 200.1L282.2 199.9L274.6 195.7L274.3 195.2L274.7 194.8L296.8 184.8L297.7 184.7L298.7 184.9Z"/><path class="iso-line iso-crease" data-tone="lo" d="M306.6 189.6L306.1 190L284.1 200L283.1 200.1L282.2 199.9L274.6 195.7L274.3 195.2"/><path class="iso-line iso-bevel" data-tone="lo" d="M306.6 189.6L305.6 189.8L283.7 199.7L283.1 199.8L282.6 199.6L275.2 195.5L274.3 195.2"/><path class="iso-line" data-tone="faint" d="M304.3 189.5L283.2 199L276.6 195.3L297.6 185.8Z"/><path class="iso-line iso-edge" data-tone="lo" d="M274.3 195.2L274.7 194.8L296.8 184.8L297.7 184.7L298.7 184.9L306.2 189.1L306.6 189.6M306.6 200.1L306.1 200.6L284.1 210.5L283.1 210.7L282.2 210.4L274.6 206.2L274.3 205.7M306.6 189.6L306.6 200.1M274.3 195.2L274.3 205.7"/></g><circle class="iso-dot" data-done-dot="1" cx="290.42" cy="192.40" r="0.65" data-tone="hi" style="display:none"/><text class="iso-face-text" data-tone="lo" transform="matrix(0.902 0.501 -1.002 0.451 276.788 208.931)" font-size="2.2" text-anchor="middle">02</text></g><g data-block-index="2"><g class="iso-solid"><path class="iso-fill" d="M285.1 196.6L285.5 196.1L307.6 186.2L308.6 186L309.5 186.2L317.1 190.4L317.4 190.9L317.4 206.1L317 206.6L294.9 216.5L293.9 216.7L293 216.4L285.4 212.2L285.1 211.7Z"/><path class="iso-shade" data-shade="0" d="M317.4 206.1L317 206.6L317 191.4L317.4 190.9ZM317 206.6L294.9 216.5L294.9 201.3L317 191.4Z"/><path class="iso-shade" data-shade="1" d="M294.9 216.5L293.9 216.7L293.9 201.5L294.9 201.3Z"/><path class="iso-shade" data-shade="2" d="M293.9 216.7L293 216.4L293 201.3L293.9 201.5Z"/><path class="iso-shade" data-shade="3" d="M293 216.4L285.4 212.2L285.4 197.1L293 201.3ZM285.4 212.2L285.1 211.7L285.1 196.6L285.4 197.1Z"/><path class="iso-top" d="M317.1 190.4L317.4 190.9L317 191.4L294.9 201.3L293.9 201.5L293 201.3L285.4 197.1L285.1 196.6L285.5 196.1L307.6 186.2L308.6 186L309.5 186.2Z"/><path class="iso-line iso-crease" data-tone="lo" d="M317.4 190.9L317 191.4L294.9 201.3L293.9 201.5L293 201.3L285.4 197.1L285.1 196.6"/><path class="iso-line iso-bevel" data-tone="lo" d="M317.4 190.9L316.4 191.2L294.6 201L294 201.1L293.4 201L286 196.9L285.1 196.6"/><path class="iso-line" data-tone="faint" d="M315.1 190.9L294.1 200.3L287.4 196.6L308.4 187.1Z"/><path class="iso-line iso-edge" data-tone="lo" d="M285.1 196.6L285.5 196.1L307.6 186.2L308.6 186L309.5 186.2L317.1 190.4L317.4 190.9M317.4 206.1L317 206.6L294.9 216.5L293.9 216.7L293 216.4L285.4 212.2L285.1 211.7M317.4 190.9L317.4 206.1M285.1 196.6L285.1 211.7"/></g><circle class="iso-dot" data-done-dot="2" cx="301.25" cy="193.74" r="0.65" data-tone="hi" style="display:none"/><text class="iso-face-text" data-tone="lo" transform="matrix(0.902 0.501 -1.002 0.451 287.618 214.945)" font-size="2.2" text-anchor="middle">03</text></g><g data-block-index="3"><g class="iso-solid"><path class="iso-fill" d="M295.9 197.9L296.4 197.4L318.4 187.5L319.4 187.3L320.3 187.6L327.9 191.8L328.2 192.3L328.2 212.1L327.8 212.6L305.7 222.5L304.8 222.7L303.8 222.5L296.3 218.2L295.9 217.8Z"/><path class="iso-shade" data-shade="0" d="M328.2 212.1L327.8 212.6L327.8 192.7L328.2 192.3ZM327.8 212.6L305.7 222.5L305.7 202.7L327.8 192.7Z"/><path class="iso-shade" data-shade="1" d="M305.7 222.5L304.8 222.7L304.8 202.8L305.7 202.7Z"/><path class="iso-shade" data-shade="2" d="M304.8 222.7L303.8 222.5L303.8 202.6L304.8 202.8Z"/><path class="iso-shade" data-shade="3" d="M303.8 222.5L296.3 218.2L296.3 198.4L303.8 202.6ZM296.3 218.2L295.9 217.8L295.9 197.9L296.3 198.4Z"/><path class="iso-top" d="M327.9 191.8L328.2 192.3L327.8 192.7L305.7 202.7L304.8 202.8L303.8 202.6L296.3 198.4L295.9 197.9L296.4 197.4L318.4 187.5L319.4 187.3L320.3 187.6Z"/><path class="iso-line iso-crease" data-tone="lo" d="M328.2 192.3L327.8 192.7L305.7 202.7L304.8 202.8L303.8 202.6L296.3 198.4L295.9 197.9"/><path class="iso-line iso-bevel" data-tone="lo" d="M328.2 192.3L327.3 192.5L305.4 202.4L304.8 202.5L304.2 202.3L296.8 198.2L295.9 197.9"/><path class="iso-line" data-tone="faint" d="M325.9 192.2L304.9 201.7L298.2 198L319.3 188.5Z"/><path class="iso-line iso-edge" data-tone="lo" d="M295.9 197.9L296.4 197.4L318.4 187.5L319.4 187.3L320.3 187.6L327.9 191.8L328.2 192.3M328.2 212.1L327.8 212.6L305.7 222.5L304.8 222.7L303.8 222.5L296.3 218.2L295.9 217.8M328.2 192.3L328.2 212.1M295.9 197.9L295.9 217.8"/></g><circle class="iso-dot" data-done-dot="3" cx="312.08" cy="195.08" r="0.65" data-tone="hi" style="display:none"/><text class="iso-face-text" data-tone="lo" transform="matrix(0.902 0.501 -1.002 0.451 298.447 220.958)" font-size="2.2" text-anchor="middle">04</text></g><g data-block-index="4"><g class="iso-solid"><path class="iso-fill" d="M306.7 199.2L307.2 198.8L329.2 188.9L330.2 188.7L331.1 188.9L338.7 193.1L339.1 193.6L339.1 218.1L338.6 218.6L316.6 228.5L315.6 228.7L314.7 228.5L307.1 224.3L306.7 223.8Z"/><path class="iso-shade" data-shade="0" d="M339.1 218.1L338.6 218.6L338.6 194.1L339.1 193.6ZM338.6 218.6L316.6 228.5L316.6 204L338.6 194.1Z"/><path class="iso-shade" data-shade="1" d="M316.6 228.5L315.6 228.7L315.6 204.2L316.6 204Z"/><path class="iso-shade" data-shade="2" d="M315.6 228.7L314.7 228.5L314.7 203.9L315.6 204.2Z"/><path class="iso-shade" data-shade="3" d="M314.7 228.5L307.1 224.3L307.1 199.7L314.7 203.9ZM307.1 224.3L306.7 223.8L306.7 199.2L307.1 199.7Z"/><path class="iso-top" d="M338.7 193.1L339.1 193.6L338.6 194.1L316.6 204L315.6 204.2L314.7 203.9L307.1 199.7L306.7 199.2L307.2 198.8L329.2 188.9L330.2 188.7L331.1 188.9Z"/><path class="iso-line iso-crease" data-tone="lo" d="M339.1 193.6L338.6 194.1L316.6 204L315.6 204.2L314.7 203.9L307.1 199.7L306.7 199.2"/><path class="iso-line iso-bevel" data-tone="lo" d="M339.1 193.6L338.1 193.9L316.2 203.7L315.6 203.8L315.1 203.7L307.7 199.6L306.7 199.2"/><path class="iso-line" data-tone="faint" d="M336.8 193.5L315.7 203L309 199.3L330.1 189.8Z"/><path class="iso-line iso-edge" data-tone="lo" d="M306.7 199.2L307.2 198.8L329.2 188.9L330.2 188.7L331.1 188.9L338.7 193.1L339.1 193.6M339.1 218.1L338.6 218.6L316.6 228.5L315.6 228.7L314.7 228.5L307.1 224.3L306.7 223.8M339.1 193.6L339.1 218.1M306.7 199.2L306.7 223.8"/></g><circle class="iso-dot" data-done-dot="4" cx="322.91" cy="196.42" r="0.65" data-tone="hi" style="display:none"/><text class="iso-face-text" data-tone="lo" transform="matrix(0.902 0.501 -1.002 0.451 309.276 226.972)" font-size="2.2" text-anchor="middle">05</text></g><g data-block-index="5"><g class="iso-solid"><path class="iso-fill" d="M317.6 200.6L318 200.1L340.1 190.2L341 190L342 190.2L349.6 194.5L349.9 194.9L349.9 224.1L349.5 224.6L327.4 234.5L326.4 234.7L325.5 234.5L317.9 230.3L317.6 229.8Z"/><path class="iso-shade" data-shade="0" d="M349.9 224.1L349.5 224.6L349.5 195.4L349.9 194.9ZM349.5 224.6L327.4 234.5L327.4 205.3L349.5 195.4Z"/><path class="iso-shade" data-shade="1" d="M327.4 234.5L326.4 234.7L326.4 205.5L327.4 205.3Z"/><path class="iso-shade" data-shade="2" d="M326.4 234.7L325.5 234.5L325.5 205.3L326.4 205.5Z"/><path class="iso-shade" data-shade="3" d="M325.5 234.5L317.9 230.3L317.9 201.1L325.5 205.3ZM317.9 230.3L317.6 229.8L317.6 200.6L317.9 201.1Z"/><path class="iso-top" d="M349.6 194.5L349.9 194.9L349.5 195.4L327.4 205.3L326.4 205.5L325.5 205.3L317.9 201.1L317.6 200.6L318 200.1L340.1 190.2L341 190L342 190.2Z"/><path class="iso-line iso-crease" data-tone="lo" d="M349.9 194.9L349.5 195.4L327.4 205.3L326.4 205.5L325.5 205.3L317.9 201.1L317.6 200.6"/><path class="iso-line iso-bevel" data-tone="lo" d="M349.9 194.9L348.9 195.2L327.1 205L326.5 205.2L325.9 205L318.5 200.9L317.6 200.6"/><path class="iso-line" data-tone="faint" d="M347.6 194.9L326.6 204.4L319.9 200.6L340.9 191.2Z"/><path class="iso-line iso-edge" data-tone="lo" d="M317.6 200.6L318 200.1L340.1 190.2L341 190L342 190.2L349.6 194.5L349.9 194.9M349.9 224.1L349.5 224.6L327.4 234.5L326.4 234.7L325.5 234.5L317.9 230.3L317.6 229.8M349.9 194.9L349.9 224.1M317.6 200.6L317.6 229.8"/></g><circle class="iso-dot" data-done-dot="5" cx="333.74" cy="197.77" r="0.65" data-tone="hi" style="display:none"/><text class="iso-face-text" data-tone="lo" transform="matrix(0.902 0.501 -1.002 0.451 320.105 232.985)" font-size="2.2" text-anchor="middle">06</text></g><g data-block-index="6"><g class="iso-solid"><path class="iso-fill" d="M328.4 201.9L328.8 201.5L350.9 191.5L351.9 191.4L352.8 191.6L360.4 195.8L360.7 196.3L360.7 230.2L360.3 230.6L338.2 240.5L337.3 240.7L336.3 240.5L328.7 236.3L328.4 235.8Z"/><path class="iso-shade" data-shade="0" d="M360.7 230.2L360.3 230.6L360.3 196.7L360.7 196.3ZM360.3 230.6L338.2 240.5L338.2 206.7L360.3 196.7Z"/><path class="iso-shade" data-shade="1" d="M338.2 240.5L337.3 240.7L337.3 206.8L338.2 206.7Z"/><path class="iso-shade" data-shade="2" d="M337.3 240.7L336.3 240.5L336.3 206.6L337.3 206.8Z"/><path class="iso-shade" data-shade="3" d="M336.3 240.5L328.7 236.3L328.7 202.4L336.3 206.6ZM328.7 236.3L328.4 235.8L328.4 201.9L328.7 202.4Z"/><path class="iso-top" d="M360.4 195.8L360.7 196.3L360.3 196.7L338.2 206.7L337.3 206.8L336.3 206.6L328.7 202.4L328.4 201.9L328.8 201.5L350.9 191.5L351.9 191.4L352.8 191.6Z"/><path class="iso-line iso-crease" data-tone="lo" d="M360.7 196.3L360.3 196.7L338.2 206.7L337.3 206.8L336.3 206.6L328.7 202.4L328.4 201.9"/><path class="iso-line iso-bevel" data-tone="lo" d="M360.7 196.3L359.7 196.5L337.9 206.4L337.3 206.5L336.7 206.4L329.3 202.2L328.4 201.9"/><path class="iso-line" data-tone="faint" d="M358.4 196.2L337.4 205.7L330.7 202L351.8 192.5Z"/><path class="iso-line iso-edge" data-tone="lo" d="M328.4 201.9L328.8 201.5L350.9 191.5L351.9 191.4L352.8 191.6L360.4 195.8L360.7 196.3M360.7 230.2L360.3 230.6L338.2 240.5L337.3 240.7L336.3 240.5L328.7 236.3L328.4 235.8M360.7 196.3L360.7 230.2M328.4 201.9L328.4 235.8"/></g><circle class="iso-dot" data-done-dot="6" cx="344.57" cy="199.11" r="0.65" data-tone="hi" style="display:none"/><text class="iso-face-text" data-tone="lo" transform="matrix(0.902 0.501 -1.002 0.451 330.935 238.999)" font-size="2.2" text-anchor="middle">07</text></g><g class="iso-solid"><path class="iso-fill" d="M317.1 246.8L317.5 246.3L319.5 245.4L320.5 245.3L321.4 245.5L323.2 246.5L323.6 247L323.6 250.5L323.1 250.9L321.1 251.8L320.1 252L319.2 251.8L317.4 250.8L317.1 250.3Z"/><path class="iso-shade" data-shade="0" d="M323.6 250.5L323.1 250.9L323.1 247.4L323.6 247ZM323.1 250.9L321.1 251.8L321.1 248.3L323.1 247.4Z"/><path class="iso-shade" data-shade="1" d="M321.1 251.8L320.1 252L320.1 248.5L321.1 248.3Z"/><path class="iso-shade" data-shade="2" d="M320.1 252L319.2 251.8L319.2 248.3L320.1 248.5Z"/><path class="iso-shade" data-shade="3" d="M319.2 251.8L317.4 250.8L317.4 247.3L319.2 248.3ZM317.4 250.8L317.1 250.3L317.1 246.8L317.4 247.3Z"/><path class="iso-top" d="M323.2 246.5L323.6 247L323.1 247.4L321.1 248.3L320.1 248.5L319.2 248.3L317.4 247.3L317.1 246.8L317.5 246.3L319.5 245.4L320.5 245.3L321.4 245.5Z"/><path class="iso-line iso-edge" data-tone="mid" d="M317.1 246.8L317.5 246.3L319.5 245.4L320.5 245.3L321.4 245.5L323.2 246.5L323.6 247M323.6 250.5L323.1 250.9L321.1 251.8L320.1 252L319.2 251.8L317.4 250.8L317.1 250.3M323.6 247L323.6 250.5M317.1 246.8L317.1 250.3"/></g><g class="iso-solid"><path class="iso-fill" d="M313.3 246.8L313.7 246.1L314.6 245.6L315.8 245.2L317.2 245L318.6 245.1L319.8 245.5L320.7 246L321.3 246.6L321.3 247.3L321.3 253.2L320.9 253.9L320 254.4L318.8 254.8L317.4 254.9L316.1 254.8L314.8 254.5L313.9 254L313.3 253.3L313.3 252.6Z"/><path class="iso-shade" data-shade="0" d="M320 254.4L318.8 254.8L318.8 248.9L320 248.6ZM321.3 253.2L320.9 253.9L320.9 248L321.3 247.3ZM320.9 253.9L320 254.4L320 248.6L320.9 248Z"/><path class="iso-shade" data-shade="1" d="M318.8 254.8L317.4 254.9L317.4 249.1L318.8 248.9Z"/><path class="iso-shade" data-shade="2" d="M317.4 254.9L316.1 254.8L316.1 249L317.4 249.1ZM316.1 254.8L314.8 254.5L314.8 248.7L316.1 249Z"/><path class="iso-shade" data-shade="3" d="M314.8 254.5L313.9 254L313.9 248.1L314.8 248.7ZM313.9 254L313.3 253.3L313.3 247.5L313.9 248.1ZM313.3 253.3L313.3 252.6L313.3 246.8L313.3 247.5Z"/><path class="iso-top" d="M320 248.6L318.8 248.9L317.4 249.1L316.1 249L314.8 248.7L313.9 248.1L313.3 247.5L313.3 246.8L313.7 246.1L314.6 245.6L315.8 245.2L317.2 245L318.6 245.1L319.8 245.5L320.7 246L321.3 246.6L321.3 247.3L320.9 248Z"/><path class="iso-line iso-crease" data-tone="faint" d="M321.3 247.3L320.9 248L320 248.6L318.8 248.9L317.4 249.1L316.1 249L314.8 248.7L313.9 248.1L313.3 247.5L313.3 246.8"/><path class="iso-line iso-edge" data-tone="mid" d="M313.3 246.8L313.7 246.1L314.6 245.6L315.8 245.2L317.2 245L318.6 245.1L319.8 245.5L320.7 246L321.3 246.6L321.3 247.3M321.3 253.2L320.9 253.9L320 254.4L318.8 254.8L317.4 254.9L316.1 254.8L314.8 254.5L313.9 254L313.3 253.3L313.3 252.6M313.3 246.8L313.3 252.6M321.3 247.3L321.3 253.2"/></g><path class="iso-line" data-tone="lo" d="M320 253.9L320 249M318.7 254.3L318.7 249.4M317.1 254.5L317.1 249.6M315.6 254.3L315.6 249.4M314.3 253.8L314.3 248.9M313.5 253.1L313.5 248.2M321 253.3L321 248.4"/></g><g data-part="plunger" transform="translate(0 -15.18)"><g class="iso-solid" data-lit=""><path class="iso-fill" d="M359.4 249.3L359.8 248.8L360.4 248.3L361.4 248L362.5 247.9L363.6 248L364.6 248.3L365.4 248.7L365.8 249.2L365.8 249.8L365.8 252.6L365.5 253.1L364.8 253.5L363.8 253.8L362.7 254L361.6 253.9L360.6 253.6L359.9 253.2L359.4 252.7L359.4 252.1Z"/><path class="iso-shade" data-shade="0" d="M364.8 253.5L363.8 253.8L363.8 251L364.8 250.7ZM365.8 252.6L365.5 253.1L365.5 250.3L365.8 249.8ZM365.5 253.1L364.8 253.5L364.8 250.7L365.5 250.3Z"/><path class="iso-shade" data-shade="1" d="M363.8 253.8L362.7 254L362.7 251.2L363.8 251Z"/><path class="iso-shade" data-shade="2" d="M362.7 254L361.6 253.9L361.6 251.1L362.7 251.2ZM361.6 253.9L360.6 253.6L360.6 250.8L361.6 251.1Z"/><path class="iso-shade" data-shade="3" d="M360.6 253.6L359.9 253.2L359.9 250.4L360.6 250.8ZM359.9 253.2L359.4 252.7L359.4 249.9L359.9 250.4ZM359.4 252.7L359.4 252.1L359.4 249.3L359.4 249.9Z"/><path class="iso-top" d="M364.8 250.7L363.8 251L362.7 251.2L361.6 251.1L360.6 250.8L359.9 250.4L359.4 249.9L359.4 249.3L359.8 248.8L360.4 248.3L361.4 248L362.5 247.9L363.6 248L364.6 248.3L365.4 248.7L365.8 249.2L365.8 249.8L365.5 250.3Z"/><path class="iso-line iso-crease" data-tone="faint" d="M365.8 249.8L365.5 250.3L364.8 250.7L363.8 251L362.7 251.2L361.6 251.1L360.6 250.8L359.9 250.4L359.4 249.9L359.4 249.3"/><path class="iso-line iso-edge" data-tone="hi" d="M359.4 249.3L359.8 248.8L360.4 248.3L361.4 248L362.5 247.9L363.6 248L364.6 248.3L365.4 248.7L365.8 249.2L365.8 249.8M365.8 252.6L365.5 253.1L364.8 253.5L363.8 253.8L362.7 254L361.6 253.9L360.6 253.6L359.9 253.2L359.4 252.7L359.4 252.1M359.4 249.3L359.4 252.1M365.8 249.8L365.8 252.6"/></g><g class="iso-solid" data-lit=""><path class="iso-fill" d="M360.7 188.9L360.9 188.4L361.4 188.1L362.1 187.9L362.9 187.9L363.7 188L364.3 188.3L364.5 188.8L364.5 249.5L364.4 249.9L363.9 250.2L363.1 250.4L362.3 250.5L361.5 250.3L361 250L360.7 249.6Z"/><path class="iso-shade" data-shade="0" d="M364.5 249.5L364.4 249.9L364.4 189.2L364.5 188.8ZM364.4 249.9L363.9 250.2L363.9 189.5L364.4 189.2Z"/><path class="iso-shade" data-shade="1" d="M363.9 250.2L363.1 250.4L363.1 189.7L363.9 189.5ZM363.1 250.4L362.3 250.5L362.3 189.7L363.1 189.7Z"/><path class="iso-shade" data-shade="2" d="M362.3 250.5L361.5 250.3L361.5 189.6L362.3 189.7Z"/><path class="iso-shade" data-shade="3" d="M361.5 250.3L361 250L361 189.3L361.5 189.6ZM361 250L360.7 249.6L360.7 188.9L361 189.3Z"/><path class="iso-top" d="M363.9 189.5L363.1 189.7L362.3 189.7L361.5 189.6L361 189.3L360.7 188.9L360.9 188.4L361.4 188.1L362.1 187.9L362.9 187.9L363.7 188L364.3 188.3L364.5 188.8L364.4 189.2Z"/><path class="iso-line iso-edge" data-tone="hi" d="M360.7 188.9L360.9 188.4L361.4 188.1L362.1 187.9L362.9 187.9L363.7 188L364.3 188.3L364.5 188.8M364.5 249.5L364.4 249.9L363.9 250.2L363.1 250.4L362.3 250.5L361.5 250.3L361 250L360.7 249.6M360.7 188.9L360.7 249.6M364.5 188.8L364.5 249.5"/></g></g><g class="iso-solid"><path class="iso-fill" d="M358.7 154L359.2 153.3L360 152.8L361.1 152.4L362.5 152.3L363.8 152.4L365 152.7L365.9 153.2L366.4 153.8L366.5 154.5L366.5 189.5L366.1 190.2L365.2 190.7L364.1 191.1L362.8 191.2L361.4 191.1L360.2 190.8L359.3 190.3L358.8 189.7L358.7 189Z"/><path class="iso-shade" data-shade="0" d="M365.2 190.7L364.1 191.1L364.1 156L365.2 155.7ZM366.5 189.5L366.1 190.2L366.1 155.2L366.5 154.5ZM366.1 190.2L365.2 190.7L365.2 155.7L366.1 155.2Z"/><path class="iso-shade" data-shade="1" d="M364.1 191.1L362.8 191.2L362.8 156.2L364.1 156Z"/><path class="iso-shade" data-shade="2" d="M362.8 191.2L361.4 191.1L361.4 156.1L362.8 156.2ZM361.4 191.1L360.2 190.8L360.2 155.8L361.4 156.1Z"/><path class="iso-shade" data-shade="3" d="M360.2 190.8L359.3 190.3L359.3 155.3L360.2 155.8ZM359.3 190.3L358.8 189.7L358.8 154.6L359.3 155.3ZM358.8 189.7L358.7 189L358.7 154L358.8 154.6Z"/><path class="iso-top" d="M365.2 155.7L364.1 156L362.8 156.2L361.4 156.1L360.2 155.8L359.3 155.3L358.8 154.6L358.7 154L359.2 153.3L360 152.8L361.1 152.4L362.5 152.3L363.8 152.4L365 152.7L365.9 153.2L366.4 153.8L366.5 154.5L366.1 155.2Z"/><path class="iso-line iso-crease" data-tone="faint" d="M366.5 154.5L366.1 155.2L365.2 155.7L364.1 156L362.8 156.2L361.4 156.1L360.2 155.8L359.3 155.3L358.8 154.6L358.7 154"/><path class="iso-line iso-edge" data-tone="mid" d="M358.7 154L359.2 153.3L360 152.8L361.1 152.4L362.5 152.3L363.8 152.4L365 152.7L365.9 153.2L366.4 153.8L366.5 154.5M366.5 189.5L366.1 190.2L365.2 190.7L364.1 191.1L362.8 191.2L361.4 191.1L360.2 190.8L359.3 190.3L358.8 189.7L358.7 189M358.7 154L358.7 189M366.5 154.5L366.5 189.5"/></g><path class="iso-line" data-tone="lo" d="M366.5 179.9L366.4 180.4L366 180.9L365.4 181.3L364.6 181.6L363.6 181.8L362.6 181.9L361.6 181.8L360.7 181.6L359.8 181.3L359.2 180.9L358.8 180.4L358.7 179.9"/><g class="iso-solid"><path class="iso-fill" d="M336 122.3L336.1 121.7L336.6 121.3L341.7 119.1L342.6 118.8L343.6 118.8L344.5 119.1L349 121.6L349.5 122.1L349.5 140.8L349.4 141.3L348.9 141.8L343.9 144L342.9 144.2L341.9 144.2L341 143.9L336.5 141.4L336 141Z"/><path class="iso-shade" data-shade="0" d="M349.5 140.8L349.4 141.3L349.4 122.6L349.5 122.1ZM349.4 141.3L348.9 141.8L348.9 123.1L349.4 122.6ZM348.9 141.8L343.9 144L343.9 125.3L348.9 123.1Z"/><path class="iso-shade" data-shade="1" d="M343.9 144L342.9 144.2L342.9 125.6L343.9 125.3Z"/><path class="iso-shade" data-shade="2" d="M342.9 144.2L341.9 144.2L341.9 125.5L342.9 125.6Z"/><path class="iso-shade" data-shade="3" d="M341.9 144.2L341 143.9L341 125.2L341.9 125.5ZM341 143.9L336.5 141.4L336.5 122.7L341 125.2ZM336.5 141.4L336 141L336 122.3L336.5 122.7Z"/><path class="iso-top" d="M349 121.6L349.5 122.1L349.4 122.6L348.9 123.1L343.9 125.3L342.9 125.6L341.9 125.5L341 125.2L336.5 122.7L336 122.3L336.1 121.7L336.6 121.3L341.7 119.1L342.6 118.8L343.6 118.8L344.5 119.1Z"/><path class="iso-line iso-crease" data-tone="faint" d="M349.5 122.1L349.4 122.6L348.9 123.1L343.9 125.3L342.9 125.6L341.9 125.5L341 125.2L336.5 122.7L336 122.3"/><path class="iso-line iso-bevel" data-tone="faint" d="M349.5 122.1L348.9 122.5L348.5 122.9L343.6 125.1L342.8 125.3L342.1 125.3L341.4 125L336.9 122.6L336 122.3"/><path class="iso-line iso-edge" data-tone="mid" d="M336 122.3L336.1 121.7L336.6 121.3L341.7 119.1L342.6 118.8L343.6 118.8L344.5 119.1L349 121.6L349.5 122.1M349.5 140.8L349.4 141.3L348.9 141.8L343.9 144L342.9 144.2L341.9 144.2L341 143.9L336.5 141.4L336 141M349.5 122.1L349.5 140.8M336 122.3L336 141"/></g><g class="iso-solid"><path class="iso-fill" d="M335.7 141.8L336.1 140.1L337 138.4L338.3 136.7L340 135.2L342.1 133.8L344.6 132.5L347.3 131.4L350.4 130.5L353.6 129.8L357 129.4L360.5 129.1L364 129.1L367.5 129.3L370.9 129.7L374.2 130.4L377.3 131.2L380.1 132.3L382.7 133.5L384.8 134.9L386.6 136.4L388 138.1L389 139.8L389.5 141.5L389.6 143.3L389.6 154.9L389.1 156.7L388.3 158.4L387 160L385.2 161.6L383.1 163L380.7 164.3L377.9 165.3L374.9 166.3L371.6 166.9L368.2 167.4L364.7 167.7L361.2 167.7L357.7 167.5L354.3 167.1L351 166.4L347.9 165.5L345.1 164.5L342.6 163.3L340.4 161.9L338.6 160.4L337.2 158.7L336.2 157L335.7 155.3L335.7 153.5Z"/><path class="iso-shade" data-shade="0" d="M380.7 164.3L377.9 165.3L377.9 153.7L380.7 152.6ZM377.9 165.3L374.9 166.3L374.9 154.6L377.9 153.7ZM389.6 154.9L389.1 156.7L389.1 145L389.6 143.3ZM389.1 156.7L388.3 158.4L388.3 146.7L389.1 145ZM388.3 158.4L387 160L387 148.4L388.3 146.7ZM387 160L385.2 161.6L385.2 149.9L387 148.4ZM385.2 161.6L383.1 163L383.1 151.3L385.2 149.9ZM383.1 163L380.7 164.3L380.7 152.6L383.1 151.3Z"/><path class="iso-shade" data-shade="1" d="M374.9 166.3L371.6 166.9L371.6 155.3L374.9 154.6ZM371.6 166.9L368.2 167.4L368.2 155.7L371.6 155.3ZM368.2 167.4L364.7 167.7L364.7 156L368.2 155.7ZM364.7 167.7L361.2 167.7L361.2 156L364.7 156Z"/><path class="iso-shade" data-shade="2" d="M361.2 167.7L357.7 167.5L357.7 155.8L361.2 156ZM357.7 167.5L354.3 167.1L354.3 155.4L357.7 155.8ZM354.3 167.1L351 166.4L351 154.7L354.3 155.4ZM351 166.4L347.9 165.5L347.9 153.9L351 154.7Z"/><path class="iso-shade" data-shade="3" d="M347.9 165.5L345.1 164.5L345.1 152.8L347.9 153.9ZM345.1 164.5L342.6 163.3L342.6 151.6L345.1 152.8ZM342.6 163.3L340.4 161.9L340.4 150.2L342.6 151.6ZM340.4 161.9L338.6 160.4L338.6 148.7L340.4 150.2ZM338.6 160.4L337.2 158.7L337.2 147.1L338.6 148.7ZM337.2 158.7L336.2 157L336.2 145.4L337.2 147.1ZM336.2 157L335.7 155.3L335.7 143.6L336.2 145.4ZM335.7 155.3L335.7 153.5L335.7 141.8L335.7 143.6Z"/><path class="iso-top" d="M380.7 152.6L377.9 153.7L374.9 154.6L371.6 155.3L368.2 155.7L364.7 156L361.2 156L357.7 155.8L354.3 155.4L351 154.7L347.9 153.9L345.1 152.8L342.6 151.6L340.4 150.2L338.6 148.7L337.2 147.1L336.2 145.4L335.7 143.6L335.7 141.8L336.1 140.1L337 138.4L338.3 136.7L340 135.2L342.1 133.8L344.6 132.5L347.3 131.4L350.4 130.5L353.6 129.8L357 129.4L360.5 129.1L364 129.1L367.5 129.3L370.9 129.7L374.2 130.4L377.3 131.2L380.1 132.3L382.7 133.5L384.8 134.9L386.6 136.4L388 138.1L389 139.8L389.5 141.5L389.6 143.3L389.1 145L388.3 146.7L387 148.4L385.2 149.9L383.1 151.3Z"/><path class="iso-line iso-crease" data-tone="lo" d="M389.6 143.3L389.1 145L388.3 146.7L387 148.4L385.2 149.9L383.1 151.3L380.7 152.6L377.9 153.7L374.9 154.6L371.6 155.3L368.2 155.7L364.7 156L361.2 156L357.7 155.8L354.3 155.4L351 154.7L347.9 153.9L345.1 152.8L342.6 151.6L340.4 150.2L338.6 148.7L337.2 147.1L336.2 145.4L335.7 143.6L335.7 141.8"/><path class="iso-line iso-bevel" data-tone="lo" d="M389.6 143.3L388.1 144.9L387.2 146.6L386 148.1L384.3 149.6L382.3 151L379.9 152.2L377.3 153.2L374.4 154.1L371.3 154.8L368 155.2L364.6 155.5L361.3 155.5L357.9 155.3L354.6 154.9L351.5 154.2L348.5 153.4L345.8 152.4L343.4 151.2L341.3 149.9L339.5 148.4L338.2 146.9L337.3 145.2L336.8 143.6L335.7 141.8"/><path class="iso-line iso-edge" data-tone="hi" d="M335.7 141.8L336.1 140.1L337 138.4L338.3 136.7L340 135.2L342.1 133.8L344.6 132.5L347.3 131.4L350.4 130.5L353.6 129.8L357 129.4L360.5 129.1L364 129.1L367.5 129.3L370.9 129.7L374.2 130.4L377.3 131.2L380.1 132.3L382.7 133.5L384.8 134.9L386.6 136.4L388 138.1L389 139.8L389.5 141.5L389.6 143.3M389.6 154.9L389.1 156.7L388.3 158.4L387 160L385.2 161.6L383.1 163L380.7 164.3L377.9 165.3L374.9 166.3L371.6 166.9L368.2 167.4L364.7 167.7L361.2 167.7L357.7 167.5L354.3 167.1L351 166.4L347.9 165.5L345.1 164.5L342.6 163.3L340.4 161.9L338.6 160.4L337.2 158.7L336.2 157L335.7 155.3L335.7 153.5M335.7 141.8L335.7 153.5M389.6 143.3L389.6 154.9"/></g><path class="iso-line" data-tone="lo" d="M380.7 156.2L380.7 152.9M378.6 157L378.6 153.8M376.4 157.8L376.4 154.5M374.1 158.4L374.1 155.1M371.6 158.9L371.6 155.6M369.1 159.3L369.1 156M366.5 159.5L366.5 156.3M363.8 159.6L363.8 156.4M361.2 159.6L361.2 156.4M358.6 159.5L358.6 156.2M356 159.2L356 156M353.4 158.9L353.4 155.6M351 158.3L351 155.1M348.7 157.7L348.7 154.5M346.5 157L346.5 153.7M344.4 156.1L344.4 152.9M342.6 155.2L342.6 151.9M340.9 154.2L340.9 150.9M339.4 153.1L339.4 149.8M338.2 151.9L338.2 148.6M337.2 150.7L337.2 147.4M336.4 149.4L336.4 146.1M388.8 149.5L388.8 146.2M388 150.8L388 147.5M387 152L387 148.7M385.7 153.1L385.7 149.9M384.2 154.2L384.2 151M382.5 155.3L382.5 152"/><path class="iso-line" data-tone="faint" d="M389.6 146.5L389.5 147.8L389.1 149.2L388.4 150.4L387.5 151.7L386.4 152.9L385 154L383.5 155.1L381.7 156.1L379.7 157L377.6 157.7L375.3 158.4L372.9 159L370.4 159.4L367.9 159.8L365.3 159.9L362.6 160L360 159.9L357.4 159.8L354.8 159.4L352.3 159L349.9 158.4L347.6 157.7L345.5 157L343.5 156.1L341.8 155.1L340.2 154L338.8 152.9L337.7 151.7L336.8 150.4L336.2 149.2L335.8 147.8L335.6 146.5"/><path class="iso-line" data-tone="lo" d="M378.7 151.5L376.2 152.4L373.5 153.2L370.6 153.9L367.6 154.3L364.5 154.5L361.4 154.5L358.2 154.4L355.2 154L352.3 153.4L349.5 152.6L347 151.7L344.8 150.6L342.8 149.4L341.2 148L340 146.6L339.1 145.1L338.7 143.5L338.6 141.9L339 140.4L339.8 138.8L340.9 137.4L342.5 136L344.4 134.8L346.6 133.6L349 132.7L351.7 131.9L354.6 131.2L357.6 130.8L360.7 130.6L363.9 130.6L367 130.8L370 131.1L372.9 131.7L375.7 132.5L378.2 133.4L380.5 134.5L382.4 135.8L384 137.1L385.2 138.5L386.1 140.1L386.5 141.6L386.6 143.2L386.2 144.7L385.4 146.3L384.3 147.7L382.7 149.1L380.9 150.4Z"/><path class="iso-line" data-tone="lo" d="M380 136.5L381.4 136M381.4 137.6L382.9 137.2M382.5 138.9L384.1 138.6M383.2 140.1L384.9 139.9M383.8 142.8L385.5 142.8M383.6 144.1L385.3 144.2M383 145.4L384.7 145.6M382.1 146.7L383.8 147M379.5 149L380.9 149.5M377.7 150L379 150.6M375.8 150.9L376.9 151.5M373.6 151.6L374.5 152.4M368.7 152.7L369.2 153.5M366.1 153L366.4 153.9M363.5 153.1L363.6 154M360.8 153.1L360.7 154M355.7 152.6L355.1 153.4M353.2 152L352.4 152.8M350.9 151.4L349.9 152.1M348.8 150.6L347.6 151.2M345.2 148.6L343.8 149.1M343.8 147.5L342.3 147.9M342.8 146.2L341.1 146.6M342 145L340.3 145.2M341.4 142.3L339.7 142.3M341.7 141L339.9 140.9M342.2 139.7L340.5 139.5M343.1 138.5L341.5 138.1M345.7 136.2L344.4 135.6M347.5 135.1L346.2 134.5M349.5 134.3L348.4 133.6M351.6 133.5L350.7 132.7M356.5 132.4L356 131.6M359.1 132.1L358.8 131.3M361.7 132L361.7 131.1M364.4 132L364.5 131.1M369.6 132.6L370.2 131.7M372 133.1L372.8 132.3M374.3 133.7L375.3 133M376.5 134.5L377.6 133.9"/><path class="iso-line" data-tone="mid" d="M376.8 136.1L379.7 134.9M381.7 141.6L385.4 141.4M379.2 147.3L382.5 148.3M370.4 151.3L371.9 153M358.6 151.9L357.8 153.8M348.4 149L345.6 150.2M343.6 143.6L339.8 143.8M346 137.8L342.8 136.8M354.8 133.8L353.3 132.1M366.6 133.2L367.4 131.3"/><g class="iso-solid"><path class="iso-fill" d="M378 156.7L378.6 156.1L381 155L382.1 154.8L383.2 155.1L385.6 156.4L386 157L386 162.8L385.5 163.4L383.1 164.5L381.9 164.7L380.8 164.4L378.4 163.1L378 162.5Z"/><path class="iso-shade" data-shade="0" d="M386 162.8L385.5 163.4L385.5 157.5L386 157ZM385.5 163.4L383.1 164.5L383.1 158.6L385.5 157.5Z"/><path class="iso-shade" data-shade="1" d="M383.1 164.5L381.9 164.7L381.9 158.8L383.1 158.6Z"/><path class="iso-shade" data-shade="2" d="M381.9 164.7L380.8 164.4L380.8 158.6L381.9 158.8Z"/><path class="iso-shade" data-shade="3" d="M380.8 164.4L378.4 163.1L378.4 157.3L380.8 158.6ZM378.4 163.1L378 162.5L378 156.7L378.4 157.3Z"/><path class="iso-top" d="M385.6 156.4L386 157L385.5 157.5L383.1 158.6L381.9 158.8L380.8 158.6L378.4 157.3L378 156.7L378.6 156.1L381 155L382.1 154.8L383.2 155.1Z"/><path class="iso-line iso-crease" data-tone="faint" d="M386 157L385.5 157.5L383.1 158.6L381.9 158.8L380.8 158.6L378.4 157.3L378 156.7"/><path class="iso-line iso-edge" data-tone="mid" d="M378 156.7L378.6 156.1L381 155L382.1 154.8L383.2 155.1L385.6 156.4L386 157M386 162.8L385.5 163.4L383.1 164.5L381.9 164.7L380.8 164.4L378.4 163.1L378 162.5M386 157L386 162.8M378 156.7L378 162.5"/></g><g class="iso-solid"><path class="iso-fill" d="M381.4 158.4L381.9 157.9L385.9 156L387.1 155.8L388.2 156.1L388.4 156.2L388.8 156.8L388.8 164.5L388.3 165.1L384.3 166.9L383.1 167.1L382 166.8L381.8 166.7L381.4 166.1Z"/><path class="iso-shade" data-shade="0" d="M388.8 164.5L388.3 165.1L388.3 157.4L388.8 156.8ZM388.3 165.1L384.3 166.9L384.3 159.2L388.3 157.4Z"/><path class="iso-shade" data-shade="1" d="M384.3 166.9L383.1 167.1L383.1 159.4L384.3 159.2Z"/><path class="iso-shade" data-shade="2" d="M383.1 167.1L382 166.8L382 159.1L383.1 159.4Z"/><path class="iso-shade" data-shade="3" d="M382 166.8L381.8 166.7L381.8 159L382 159.1ZM381.8 166.7L381.4 166.1L381.4 158.4L381.8 159Z"/><path class="iso-top" d="M388.4 156.2L388.8 156.8L388.3 157.4L384.3 159.2L383.1 159.4L382 159.1L381.8 159L381.4 158.4L381.9 157.9L385.9 156L387.1 155.8L388.2 156.1Z"/><path class="iso-line iso-crease" data-tone="faint" d="M388.8 156.8L388.3 157.4L384.3 159.2L383.1 159.4L382 159.1L381.8 159L381.4 158.4"/><path class="iso-line iso-edge" data-tone="mid" d="M381.4 158.4L381.9 157.9L385.9 156L387.1 155.8L388.2 156.1L388.4 156.2L388.8 156.8M388.8 164.5L388.3 165.1L384.3 166.9L383.1 167.1L382 166.8L381.8 166.7L381.4 166.1M388.8 156.8L388.8 164.5M381.4 158.4L381.4 166.1"/></g><path class="iso-line" data-tone="mid" d="M364.1 143.4L363.2 143.6L362.3 143.6L361.4 143.4L360.7 143.1L360.5 142.6L360.6 142.1L361.2 141.8L362 141.5L363 141.5L363.9 141.7L364.5 142L364.8 142.5L364.6 143Z"/><text class="iso-face-text" data-tone="lo" transform="matrix(0.902 0.501 -1.002 0.451 353.594 146.616)" font-size="2.1" text-anchor="middle">% PROGRES</text><path data-part="needle" class="iso-line" data-tone="lit" data-free="start" d="M358.1 141.8L383.7 144.6" style="stroke-width:1.25"/></svg>
                </div>
            </div>
            <figcaption class="iso-legend">
                <div class="iso-keys">
                    <span class="iso-key">
                        <svg class="iso-swatch" data-mark="lit" viewBox="0 0 16 10" aria-hidden="true"><path d="M1 5L15 5" /></svg>
                        <span>Jarum &amp; plunger: membaca posisi blok tahap</span>
                    </span>
                    <span class="iso-key">
                        <svg class="iso-swatch" data-mark="raised" viewBox="0 0 16 10" aria-hidden="true"><path d="M2 7L8 3L14 7" /></svg>
                        <span>7 blok tahap skripsi (01 Judul s.d. 07 Lulus) &mdash; klik untuk menyaring log aktivitas</span>
                    </span>
                </div>
            </figcaption>
        </figure>
    </div>

    <div
        id="anatomy-stage-dock"
        class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2"
        role="tablist"
        aria-label="Pilih tahap skripsi"
    >
        @foreach($stages as $idx => $st)
            @php
                $isActiveIdx = $idx === (int) $activeStageIndex;
                $dotClass = match($st['state'] ?? 'pending') {
                    'done' => 'bg-emerald-500',
                    'active' => 'bg-orange-500 ring-4 ring-orange-500/20',
                    default => 'bg-slate-300 dark:bg-slate-600',
                };
            @endphp
            <button
                type="button"
                data-dock-index="{{ $idx }}"
                data-stage-id="{{ $st['id'] }}"
                class="anatomy-dock-btn text-left px-3 py-2.5 rounded-xl border transition-all cursor-pointer {{ $isActiveIdx ? 'bg-orange-50 border-orange-300 text-orange-950 dark:bg-orange-950/40 dark:border-orange-700/80 dark:text-orange-100 ring-1 ring-orange-500/30' : 'bg-slate-50/70 hover:bg-slate-100/80 border-slate-200 text-slate-700 dark:bg-slate-800/50 dark:hover:bg-slate-800 dark:border-slate-700/80 dark:text-slate-200' }}"
            >
                <div class="flex items-center justify-between gap-1.5">
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold font-mono">
                        <span class="w-2 h-2 rounded-full {{ $dotClass }}"></span>
                        {{ $st['code'] }}
                    </span>
                    <span class="text-[11px] font-bold tabular-nums opacity-75">{{ $st['pct'] }}%</span>
                </div>
                <p class="text-xs font-semibold truncate mt-1">{{ $st['label'] }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">
                    {{ ($st['logCount'] ?? 0) > 0 ? $st['logCount'] . ' aktivitas' : ucfirst($st['state'] ?? 'pending') }}
                </p>
            </button>
        @endforeach
    </div>
</section>

@push('scripts')
<script>
(() => {
    const root = document.getElementById('anatomy-bench-root');
    if (!root) return;

    const STAGES = @js($stages);
    const INITIAL_INDEX = @js((int) $activeStageIndex);
    if (!Array.isArray(STAGES) || STAGES.length === 0) return;

    const P = {"origin":[312.0776600048516,224.28226127227168],"scale":1.0662245387251315,"azimuth":42,"elevation":30};
    const DIAL = [56,0];
    const DIAL_R = 20;
    const DIAL_TOP = 94;
    const PER_TURN = 100;
    const STEP = 12;
    const BLOCK_W = 10.4;
    const FIRST_X = -41.2;
    const TIP_R = 2.4;
    const BASE = 8;
    const REACH = [16,96];
    const STOPS = [92,80,68,56,44,32,20];
    const BLOCKS = [5,9,13,17,21,25,29];

    const AZIMUTH = 45, ELEVATION = 30, RADIANS = Math.PI / 180, UNIT = Math.sqrt(1.6);
    const cameraOf = ({ scale, azimuth = AZIMUTH, elevation = ELEVATION }) => {
        const a = azimuth * RADIANS, e = elevation * RADIANS;
        return { sinA: Math.sin(a), cosA: Math.cos(a), sinE: Math.sin(e), cosE: Math.cos(e), k: scale * UNIT };
    };
    const iso = ([px, py, pz], projection) => {
        const { origin } = projection;
        const { sinA, cosA, sinE, cosE, k } = cameraOf(projection);
        return [origin[0] + (px * sinA - py * cosA) * k, origin[1] + ((px * cosA + py * sinA) * sinE - pz * cosE) * k];
    };
    const tenth = (v) => {
        const t = (Math.round(v * 10) / 10).toFixed(1).replace(/\.0$/, '');
        return t === '-0' ? '0' : t;
    };
    const pathOf = (points, closed = false) =>
        points.length ? points.map(([px, py], i) => (i ? 'L' : 'M') + tenth(px) + ' ' + tenth(py)).join('') + (closed ? 'Z' : '') : '';
    const lineOnTop = (from, to, z, projection) => pathOf([from, to].map(([px, py]) => iso([px, py, z], projection)), false);
    const fine = (v) => Math.round(v * 100) / 100;
    const translateAlong = (projection, by) => {
        const o = iso([0, 0, 0], projection), m = iso(by, projection);
        return 'translate(' + fine(m[0] - o[0]) + ' ' + fine(m[1] - o[1]) + ')';
    };

    const isoRoot = root.querySelector('.iso');
    const stageEl = document.getElementById('anatomy-iso-stage');
    const svg = stageEl.querySelector('svg');
    const carriageEl = svg.querySelector('[data-part="carriage"]');
    const plungerEl = svg.querySelector('[data-part="plunger"]');
    const needleEl = svg.querySelector('[data-part="needle"]');
    const readoutEl = root.querySelector('[data-readout]');
    const headingEl = document.getElementById('anatomy-stage-heading');
    const detailEl = document.getElementById('anatomy-stage-detail');
    const pctPillEl = document.getElementById('anatomy-pct-pill');
    const tourBtn = document.getElementById('anatomy-tour-btn');
    const tourLabelEl = document.getElementById('anatomy-tour-label');
    const dockBtns = Array.from(root.querySelectorAll('.anatomy-dock-btn'));
    const blockGroups = Array.from(svg.querySelectorAll('[data-block-index]'));
    const still = window.matchMedia('(prefers-reduced-motion: reduce)');
    const clamp = (v, lo, hi) => Math.min(hi, Math.max(lo, v));

    const needleAt = (turn) => {
        const angle = turn * Math.PI * 2;
        const [dx, dy] = DIAL;
        return lineOnTop(
            [dx - Math.sin(angle) * 3.4, dy + Math.cos(angle) * 3.4],
            [dx + Math.sin(angle) * (DIAL_R - 4), dy - Math.cos(angle) * (DIAL_R - 4)],
            DIAL_TOP + 0.2,
            P
        );
    };

    const heightUnder = (cx) => {
        let top = BASE;
        BLOCKS.forEach((h, i) => {
            const from = cx + FIRST_X + STEP * i;
            const to = from + BLOCK_W;
            if (to > DIAL[0] - TIP_R && from < DIAL[0] + TIP_R) top = Math.max(top, BASE + h);
        });
        return top;
    };

    const blockUnder = (cx) => STAGES.findIndex((_, i) => {
        const from = cx + FIRST_X + STEP * i;
        return DIAL[0] >= from && DIAL[0] <= from + BLOCK_W;
    });

    const pctFromTipHeight = (h) => {
        const rel = clamp((h - 5) / 24, 0, 1);
        return Math.round(15 + rel * 85);
    };

    let currentIdx = clamp(INITIAL_INDEX, 0, STAGES.length - 1);
    let filteredStageId = null;
    let x = STOPS[currentIdx];
    let target = x;
    let tip = { at: BASE + BLOCKS[currentIdx], rate: 0 };
    let frame = 0, last = 0, clock = 0, touring = false, visible = true, draggingRail = false, dragMoved = false;

    function syncTheme() {
        const isDark = document.documentElement.classList.contains('dark');
        if (isDark) {
            isoRoot.removeAttribute('data-theme');
        } else {
            isoRoot.setAttribute('data-theme', 'light');
        }
    }
    syncTheme();
    new MutationObserver(syncTheme).observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['class'],
    });

    function paintBlocks(focusedIdx) {
        blockGroups.forEach((g) => {
            const idx = Number(g.getAttribute('data-block-index'));
            const st = STAGES[idx];
            if (!st) return;

            const isFocused = idx === focusedIdx;
            const solid = g.querySelector('.iso-solid');
            const edge = solid?.querySelector('.iso-edge');
            const crease = solid?.querySelector('.iso-crease');
            const inner = solid?.querySelector('.iso-line:not(.iso-edge):not(.iso-crease):not(.iso-bevel)');
            const codeText = g.querySelector('.iso-face-text');
            const doneDot = g.querySelector('[data-done-dot]');

            if (solid) {
                if (isFocused) solid.setAttribute('data-lit', '');
                else solid.removeAttribute('data-lit');
            }
            if (edge) {
                edge.setAttribute('data-tone', isFocused ? 'lit' : (st.state === 'pending' ? 'lo' : 'hi'));
            }
            if (crease) {
                crease.setAttribute('data-tone', isFocused ? 'lit' : 'lo');
            }
            if (inner) {
                inner.setAttribute('data-tone', isFocused ? 'lit' : 'faint');
            }
            if (codeText) {
                codeText.setAttribute('data-tone', isFocused ? 'hi' : 'lo');
            }
            if (doneDot) {
                doneDot.style.display = st.state === 'done' ? 'block' : 'none';
            }
        });
    }

    function updateDockAndHeader(focusedIdx) {
        const st = STAGES[focusedIdx] ?? STAGES[INITIAL_INDEX];
        if (headingEl) headingEl.textContent = st.code + ' · ' + st.label;
        if (detailEl) detailEl.textContent = st.detail || '';
        if (pctPillEl) pctPillEl.textContent = st.pct + '%';

        dockBtns.forEach((btn) => {
            const idx = Number(btn.getAttribute('data-dock-index'));
            const stageId = btn.getAttribute('data-stage-id');
            const isSelectedFilter = filteredStageId !== null && filteredStageId === stageId;
            const isUnderGauge = idx === focusedIdx;

            btn.classList.remove(
                'bg-orange-600', 'text-white', 'border-orange-600',
                'bg-orange-50', 'border-orange-300', 'text-orange-950', 'dark:bg-orange-950/40', 'dark:border-orange-700/80', 'dark:text-orange-100', 'ring-1', 'ring-orange-500/30',
                'bg-slate-50/70', 'hover:bg-slate-100/80', 'border-slate-200', 'text-slate-700', 'dark:bg-slate-800/50', 'dark:hover:bg-slate-800', 'dark:border-slate-700/80', 'dark:text-slate-200'
            );

            if (isSelectedFilter) {
                btn.classList.add('bg-orange-50', 'border-orange-400', 'text-orange-950', 'dark:bg-orange-950/50', 'dark:border-orange-500', 'dark:text-orange-100', 'ring-1', 'ring-orange-500/40');
            } else if (isUnderGauge) {
                btn.classList.add('bg-orange-50', 'border-orange-300', 'text-orange-950', 'dark:bg-orange-950/40', 'dark:border-orange-700/80', 'dark:text-orange-100', 'ring-1', 'ring-orange-500/30');
            } else {
                btn.classList.add('bg-slate-50/70', 'hover:bg-slate-100/80', 'border-slate-200', 'text-slate-700', 'dark:bg-slate-800/50', 'dark:hover:bg-slate-800', 'dark:border-slate-700/80', 'dark:text-slate-200');
            }
        });
    }

    function draw() {
        carriageEl.setAttribute('transform', translateAlong(P, [x, 0, 0]));
        plungerEl.setAttribute('transform', translateAlong(P, [0, 0, tip.at]));
        const idx = blockUnder(x);
        const currentPct = idx >= 0 ? STAGES[idx].pct : pctFromTipHeight(tip.at - BASE);
        needleEl.setAttribute('d', needleAt(currentPct / PER_TURN));

        const text = idx >= 0
            ? STAGES[idx].code + ' · ' + STAGES[idx].label.toLowerCase() + ' · ' + STAGES[idx].pct + '%'
            : 'transisi · ' + currentPct + '%';
        if (readoutEl && readoutEl.textContent !== text) readoutEl.textContent = text;
        stageEl.setAttribute('aria-valuenow', String(currentPct));
        stageEl.setAttribute('aria-valuetext', text);

        if (idx >= 0 && idx !== currentIdx) {
            currentIdx = idx;
            paintBlocks(idx);
            updateDockAndHeader(idx);
        }
    }

    function tick(now) {
        const dt = last ? Math.min((now - last) / 1000, 1 / 30) : 1 / 60;
        last = now;
        const calm = still.matches && !touring;
        if (touring) {
            clock += dt;
            const tourIdx = Math.floor(clock / 1.8) % STAGES.length;
            target = STOPS[tourIdx];
        }
        x = calm ? target : x + (target - x) * (1 - Math.exp(-dt / 0.24));
        if (Math.abs(target - x) < 0.01) x = target;

        const want = heightUnder(x);
        const stiff = 420;
        const drag = calm ? 2 * Math.sqrt(420) : 24;
        for (let i = 0; i < 4; i++) {
            tip.rate += ((want - tip.at) * stiff - tip.rate * drag) * dt / 4;
            tip.at += tip.rate * dt / 4;
        }
        if (Math.abs(want - tip.at) < 0.005 && Math.abs(tip.rate) < 0.005) {
            tip.at = want;
            tip.rate = 0;
        }
        draw();
        const settled = !touring && x === target && tip.rate === 0 && tip.at === want;
        frame = visible && !settled ? requestAnimationFrame(tick) : 0;
    }

    function run() {
        if (!frame && visible) {
            last = 0;
            frame = requestAnimationFrame(tick);
        }
    }

    function updateTourBtn() {
        if (tourLabelEl) tourLabelEl.textContent = touring ? 'Hentikan Tur' : 'Putar Tur';
    }

    function steer(next) {
        touring = false;
        updateTourBtn();
        target = clamp(next, REACH[0], REACH[1]);
        run();
    }

    function selectStage(idx, shouldDispatch = true) {
        const safeIdx = clamp(idx, 0, STAGES.length - 1);
        touring = false;
        updateTourBtn();
        currentIdx = safeIdx;
        target = STOPS[safeIdx];

        const st = STAGES[safeIdx];
        if (shouldDispatch) {
            filteredStageId = filteredStageId === st.id ? null : st.id;
            window.dispatchEvent(new CustomEvent('anatomy-stage-select', {
                detail: {
                    index: safeIdx,
                    stageId: filteredStageId,
                    label: st.label,
                },
            }));
        }

        paintBlocks(safeIdx);
        updateDockAndHeader(safeIdx);
        run();
    }

    new IntersectionObserver((entries) => {
        visible = entries[entries.length - 1].isIntersecting;
        if (visible) run();
    }, { rootMargin: '120px 0px' }).observe(stageEl);

    stageEl.addEventListener('pointerdown', (e) => {
        draggingRail = true;
        dragMoved = false;
        stageEl.setPointerCapture(e.pointerId);
    });

    stageEl.addEventListener('pointermove', (e) => {
        if (!draggingRail || e.buttons !== 1) return;
        dragMoved = true;
        const box = svg.getBoundingClientRect();
        const share = clamp(((e.clientX - box.left) / box.width - 0.18) / 0.64, 0, 1);
        steer(REACH[0] + share * (REACH[1] - REACH[0]));
    });

    stageEl.addEventListener('pointerup', () => {
        draggingRail = false;
    });

    stageEl.addEventListener('keydown', (e) => {
        const here = STOPS.reduce((best, s, i) => (Math.abs(s - target) < Math.abs(STOPS[best] - target) ? i : best), 0);
        let to = null;
        if (e.key === 'ArrowRight' || e.key === 'ArrowUp') to = Math.min(STOPS.length - 1, here + 1);
        if (e.key === 'ArrowLeft' || e.key === 'ArrowDown') to = Math.max(0, here - 1);
        if (e.key === 'Home') to = 0;
        if (e.key === 'End') to = STOPS.length - 1;
        if (to === null) return;
        e.preventDefault();
        selectStage(to, true);
    });

    blockGroups.forEach((el) => {
        el.style.cursor = 'pointer';
        el.addEventListener('click', (e) => {
            if (dragMoved) return;
            e.stopPropagation();
            selectStage(Number(el.getAttribute('data-block-index')), true);
        });
    });

    dockBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            selectStage(Number(btn.getAttribute('data-dock-index')), true);
        });
    });

    if (tourBtn) {
        tourBtn.addEventListener('click', () => {
            touring = !touring;
            if (touring) {
                clock = 0;
                run();
            }
            updateTourBtn();
        });
    }

    window.addEventListener('anatomy-feed-sync', (e) => {
        const stageId = e.detail?.stageId ?? null;
        filteredStageId = stageId;
        if (stageId) {
            const idx = STAGES.findIndex((s) => s.id === stageId);
            if (idx >= 0) {
                touring = false;
                updateTourBtn();
                currentIdx = idx;
                target = STOPS[idx];
                paintBlocks(idx);
                updateDockAndHeader(idx);
                run();
                return;
            }
        }
        touring = false;
        updateTourBtn();
        currentIdx = INITIAL_INDEX;
        target = STOPS[INITIAL_INDEX];
        paintBlocks(INITIAL_INDEX);
        updateDockAndHeader(INITIAL_INDEX);
        run();
    });

    paintBlocks(currentIdx);
    updateDockAndHeader(currentIdx);
    draw();
})();
</script>
@endpush
