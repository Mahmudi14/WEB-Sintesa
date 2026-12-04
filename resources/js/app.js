import {
    Livewire,
    Alpine,
} from "../../vendor/livewire/livewire/dist/livewire.esm";
import sidebar from "./components/sidebar.js";
import dropdown from "./components/dropdown.js";
import indicatorPage, { indicatorCard } from "./pages/indikator.js";
import dashboardPage from "./pages/dashboard.js";
import adminLayout from "./layouts/admin";
import registerUI from "./stores/ui";
import {
    adminIndicatorIndex,
    adminIndicatorDemo,
    adminIndicatorDetail,
} from "./pages/admin-indicators.js";

// Register before starting Livewire (which starts its own Alpine instance).
Alpine.data("sidebar", sidebar);
Alpine.data("dropdown", dropdown);
Alpine.data("indicatorPage", indicatorPage);
Alpine.data("indicatorCard", indicatorCard);
Alpine.data("dashboardPage", dashboardPage);
Alpine.data("adminLayout", adminLayout);
registerUI(Alpine);
Alpine.data("adminIndicatorIndex", adminIndicatorIndex);
Alpine.data("adminIndicatorDemo", adminIndicatorDemo);
Alpine.data("adminIndicatorDetail", adminIndicatorDetail);

Livewire.start();
