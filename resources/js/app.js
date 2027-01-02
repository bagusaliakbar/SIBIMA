import './bootstrap';

import Alpine from 'alpinejs';
import { sibimaDatePicker } from './date-picker';
import { initKpiCounters, registerKpiDirective } from './kpi-counter';
import { initSkripsiTour } from './skripsi-tour';

window.Alpine = Alpine;
window.sibimaDatePicker = sibimaDatePicker;

registerKpiDirective(Alpine);
Alpine.start();
initKpiCounters();
initSkripsiTour();
