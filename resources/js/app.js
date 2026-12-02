import {
    Livewire,
    Alpine,
} from "../../vendor/livewire/livewire/dist/livewire.esm";

/* =========================================
   SINTESA - INITIALIZE LIVEWIRE & ALPINE
========================================= */

Livewire.start();

/* =========================================
   SINTESA - DASHBOARD MODULE
========================================= */

if (document.getElementById("sintesa-dashboard")) {
    import("./dashboard.js").catch((error) => {
        console.error("Dashboard initialization failed:", error);
    });
}
