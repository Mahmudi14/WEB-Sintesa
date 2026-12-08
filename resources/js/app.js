/* ==================================================
   SINTESA - APPLICATION ENTRY POINT
================================================== */

import {
    Livewire,
    Alpine,
} from "../../vendor/livewire/livewire/dist/livewire.esm";

/* ==================================================
   SHARED COMPONENTS
================================================== */

import sidebar from "./components/sidebar.js";
import dropdown from "./components/dropdown.js";

/* ==================================================
   PORTAL PAGES
================================================== */

import indicatorPage, { indicatorCard } from "./pages/indikator.js";

import dashboardPage from "./pages/dashboard.js";

/* ==================================================
   ADMIN LAYOUT
================================================== */

import adminLayout from "./layouts/admin";

/* ==================================================
   UI FEEDBACK STORE
================================================== */

import registerUI from "./stores/ui";

/* ==================================================
   REGISTER SHARED COMPONENTS
================================================== */

Alpine.data("sidebar", sidebar);

Alpine.data("dropdown", dropdown);

/* ==================================================
   REGISTER PORTAL COMPONENTS
================================================== */

Alpine.data("indicatorPage", indicatorPage);

Alpine.data("indicatorCard", indicatorCard);

Alpine.data("dashboardPage", dashboardPage);

/* ==================================================
   REGISTER ADMIN COMPONENTS
================================================== */

Alpine.data("adminLayout", adminLayout);

/* ==================================================
   REGISTER UI FEEDBACK
================================================== */

registerUI(Alpine);

/* ==================================================
   START APPLICATION
================================================== */

// Livewire starts its own Alpine instance.
// All components must be registered before this call.
import dashboardPreview from "./pages/dashboard-preview.js";
Alpine.data("dashboardPreview", dashboardPreview);
Livewire.start();
