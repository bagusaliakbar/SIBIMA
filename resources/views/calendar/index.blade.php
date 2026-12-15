<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 w-full">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Kalender Akademik', 'route' => null]
                ]" />
                <h2 class="font-black text-xl sm:text-2xl text-slate-800 dark:text-slate-100 leading-tight tracking-tight flex items-center">
                    Kalender Akademik Terpadu
                </h2>
            </div>
            
            <div class="flex flex-col sm:flex-row sm:items-center gap-3 w-full md:w-auto">
                <div class="flex flex-wrap items-center gap-1.5" id="calendar-module-filters">
                    <button type="button" data-module="all" class="cal-filter-btn h-8 px-3 rounded-xl text-[11px] font-bold border transition-colors cursor-pointer bg-orange-600 text-white border-orange-600">Semua</button>
                    <button type="button" data-module="perwalian" class="cal-filter-btn h-8 px-3 rounded-xl text-[11px] font-bold border transition-colors cursor-pointer bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-50">Perwalian</button>
                    <button type="button" data-module="mbkm" class="cal-filter-btn h-8 px-3 rounded-xl text-[11px] font-bold border transition-colors cursor-pointer bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-50">MBKM</button>
                    <button type="button" data-module="skripsi" class="cal-filter-btn h-8 px-3 rounded-xl text-[11px] font-bold border transition-colors cursor-pointer bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-50">Tugas Akhir</button>
                </div>

                <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 sm:gap-3 px-3 sm:px-4 py-2 bg-white dark:bg-slate-800 rounded-2xl shadow-xs border border-slate-100 dark:border-slate-700 text-[11px] font-bold w-full md:w-auto">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-sky-500 shrink-0"></span>
                        <span class="text-slate-600 dark:text-slate-300">Perwalian</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-teal-500 shrink-0"></span>
                        <span class="text-slate-600 dark:text-slate-300">Bimbingan MBKM</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500 shrink-0"></span>
                        <span class="text-slate-600 dark:text-slate-300">Seminar MBKM</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-400 shrink-0"></span>
                        <span class="text-slate-600 dark:text-slate-300">Gelombang</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-violet-500 shrink-0"></span>
                        <span class="text-slate-600 dark:text-slate-300">Bimbingan TA</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
                        <span class="text-slate-600 dark:text-slate-300">Seminar UP</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-blue-500 shrink-0"></span>
                        <span class="text-slate-600 dark:text-slate-300">Sidang</span>
                    </div>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="bg-white dark:bg-slate-800/50 dark:backdrop-blur-xl rounded-3xl shadow-xl shadow-slate-200/50 dark:shadow-none border border-slate-100 dark:border-slate-700/50 p-2.5 sm:p-6 lg:p-8">
        <div id="calendar-container" class="min-h-[500px] sm:min-h-[700px]">
            <div id="calendar"></div>
        </div>
    </div>

    @push('styles')
    <style>
        :root {
            --fc-border-color: #f1f5f9;
            --fc-daygrid-event-dot-width: 8px;
        }
        .dark {
            --fc-border-color: #334155;
            --fc-page-bg-color: transparent;
            --fc-neutral-bg-color: #1e293b;
            --fc-list-event-hover-bg-color: #334155;
        }
        .fc {
            font-family: 'Inter', sans-serif;
        }
        .fc .fc-toolbar-title {
            font-size: 1.25rem !important;
            font-weight: 800 !important;
            text-transform: uppercase;
            letter-spacing: -0.025em;
            color: #1e293b;
        }
        .dark .fc .fc-toolbar-title {
            color: #f1f5f9;
        }
        .fc .fc-button {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            color: #64748b;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            padding: 0.5rem 1rem;
            border-radius: 0.75rem;
            transition: all 0.2s;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        }
        .dark .fc .fc-button {
            background-color: #1e293b;
            border-color: #334155;
            color: #94a3b8;
        }
        .fc .fc-button:hover {
            background-color: #f8fafc;
            color: #1e293b;
        }
        .dark .fc .fc-button:hover {
            background-color: #334155;
            color: #f1f5f9;
        }
        .fc .fc-button-active {
            background-color: #ea580c !important;
            border-color: #ea580c !important;
            color: #ffffff !important;
        }
        .fc .fc-col-header-cell-cushion {
            font-size: 0.7rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            padding: 1rem 0 !important;
        }
        .dark .fc .fc-col-header-cell-cushion {
            color: #94a3b8;
        }
        .fc-event {
            cursor: pointer;
            border-radius: 6px !important;
            padding: 2px 4px !important;
            font-size: 10px !important;
            font-weight: 700 !important;
            border: 1px solid rgba(0,0,0,0.05) !important;
            transition: transform 0.2s;
        }
        .fc-event:hover {
            transform: translateY(-1px);
            filter: brightness(0.95);
        }

        /* Segmented Button Group */
        .fc .fc-button-group {
            display: inline-flex !important;
            border-radius: 0.75rem !important;
            overflow: hidden !important;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05) !important;
            border: 1px solid #e2e8f0;
        }
        .dark .fc .fc-button-group {
            border-color: #334155;
        }
        .fc .fc-button-group .fc-button {
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
        }
        .fc .fc-button-group .fc-button:not(:first-child) {
            border-left: 1px solid #e2e8f0 !important;
        }
        .dark .fc .fc-button-group .fc-button:not(:first-child) {
            border-left-color: #334155 !important;
        }

        /* Popover & List Dark Mode */
        .fc-popover {
            border-radius: 1rem !important;
            overflow: hidden !important;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2), 0 8px 10px -6px rgba(0, 0, 0, 0.1) !important;
            border: 1px solid #e2e8f0 !important;
            z-index: 45 !important;
            max-width: 90vw !important;
        }
        .fc-popover-header {
            background-color: #f8fafc !important;
            padding: 0.625rem 0.875rem !important;
            font-size: 0.75rem !important;
            font-weight: 800 !important;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #1e293b !important;
            border-bottom: 1px solid #e2e8f0 !important;
        }
        .fc-popover-body {
            padding: 0.625rem !important;
            max-height: 280px !important;
            overflow-y: auto !important;
        }
        .dark .fc-popover {
            background-color: #1e293b !important;
            border-color: #334155 !important;
            color: #f1f5f9 !important;
        }
        .dark .fc-popover-header {
            background-color: #0f172a !important;
            border-bottom-color: #334155 !important;
            color: #f1f5f9 !important;
        }
        .dark .fc-list-day-cushion {
            background-color: #0f172a !important;
            color: #f1f5f9 !important;
        }
        .dark .fc-list-event:hover td {
            background-color: #334155 !important;
        }
        .dark .fc-list-empty {
            background-color: #1e293b !important;
            color: #94a3b8 !important;
        }

        /* Mobile Responsive Adjustments */
        @media (max-width: 640px) {
            /* Clean 2-Tier Grid Toolbar */
            .fc .fc-toolbar {
                display: grid !important;
                grid-template-columns: 1fr auto !important;
                grid-template-areas: 
                    "title title"
                    "nav views" !important;
                gap: 0.75rem 0.5rem !important;
                margin-bottom: 1rem !important;
                align-items: center !important;
            }
            .fc .fc-toolbar-chunk:nth-child(1) {
                grid-area: nav !important;
                display: flex !important;
                align-items: center !important;
                justify-content: flex-start !important;
                gap: 0.375rem !important;
            }
            .fc .fc-toolbar-chunk:nth-child(2) {
                grid-area: title !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
            }
            .fc .fc-toolbar-chunk:nth-child(3) {
                grid-area: views !important;
                display: flex !important;
                align-items: center !important;
                justify-content: flex-end !important;
            }
            .fc .fc-toolbar-title {
                font-size: 1.15rem !important;
                font-weight: 900 !important;
                text-align: center !important;
                letter-spacing: -0.02em !important;
                color: #0f172a !important;
            }
            .dark .fc .fc-toolbar-title {
                color: #f8fafc !important;
            }
            .fc .fc-button {
                padding: 0.4rem 0.65rem !important;
                font-size: 0.6875rem !important;
                border-radius: 0.625rem !important;
                font-weight: 700 !important;
            }
            .fc .fc-button-group {
                border-radius: 0.625rem !important;
            }

            /* Prevent inner table vertical scrollbar */
            .fc .fc-scroller {
                overflow: hidden !important;
                height: auto !important;
            }
            .fc .fc-scroller-liquid-absolute {
                position: relative !important;
                overflow: hidden !important;
            }

            /* Month Grid day cell optimization */
            .fc .fc-col-header-cell-cushion {
                font-size: 0.65rem !important;
                font-weight: 800 !important;
                padding: 0.4rem 0 !important;
                letter-spacing: 0.02em !important;
            }
            .fc .fc-daygrid-day-frame {
                min-height: 56px !important;
                padding: 1px !important;
            }
            .fc .fc-daygrid-day-top {
                flex-direction: row !important;
                justify-content: flex-end !important;
                padding: 2px 3px 0 3px !important;
            }
            .fc .fc-daygrid-day-number {
                font-size: 0.75rem !important;
                font-weight: 800 !important;
                line-height: 1 !important;
                padding: 0 !important;
            }
            .fc-day-today .fc-daygrid-day-number {
                background-color: #ea580c !important;
                color: white !important;
                border-radius: 9999px !important;
                width: 17px !important;
                height: 17px !important;
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                font-size: 0.65rem !important;
            }
            .fc .fc-daygrid-event {
                font-size: 8px !important;
                line-height: 1.15 !important;
                padding: 1px 2px !important;
                margin: 1px 0 !important;
                border-radius: 3px !important;
                white-space: nowrap !important;
                overflow: hidden !important;
                text-overflow: ellipsis !important;
            }
            .fc .fc-daygrid-event-dot {
                margin: 0 2px 0 0 !important;
                border-width: 3px !important;
            }
            .fc .fc-daygrid-event-time {
                font-size: 7.5px !important;
                font-weight: 800 !important;
                margin-right: 2px !important;
            }
            .fc .fc-daygrid-event-title {
                font-weight: 700 !important;
            }
            .fc-daygrid-block-event {
                padding: 1px 2px !important;
                border-radius: 3px !important;
            }
            .fc-daygrid-block-event .fc-event-title {
                font-size: 7.5px !important;
                font-weight: 800 !important;
                letter-spacing: -0.01em !important;
                white-space: nowrap !important;
                overflow: hidden !important;
                text-overflow: ellipsis !important;
            }
            .fc .fc-daygrid-more-link {
                font-size: 8px !important;
                font-weight: 900 !important;
                padding: 0.5px 3.5px !important;
                border-radius: 4px !important;
                background-color: #fff7ed !important;
                color: #c2410c !important;
                border: 1px solid #ffedd5 !important;
                margin: 1px 0 !important;
                display: inline-block !important;
                line-height: 1.2 !important;
            }
            .dark .fc .fc-daygrid-more-link {
                background-color: rgba(124, 45, 18, 0.4) !important;
                color: #fdba74 !important;
                border-color: #9a3412 !important;
            }
            .fc .fc-list-event-title,
            .fc .fc-list-event-time {
                font-size: 0.75rem !important;
            }
        }

        .tippy-box[data-theme~='sibima'] {
            background-color: #1e293b;
            color: white;
            border-radius: 12px;
            padding: 4px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            border: 1px solid rgba(255,255,255,0.1);
        }
    </style>
    @endpush

    @push('scripts')
    <script src="{{ asset('assets/vendor/fullcalendar/index.global.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/tippy/popper.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/tippy/tippy-bundle.umd.min.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            function escapeHtml(value) {
                return String(value ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            var activeModuleFilter = 'all';
            var calendarEl = document.getElementById('calendar');
            var isMobile = window.innerWidth < 640;

            var calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: isMobile ? 'listMonth' : 'dayGridMonth',
                height: 'auto',
                contentHeight: 'auto',
                headerToolbar: isMobile ? {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,listMonth'
                } : {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,listMonth'
                },
                buttonText: {
                    today: 'Hari Ini',
                    month: 'Bulan',
                    week: 'Minggu',
                    day: 'Hari',
                    list: 'Daftar'
                },
                locale: 'id',
                dayMaxEvents: 2,
                moreLinkClick: 'popover',
                moreLinkText: function(num) {
                    return '+' + num;
                },
                eventTimeFormat: {
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false
                },
                events: function(fetchInfo, successCallback, failureCallback) {
                    const params = new URLSearchParams({
                        start: fetchInfo.startStr,
                        end: fetchInfo.endStr,
                        module: activeModuleFilter
                    });
                    fetch('{{ route("calendar.events") }}?' + params.toString(), {
                        headers: { 'Accept': 'application/json' }
                    })
                    .then(r => r.json())
                    .then(data => successCallback(data))
                    .catch(err => failureCallback(err));
                },
                eventDidMount: function(info) {
                    const props = info.event.extendedProps || {};
                    const safeBg = escapeHtml(info.event.backgroundColor);
                    const safeText = escapeHtml(info.event.textColor);
                    const safeType = escapeHtml(props.type);
                    const safeTitle = escapeHtml(info.event.title);
                    const safeNpm = escapeHtml(props.npm);
                    const safeLocation = escapeHtml(props.location);
                    const safeDesc = escapeHtml(props.description);
                    let content = `
                        <div class="p-3">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="px-2 py-0.5 rounded text-[11px] font-black uppercase" style="background-color: ${safeBg}; color: ${safeText}">
                                    ${safeType}
                                </span>
                            </div>
                            <h4 class="font-bold text-sm leading-tight text-white mb-1">${safeTitle}</h4>
                            ${safeNpm ? `<p class="text-[11px] text-slate-500 dark:text-slate-400 font-medium mb-2">${safeNpm}</p>` : ''}
                            
                            <div class="space-y-1.5 mt-3 border-t border-white/10 pt-3">
                                <div class="flex items-center gap-2 text-[11px] text-slate-300">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    <span>${info.event.allDay ? 'Sepanjang Hari' : info.event.start.toLocaleTimeString('id-ID', {hour:'2-digit', minute:'2-digit'}) + ' - ' + (info.event.end ? info.event.end.toLocaleTimeString('id-ID', {hour:'2-digit', minute:'2-digit'}) : '')}</span>
                                </div>
                                ${safeLocation ? `
                                <div class="flex items-center gap-2 text-[11px] text-slate-300">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                    <span>${safeLocation}</span>
                                </div>
                                ` : ''}
                                ${safeDesc ? `
                                <div class="mt-2 text-[11px] text-slate-500 dark:text-slate-400 italic">
                                    ${safeDesc}
                                </div>
                                ` : ''}
                            </div>
                        </div>
                    `;

                    tippy(info.el, {
                        content: content,
                        allowHTML: true,
                        theme: 'sibima',
                        placement: 'auto',
                        interactive: true,
                        animation: 'shift-away',
                        maxWidth: 280,
                        trigger: 'mouseenter click'
                    });
                },
                eventClick: function(info) {
                    const url = info.event.extendedProps?.url;
                    if (url) {
                        window.location.href = url;
                    }
                }
            });
            calendar.render();

            document.querySelectorAll('.cal-filter-btn').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    activeModuleFilter = this.getAttribute('data-module') || 'all';
                    document.querySelectorAll('.cal-filter-btn').forEach(function(b) {
                        const isActive = b === btn;
                        b.classList.toggle('bg-orange-600', isActive);
                        b.classList.toggle('text-white', isActive);
                        b.classList.toggle('border-orange-600', isActive);
                        b.classList.toggle('bg-white', !isActive);
                        b.classList.toggle('dark:bg-slate-800', !isActive);
                        b.classList.toggle('text-slate-600', !isActive);
                        b.classList.toggle('dark:text-slate-300', !isActive);
                        b.classList.toggle('border-slate-200', !isActive);
                        b.classList.toggle('dark:border-slate-700', !isActive);
                    });
                    calendar.refetchEvents();
                });
            });

            // Responsive view switch on window resize
            window.addEventListener('resize', function() {
                var currentIsMobile = window.innerWidth < 640;
                if (currentIsMobile !== isMobile) {
                    isMobile = currentIsMobile;
                    calendar.changeView(isMobile ? 'listMonth' : 'dayGridMonth');
                }
            });

            // Support Dark Mode Refresh
            window.addEventListener('darkModeChanged', () => {
                calendar.render();
            });
        });
    </script>
    @endpush
</x-app-layout>
