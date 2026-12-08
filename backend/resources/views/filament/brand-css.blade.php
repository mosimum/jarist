<style>
    :root {
        --jc-lime: #C7F464;
        --jc-ink: #10150e;
        --jc-panel: #161d14;
        --jc-panel-2: #1b2318;
        --jc-line: rgba(255, 255, 255, .085);
        --jc-muted: #96a38d;
    }

    html { color-scheme: dark; }

    body.fi-body {
        background:
            radial-gradient(900px 400px at 100% -10%, rgba(199, 244, 100, .10), transparent 60%),
            radial-gradient(700px 300px at -10% 100%, rgba(138, 180, 248, .07), transparent 60%),
            #0e130d !important;
        font-family: "Kalameh FaNum", Vazirmatn, Tahoma, ui-sans-serif, system-ui, sans-serif;
    }

    .fi-sidebar {
        background: linear-gradient(180deg, #131a11, #10150e) !important;
        border-inline-end: 1px solid var(--jc-line) !important;
    }

    .fi-sidebar-header {
        border-bottom: 1px solid var(--jc-line) !important;
    }

    .fi-sidebar-item-button:hover {
        background: rgba(199, 244, 100, .08) !important;
    }

    .fi-sidebar-item.fi-active > .fi-sidebar-item-button {
        background: rgba(199, 244, 100, .14) !important;
        box-shadow: inset 3px 0 0 var(--jc-lime);
    }

    .fi-topbar {
        background: rgba(15, 20, 13, .82) !important;
        backdrop-filter: blur(14px);
        border-bottom: 1px solid var(--jc-line) !important;
    }

    .fi-main {
        padding-top: 18px;
    }

    .fi-section,
    .fi-card,
    .fi-ta-ctn,
    .fi-fo-component-ctn,
    .fi-wi-stats-overview-stat {
        background: var(--jc-panel) !important;
        border: 1px solid var(--jc-line) !important;
        border-radius: 18px !important;
        box-shadow: 0 18px 50px rgba(0, 0, 0, .18) !important;
    }

    .fi-wi-stats-overview-stat {
        padding: 18px !important;
    }

    .fi-wi-stats-overview-stat-label {
        color: var(--jc-muted) !important;
        font-size: 11px !important;
    }

    .fi-wi-stats-overview-stat-value {
        color: #f5f9ee !important;
        letter-spacing: -.3px;
    }

    .fi-btn {
        border-radius: 11px !important;
        font-weight: 800 !important;
    }

    .fi-btn-color-primary {
        background: var(--jc-lime) !important;
        color: #182013 !important;
    }

    .fi-input,
    .fi-select-input,
    .fi-textarea {
        background: #121810 !important;
        border-color: var(--jc-line) !important;
        border-radius: 10px !important;
    }

    .fi-ta-header-cell {
        color: var(--jc-muted) !important;
        font-size: 11px !important;
    }

    .fi-badge {
        border-radius: 999px !important;
    }

    .fi-page-header-heading-title {
        color: #f5f9ee !important;
    }

    .fi-page-header-heading-subheading {
        color: var(--jc-muted) !important;
    }

    .fi-logo {
        color: var(--jc-lime) !important;
    }

    .fi-simple-main {
        background: #0e130d !important;
    }

    .fi-login-card {
        border-radius: 24px !important;
        border: 1px solid rgba(199, 244, 100, .16) !important;
    }
</style>

    <style>
        .fi-sidebar-item-icon { color: #9fae95 !important; }
        .fi-sidebar-item-label { color: #d5dfcd !important; }
        .fi-sidebar-item.fi-active .fi-sidebar-item-icon,
        .fi-sidebar-item.fi-active .fi-sidebar-item-label { color: var(--jc-lime) !important; }
        .fi-sidebar-group-label { color: #74816c !important; font-size: 10.5px !important; letter-spacing: .05em; }
        .fi-sidebar-group-collapse-btn { color: #8b9883 !important; }
        .fi-sidebar-item-button { border-radius: 11px !important; }
        .fi-topbar-item-label { font-weight: 700; }
        .fi-dropdown-panel { border-radius: 16px !important; }
        .fi-modal-window { border-radius: 20px !important; }
        .fi-wi { border-radius: 20px; }
        .fi-ta-row:hover { background: rgba(199, 244, 100, .035) !important; }
        .fi-badge.fi-color-primary { background: rgba(199, 244, 100, .16) !important; color: #d9ff9a !important; }
        .fi-pagination-item.fi-active { background: var(--jc-lime) !important; color: #182013 !important; }
    </style>
