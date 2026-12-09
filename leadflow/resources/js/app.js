// The CSP build of Alpine: it never uses eval, so our Content-Security-Policy can forbid it.
// With it, templates may only name properties and methods defined in components.js.
import Alpine from '@alpinejs/csp';
import './board';
import './components';
import './communication';
import './actions';

// Chart.js is only downloaded on pages that have a chart.
if (document.querySelector('canvas[data-chart]')) {
    import('./charts');
}

window.Alpine = Alpine;
Alpine.start();
