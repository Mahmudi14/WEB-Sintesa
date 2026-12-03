import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import sidebar from './components/sidebar.js';
import dropdown from './components/dropdown.js';
import indicatorPage, { indicatorCard } from './pages/indikator.js';
import dashboardPage from './pages/dashboard.js';

// Register before starting Livewire (which starts its own Alpine instance).
Alpine.data('sidebar', sidebar);
Alpine.data('dropdown', dropdown);
Alpine.data('indicatorPage', indicatorPage);
Alpine.data('indicatorCard', indicatorCard);
Alpine.data('dashboardPage', dashboardPage);
Livewire.start();
