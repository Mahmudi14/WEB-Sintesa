import {
    Livewire,
    Alpine,
} from "../../vendor/livewire/livewire/dist/livewire.esm";

import sidebar from "./components/sidebar.js";
import dropdown from "./components/dropdown.js";
import excelUpload from "./components/excel-upload.js";

import adminLayout from "./layouts/admin.js";

import indicatorPage, { indicatorCard } from "./pages/indikator.js";

import dashboardPage from "./pages/dashboard.js";
import dashboardPreview from "./pages/dashboard-preview.js";
import adminIndex from "./pages/admin-index.js";
import calendarPage from "./pages/kalender.js";
import dashboardCard from "./pages/dashboard-card.js";

import homeTrend, { homeSettings } from "./pages/home.js";

import registerUI from "./stores/ui.js";

Alpine.data("sidebar", sidebar);
Alpine.data("dropdown", dropdown);
Alpine.data("excelUpload", excelUpload);

Alpine.data("adminLayout", adminLayout);
Alpine.data("adminIndex", adminIndex);

Alpine.data("indicatorPage", indicatorPage);
Alpine.data("indicatorCard", indicatorCard);

Alpine.data("dashboardPage", dashboardPage);
Alpine.data("dashboardPreview", dashboardPreview);
Alpine.data("dashboardCard", dashboardCard);

Alpine.data("calendarPage", calendarPage);

Alpine.data("homeTrend", homeTrend);
Alpine.data("homeSettings", homeSettings);

registerUI(Alpine);

Livewire.start();
