

import Alpine from 'alpinejs';
import '../css/admin.css';
import './layout';

if (document.querySelector('[data-chart]')) {
    import('./dashboard-charts');
}

window.Alpine = Alpine;

Alpine.start();
