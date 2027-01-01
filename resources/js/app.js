import './bootstrap';

import Alpine from 'alpinejs';
import { sibimaDatePicker } from './date-picker';
import { initKpiCounters, registerKpiDirective } from './kpi-counter';

window.Alpine = Alpine;
window.sibimaDatePicker = sibimaDatePicker;

registerKpiDirective(Alpine);
Alpine.start();
initKpiCounters();
