<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'Logbook & Manajemen Tugas Akhir') - FITE Institut Teknologi Del</title>

  <!-- Google Fonts: Plus Jakarta Sans & Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- Bootstrap 5.3 CSS & Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

  @vite(['resources/css/app.css', 'resources/js/app.js'])

  <style>
    [x-cloak] { display: none !important; }
    
    html, body {
      height: 100%;
      min-height: 100vh;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      font-size: 0.875rem;
      line-height: 1.55;
      background-color: #eef2f9;
      color: #111827;
      -webkit-font-smoothing: auto;
      -moz-osx-font-smoothing: auto;
      text-rendering: optimizeLegibility;
    }

    .text-secondary {
      color: #475569 !important;
    }

    h1, h2, h3, h4, h5, h6, .h1, .h2, .h3, .h4, .h5, .h6 {
      color: #111827;
      letter-spacing: -0.015em;
    }

    /* Liquid Glass Light Academic Shell & Mesh Backdrop */
    .gh-shell-bg {
      background:
        radial-gradient(circle at 8% 12%, rgba(191, 219, 254, 0.58) 0%, rgba(191, 219, 254, 0) 46%),
        radial-gradient(circle at 92% 10%, rgba(221, 214, 254, 0.52) 0%, rgba(221, 214, 254, 0) 44%),
        radial-gradient(circle at 80% 90%, rgba(167, 243, 208, 0.44) 0%, rgba(167, 243, 208, 0) 46%),
        radial-gradient(circle at 18% 86%, rgba(254, 240, 199, 0.40) 0%, rgba(254, 240, 199, 0) 42%),
        linear-gradient(135deg, #f1f5fb 0%, #f5f3fa 50%, #eef6f4 100%);
    }

    .gh-main-panel {
      background: rgba(255, 255, 255, 0.62);
      backdrop-filter: blur(24px) saturate(165%);
      -webkit-backdrop-filter: blur(24px) saturate(165%);
      transition: border-radius 0.2s ease, box-shadow 0.2s ease;
    }

    @media (min-width: 768px) {
      .gh-main-panel.has-sidebar {
        border-top-left-radius: 20px;
        border-bottom-left-radius: 20px;
        box-shadow: inset 1px 0 0 rgba(255, 255, 255, 0.85), -10px 0 32px rgba(15, 23, 42, 0.045);
      }
    }

    .gh-glass-header {
      background: rgba(255, 255, 255, 0.56) !important;
      backdrop-filter: blur(18px) saturate(180%);
      -webkit-backdrop-filter: blur(18px) saturate(180%);
      border-bottom: 1px solid rgba(255, 255, 255, 0.78) !important;
      box-shadow: 0 1px 0 rgba(15, 23, 42, 0.04);
    }

    .gh-sidebar {
      width: 260px;
      height: 100vh;
      min-height: 100vh;
      max-height: 100vh;
      background: rgba(255, 255, 255, 0.46);
      backdrop-filter: blur(24px) saturate(180%);
      -webkit-backdrop-filter: blur(24px) saturate(180%);
      border-right: none;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      flex-shrink: 0;
      overflow: hidden;
      transition: width 0.2s ease;
    }

    .gh-sidebar.is-collapsed {
      width: 0;
    }

    .gh-sidebar-inner {
      width: 260px;
      min-width: 260px;
      height: 100%;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }

    .gh-icon-btn {
      width: 32px;
      height: 32px;
      border-radius: 9px;
      border: 1px solid rgba(255, 255, 255, 0.85);
      background: rgba(255, 255, 255, 0.68);
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      color: #475569;
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.95), 0 2px 8px rgba(15, 23, 42, 0.06);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
      cursor: pointer;
    }

    .gh-icon-btn:hover {
      background: rgba(255, 255, 255, 0.92);
      color: #111827;
    }

    .gh-close-btn {
      width: 32px;
      height: 32px;
      border-radius: 9px;
      border: 1px solid transparent;
      background-color: transparent;
      color: #64748b;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      transition: background-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
      cursor: pointer;
    }

    .gh-close-btn:hover {
      background: rgba(255, 255, 255, 0.72);
      color: #111827;
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.95);
    }

    .gh-nav-divider {
      border-top: 1px solid rgba(15, 23, 42, 0.07);
      margin: 12px 10px;
    }

    .gh-sidebar-section-label {
      font-size: 11px;
      font-weight: 600;
      color: #64748b;
      padding: 0 14px;
      margin-bottom: 6px;
      letter-spacing: 0.01em;
    }

    .nav-link-academic {
      position: relative;
      color: #334155;
      border-radius: 999px;
      padding: 8px 14px;
      font-size: 0.855rem;
      font-weight: 500;
      display: flex;
      align-items: center;
      gap: 10px;
      transition: background-color 0.16s ease, color 0.16s ease, box-shadow 0.16s ease;
      text-decoration: none;
    }

    .nav-link-academic i {
      color: #64748b;
      font-size: 0.96rem;
      flex-shrink: 0;
    }

    .nav-link-academic:hover {
      background: rgba(255, 255, 255, 0.56);
      color: #0f172a;
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.75);
    }

    .nav-link-academic.active {
      background: linear-gradient(180deg, rgba(255, 255, 255, 0.95) 0%, rgba(255, 255, 255, 0.78) 100%);
      backdrop-filter: blur(16px) saturate(180%);
      -webkit-backdrop-filter: blur(16px) saturate(180%);
      color: #0f172a;
      font-weight: 600;
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 1), 0 4px 14px rgba(15, 23, 42, 0.08), 0 0 0 1px rgba(255, 255, 255, 0.85);
    }

    .nav-link-academic.active i {
      color: #0f172a;
    }

    .gh-nav-badge {
      margin-left: auto;
      min-width: 20px;
      height: 20px;
      padding: 0 6px;
      border-radius: 999px;
      background: linear-gradient(180deg, #1f2937 0%, #0f172a 100%);
      color: #ffffff;
      font-size: 0.68rem;
      font-weight: 700;
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.22), 0 2px 6px rgba(15, 23, 42, 0.18);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      line-height: 1;
      flex-shrink: 0;
    }

    .gh-account-card {
      background: rgba(255, 255, 255, 0.66);
      backdrop-filter: blur(18px) saturate(180%);
      -webkit-backdrop-filter: blur(18px) saturate(180%);
      border: 1px solid rgba(255, 255, 255, 0.85);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.95), 0 4px 14px rgba(15, 23, 42, 0.05);
      border-radius: 14px;
      padding: 8px 10px;
      display: flex;
      align-items: center;
      gap: 9px;
    }

    /* Modal Backdrop for Alpine.js without Bootstrap !important display conflict */
    .modal-backdrop-custom {
      position: fixed;
      top: 0;
      left: 0;
      width: 100vw;
      height: 100vh;
      background-color: rgba(15, 23, 42, 0.28);
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 1055;
    }

    /* Liquid Glass cards, tables, and generous section rhythm */
    .card {
      border: 1px solid rgba(255, 255, 255, 0.85) !important;
      border-radius: 16px !important;
      background: linear-gradient(180deg, rgba(255, 255, 255, 0.80) 0%, rgba(255, 255, 255, 0.66) 100%) !important;
      backdrop-filter: blur(18px) saturate(175%);
      -webkit-backdrop-filter: blur(18px) saturate(175%);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.96), 0 8px 26px rgba(15, 23, 42, 0.055), 0 1px 3px rgba(15, 23, 42, 0.04) !important;
    }

    .card-header {
      padding: 1rem 1.25rem !important;
      border-bottom: 1px solid rgba(15, 23, 42, 0.06) !important;
      background: rgba(255, 255, 255, 0.44) !important;
      border-top-left-radius: 16px !important;
      border-top-right-radius: 16px !important;
    }

    .card-body {
      padding: 1.25rem !important;
      background: transparent;
    }

    .card-footer {
      padding: 0.9rem 1.25rem !important;
      border-top: 1px solid rgba(15, 23, 42, 0.06) !important;
      background: rgba(255, 255, 255, 0.44) !important;
      border-bottom-left-radius: 16px !important;
      border-bottom-right-radius: 16px !important;
    }

    .table {
      --bs-table-bg: transparent;
      font-size: 0.84rem !important;
      color: #111827;
    }

    .table > thead > tr > th {
      background-color: rgba(248, 250, 252, 0.62) !important;
      color: #475569 !important;
      font-weight: 500 !important;
      font-size: 0.78rem !important;
      padding: 0.75rem 1.15rem !important;
      border-bottom: 1px solid rgba(15, 23, 42, 0.07) !important;
    }

    .table > tbody > tr > td {
      padding: 0.85rem 1.15rem !important;
      border-bottom: 1px solid rgba(15, 23, 42, 0.05) !important;
      color: #111827;
      background-color: transparent;
    }

    .table-hover > tbody > tr:hover > * {
      background-color: rgba(255, 255, 255, 0.72) !important;
    }

    .toast {
      backdrop-filter: blur(18px) saturate(180%);
      -webkit-backdrop-filter: blur(18px) saturate(180%);
      border-radius: 14px !important;
      box-shadow: 0 10px 28px rgba(15, 23, 42, 0.16) !important;
    }

    .nav.nav-pills {
      background: rgba(255, 255, 255, 0.56) !important;
      backdrop-filter: blur(14px);
      -webkit-backdrop-filter: blur(14px);
      border: 1px solid rgba(255, 255, 255, 0.85) !important;
      border-radius: 999px !important;
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.9), 0 2px 10px rgba(15, 23, 42, 0.04);
    }

    .nav.nav-pills .nav-link {
      border-radius: 999px !important;
    }

    .main-workspace-canvas {
      padding: 1.5rem 1.25rem 2.5rem;
    }

    @media (min-width: 768px) {
      .main-workspace-canvas {
        padding: 1.75rem 2.5rem 3rem;
      }
    }

    .main-workspace-canvas > .d-flex.flex-column.gap-4,
    .main-workspace-canvas > .d-flex.flex-column.gap-3 {
      gap: 1.75rem !important;
    }

    /* Compatible Pills mapping to clean Bootstrap Badges */
    .notion-pill-green {
      background-color: #d1e7dd;
      color: #0f5132;
      border: 1px solid #badbcc;
      border-radius: 4px;
      padding: 3px 8px;
      font-size: 11px;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
      gap: 4px;
    }

    .notion-pill-orange {
      background-color: #fff3cd;
      color: #664d03;
      border: 1px solid #ffecb5;
      border-radius: 4px;
      padding: 3px 8px;
      font-size: 11px;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
      gap: 4px;
    }

    .notion-pill-red {
      background-color: #f8d7da;
      color: #842029;
      border: 1px solid #f5c2c7;
      border-radius: 4px;
      padding: 3px 8px;
      font-size: 11px;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
      gap: 4px;
    }

    .notion-pill-gray {
      background-color: #e9ecef;
      color: #495057;
      border: 1px solid #dee2e6;
      border-radius: 4px;
      padding: 3px 8px;
      font-size: 11px;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
      gap: 4px;
    }

    .notion-callout {
      background-color: #ffffff;
      border: 1px solid #e9ecef;
      border-left: 4px solid #0d6efd;
      border-radius: 6px;
      padding: 14px 16px;
      display: flex;
      align-items: flex-start;
      gap: 12px;
      box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    }

    .notion-btn-primary {
      background: linear-gradient(180deg, #273244 0%, #0f172a 100%);
      color: #ffffff;
      font-size: 0.8125rem;
      font-weight: 600;
      letter-spacing: -0.01em;
      border-radius: 999px;
      min-height: 34px;
      padding: 0.375rem 0.95rem;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.4rem;
      line-height: 1.25;
      white-space: nowrap;
      transition: transform 0.14s ease, box-shadow 0.16s ease, background 0.16s ease, border-color 0.16s ease;
      border: 1px solid rgba(15, 23, 42, 0.86);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.28), 0 4px 12px rgba(15, 23, 42, 0.14);
      text-decoration: none;
    }
    .notion-btn-primary:hover {
      background: linear-gradient(180deg, #1e293b 0%, #020617 100%);
      color: #ffffff;
      transform: translateY(-1px);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.3), 0 7px 18px rgba(15, 23, 42, 0.2);
    }

    .notion-btn-secondary {
      background: linear-gradient(180deg, rgba(255, 255, 255, 0.88) 0%, rgba(255, 255, 255, 0.64) 100%);
      backdrop-filter: blur(14px) saturate(180%);
      -webkit-backdrop-filter: blur(14px) saturate(180%);
      color: #1e293b;
      font-size: 0.8125rem;
      font-weight: 600;
      letter-spacing: -0.01em;
      border-radius: 999px;
      min-height: 34px;
      padding: 0.375rem 0.95rem;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.4rem;
      line-height: 1.25;
      white-space: nowrap;
      transition: transform 0.14s ease, box-shadow 0.16s ease, background 0.16s ease, border-color 0.16s ease;
      border: 1px solid rgba(255, 255, 255, 0.92);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 1), 0 2px 10px rgba(15, 23, 42, 0.06), 0 0 0 1px rgba(15, 23, 42, 0.07);
      text-decoration: none;
    }
    .notion-btn-secondary:hover {
      background: linear-gradient(180deg, rgba(255, 255, 255, 0.98) 0%, rgba(255, 255, 255, 0.82) 100%);
      color: #0f172a;
      transform: translateY(-1px);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 1), 0 5px 14px rgba(15, 23, 42, 0.09), 0 0 0 1px rgba(15, 23, 42, 0.11);
    }

    /* Uniform Liquid Glass Pill Button System */
    .btn:not(.btn-close):not(.btn-link):not(label) {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.4rem;
      min-height: 34px;
      padding: 0.375rem 0.95rem;
      font-size: 0.8125rem;
      font-weight: 600;
      letter-spacing: -0.01em;
      line-height: 1.25;
      border-radius: 999px;
      white-space: nowrap;
      transition: transform 0.14s ease, box-shadow 0.16s ease, background 0.16s ease, border-color 0.16s ease, color 0.14s ease;
    }

    .btn:not(.btn-close):not(.btn-link):not(label):hover:not(:disabled):not(.disabled) {
      transform: translateY(-1px);
    }

    .btn:not(.btn-close):not(.btn-link):not(label):active:not(:disabled):not(.disabled) {
      transform: translateY(0) scale(0.985);
    }

    .btn-sm:not(.btn-close):not(.btn-link):not(label) {
      min-height: 34px;
      padding: 0.375rem 0.95rem;
      font-size: 0.8125rem;
      line-height: 1.25;
      border-radius: 999px;
    }

    /* Preserve crisp square/circle sizing for icon-only buttons and attached input-group buttons */
    .btn.p-0:not(.btn-close):not(.btn-link):not(label),
    .btn.rounded-2:not(.btn-close):not(.btn-link):not(label) {
      border-radius: 10px !important;
      padding: 0 !important;
    }

    .btn.rounded-circle.p-0:not(.btn-close):not(.btn-link):not(label) {
      border-radius: 999px !important;
    }

    .input-group > .btn:not(.btn-close):not(.btn-link):not(label) {
      border-radius: 0 10px 10px 0 !important;
      transform: none !important;
    }

    /* Choice-card radio buttons (label.btn) — always wrap cleanly, never clip */
    label.btn {
      display: flex !important;
      align-items: flex-start !important;
      justify-content: flex-start !important;
      width: 100%;
      min-height: 40px !important;
      padding: 0.65rem 0.9rem !important;
      font-size: 0.8125rem !important;
      font-weight: 500 !important;
      line-height: 1.45 !important;
      border-radius: 12px !important;
      white-space: normal !important;
      text-align: left !important;
      gap: 0.65rem !important;
      cursor: pointer;
      transform: none !important;
    }

    label.btn.justify-content-center {
      align-items: center !important;
      justify-content: center !important;
      text-align: center !important;
    }

    label.btn > span {
      min-width: 0;
      flex: 1 1 auto;
      white-space: normal !important;
      overflow-wrap: break-word;
    }

    label.btn.justify-content-center > span {
      flex: 0 1 auto;
    }

    label.btn input[type="radio"],
    label.btn input[type="checkbox"] {
      flex-shrink: 0 !important;
      margin-top: 2px !important;
      margin-left: 0 !important;
    }

    label.btn.justify-content-center input[type="radio"],
    label.btn.justify-content-center input[type="checkbox"] {
      margin-top: 0 !important;
    }

    /* Standardized circular frosted close button across ALL modals & drawers */
    .btn-close {
      margin: 0 !important;
      margin-left: auto !important;
      padding: 0 !important;
      width: 30px !important;
      height: 30px !important;
      border-radius: 999px !important;
      background-size: 10px 10px !important;
      background-position: center !important;
      background-color: rgba(15, 23, 42, 0.06) !important;
      opacity: 0.72 !important;
      flex-shrink: 0 !important;
      transition: background-color 0.14s ease, opacity 0.14s ease !important;
    }

    .btn-close:hover {
      background-color: rgba(15, 23, 42, 0.12) !important;
      opacity: 1 !important;
    }

    .btn-close.btn-close-white {
      background-color: rgba(255, 255, 255, 0.16) !important;
    }

    .btn-close.btn-close-white:hover {
      background-color: rgba(255, 255, 255, 0.28) !important;
    }

    /* Liquid Glass form & modal design system (global) */
    .form-control,
    .form-select {
      background-color: rgba(255, 255, 255, 0.72);
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
      border: 1px solid rgba(15, 23, 42, 0.1);
      border-radius: 10px;
      color: #111827;
      font-size: 0.84rem;
      padding: 0.5rem 0.75rem;
      transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
    }

    .form-control-sm,
    .form-select-sm {
      min-height: 34px;
      font-size: 0.82rem;
      padding: 0.44rem 0.7rem;
      border-radius: 10px;
    }

    .form-control::placeholder {
      color: #9ca3af;
    }

    .form-control:hover:not(:disabled):not(:focus),
    .form-select:hover:not(:disabled):not(:focus) {
      border-color: rgba(15, 23, 42, 0.18);
      background-color: rgba(255, 255, 255, 0.84);
    }

    .form-control:focus,
    .form-select:focus {
      background-color: rgba(255, 255, 255, 0.96);
      border-color: rgba(15, 23, 42, 0.28);
      box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12) !important;
      outline: none;
    }

    .input-group .form-control {
      background-color: rgba(255, 255, 255, 0.72);
    }

    .input-group .input-group-text {
      background-color: rgba(255, 255, 255, 0.62);
      border-color: rgba(15, 23, 42, 0.1);
      border-radius: 10px 0 0 10px;
      color: #64748b;
    }

    .form-label {
      color: #111827;
      font-weight: 500;
      font-size: 0.82rem;
      margin-bottom: 0.35rem;
    }

    .modal-content {
      border: 1px solid rgba(255, 255, 255, 0.92) !important;
      border-radius: 20px !important;
      background: rgba(255, 255, 255, 0.88) !important;
      backdrop-filter: blur(28px) saturate(190%);
      -webkit-backdrop-filter: blur(28px) saturate(190%);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 1), 0 24px 60px rgba(15, 23, 42, 0.16) !important;
      overflow: hidden;
    }

    .modal-header {
      display: flex !important;
      align-items: flex-start !important;
      justify-content: space-between !important;
      gap: 1rem !important;
      border-bottom: 1px solid rgba(15, 23, 42, 0.06) !important;
      padding: 1.15rem 1.4rem !important;
      background: rgba(255, 255, 255, 0.45);
    }

    .modal-body {
      padding: 1.25rem 1.4rem !important;
      overflow-x: hidden;
    }

    .modal-footer {
      display: flex !important;
      align-items: center !important;
      justify-content: flex-end !important;
      gap: 0.5rem !important;
      border-top: 1px solid rgba(15, 23, 42, 0.06) !important;
      padding: 0.9rem 1.4rem !important;
      background: rgba(255, 255, 255, 0.45);
    }

    /* Liquid Glass Button Variants */
    .btn-dark {
      background: linear-gradient(180deg, #273244 0%, #0f172a 100%);
      border-color: rgba(15, 23, 42, 0.86);
      color: #ffffff;
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.28), 0 4px 12px rgba(15, 23, 42, 0.14);
    }

    .btn-dark:hover:not(:disabled) {
      background: linear-gradient(180deg, #1e293b 0%, #020617 100%);
      border-color: #020617;
      color: #ffffff;
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.3), 0 7px 18px rgba(15, 23, 42, 0.2);
    }

    .btn-primary {
      background: linear-gradient(180deg, #3b82f6 0%, #2563eb 100%);
      border-color: rgba(37, 99, 235, 0.9);
      color: #ffffff;
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.38), 0 4px 12px rgba(37, 99, 235, 0.22);
    }

    .btn-primary:hover:not(:disabled) {
      background: linear-gradient(180deg, #2563eb 0%, #1d4ed8 100%);
      border-color: #1d4ed8;
      color: #ffffff;
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.4), 0 7px 18px rgba(37, 99, 235, 0.28);
    }

    .btn-outline-dark,
    .btn-outline-secondary,
    .btn-light {
      background: linear-gradient(180deg, rgba(255, 255, 255, 0.88) 0%, rgba(255, 255, 255, 0.64) 100%);
      backdrop-filter: blur(14px) saturate(180%);
      -webkit-backdrop-filter: blur(14px) saturate(180%);
      border: 1px solid rgba(255, 255, 255, 0.92);
      color: #1e293b;
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 1), 0 2px 8px rgba(15, 23, 42, 0.06), 0 0 0 1px rgba(15, 23, 42, 0.08);
    }

    .btn-outline-dark:hover:not(:disabled),
    .btn-outline-secondary:hover:not(:disabled),
    .btn-light:hover:not(:disabled) {
      background: linear-gradient(180deg, rgba(255, 255, 255, 0.98) 0%, rgba(255, 255, 255, 0.84) 100%);
      border-color: rgba(255, 255, 255, 1);
      color: #0f172a;
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 1), 0 5px 14px rgba(15, 23, 42, 0.1), 0 0 0 1px rgba(15, 23, 42, 0.12);
    }

    .btn-outline-primary {
      background: linear-gradient(180deg, rgba(239, 246, 255, 0.92) 0%, rgba(219, 234, 254, 0.72) 100%);
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      border: 1px solid rgba(191, 219, 254, 0.95);
      color: #1d4ed8;
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.85), 0 2px 8px rgba(37, 99, 235, 0.08);
    }

    .btn-outline-primary:hover:not(:disabled) {
      background: linear-gradient(180deg, rgba(219, 234, 254, 0.98) 0%, rgba(191, 219, 254, 0.88) 100%);
      color: #1e40af;
      border-color: rgba(147, 197, 253, 1);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.9), 0 5px 14px rgba(37, 99, 235, 0.14);
    }

    .btn-outline-success {
      background: linear-gradient(180deg, rgba(236, 253, 245, 0.92) 0%, rgba(209, 250, 229, 0.72) 100%);
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      border: 1px solid rgba(167, 243, 208, 0.95);
      color: #047857;
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.85), 0 2px 8px rgba(5, 150, 105, 0.08);
    }

    .btn-outline-success:hover:not(:disabled) {
      background: linear-gradient(180deg, rgba(209, 250, 229, 0.98) 0%, rgba(167, 243, 208, 0.88) 100%);
      color: #065f46;
      border-color: rgba(110, 231, 183, 1);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.9), 0 5px 14px rgba(5, 150, 105, 0.14);
    }

    .btn-outline-danger {
      background: linear-gradient(180deg, rgba(254, 242, 242, 0.92) 0%, rgba(254, 226, 226, 0.72) 100%);
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      border: 1px solid rgba(254, 202, 202, 0.95);
      color: #b91c1c;
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.85), 0 2px 8px rgba(220, 38, 38, 0.08);
    }

    .btn-outline-danger:hover:not(:disabled) {
      background: linear-gradient(180deg, rgba(254, 226, 226, 0.98) 0%, rgba(254, 202, 202, 0.9) 100%);
      color: #991b1b;
      border-color: rgba(252, 165, 165, 1);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.9), 0 5px 14px rgba(220, 38, 38, 0.14);
    }

    .btn-outline-warning {
      background: linear-gradient(180deg, rgba(255, 251, 235, 0.92) 0%, rgba(254, 243, 199, 0.74) 100%);
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      border: 1px solid rgba(253, 230, 138, 0.95);
      color: #92400e;
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.85), 0 2px 8px rgba(217, 119, 6, 0.08);
    }

    .btn-outline-warning:hover:not(:disabled) {
      background: linear-gradient(180deg, rgba(254, 243, 199, 0.98) 0%, rgba(253, 230, 138, 0.88) 100%);
      color: #78350f;
      border-color: rgba(252, 211, 77, 1);
    }

    /* Liquid Glass Segmented Control (Tabel | Kalender) */
    .btn-group {
      display: inline-flex;
      align-items: center;
      padding: 3px;
      gap: 3px;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.58);
      backdrop-filter: blur(14px) saturate(180%);
      -webkit-backdrop-filter: blur(14px) saturate(180%);
      border: 1px solid rgba(255, 255, 255, 0.88);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.95), 0 2px 10px rgba(15, 23, 42, 0.05), 0 0 0 1px rgba(15, 23, 42, 0.05);
    }

    .btn-group > .btn:not(.btn-close):not(.btn-link) {
      border-radius: 999px !important;
      margin-left: 0 !important;
      transform: none !important;
      min-height: 30px !important;
      height: 30px !important;
      padding: 0 0.85rem !important;
    }

    .btn-group > .btn-outline-secondary:not(.btn-dark) {
      background: transparent;
      border-color: transparent;
      box-shadow: none;
      color: #475569;
    }

    .btn-group > .btn-outline-secondary:not(.btn-dark):hover {
      background: rgba(255, 255, 255, 0.65);
      color: #0f172a;
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.9);
    }

    .clean-dropzone {
      border: 1.5px dashed #d1d5db;
      border-radius: 10px;
      background-color: #fafafa;
      padding: 1rem 1.25rem;
      text-align: center;
      cursor: pointer;
      transition: border-color 0.15s ease, background-color 0.15s ease;
      display: block;
    }

    .clean-dropzone:hover {
      border-color: #9ca3af;
      background-color: #f3f4f6;
    }

    .decision-option {
      border: 1px solid #e5e7eb;
      border-radius: 10px;
      background-color: #f9fafb;
      padding: 0.7rem 0.9rem;
      cursor: pointer;
      transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .decision-option:hover {
      border-color: #cbd5e1;
      background-color: #ffffff;
    }

    .decision-option.is-accept {
      border-color: #16a34a;
      background-color: #f0fdf4;
    }

    .decision-option.is-reject {
      border-color: #dc2626;
      background-color: #fef2f2;
    }

    /* Horizontal Circle Stepper (Progres 4 Tahap Formal TA) */
    .ta-stepper {
      display: flex;
      align-items: flex-start;
      width: 100%;
      padding: 12px 0 4px;
    }

    .ta-step {
      flex: 1 1 0;
      position: relative;
      display: flex;
      flex-direction: column;
      align-items: center;
      text-align: center;
      padding: 0 12px;
    }

    .ta-step::before,
    .ta-step::after {
      content: '';
      position: absolute;
      top: 13px;
      height: 2px;
      background-color: #e5e7eb;
      z-index: 1;
    }

    .ta-step::before {
      left: 0;
      right: 50%;
    }

    .ta-step::after {
      left: 50%;
      right: 0;
    }

    .ta-step:first-child::before,
    .ta-step:last-child::after {
      display: none;
    }

    .ta-step.line-left-active::before,
    .ta-step.line-right-active::after {
      background-color: #4f46e5;
    }

    .ta-step-node {
      width: 28px;
      height: 28px;
      border-radius: 50%;
      position: relative;
      z-index: 2;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 12px;
      background-color: #ffffff;
    }

    .ta-step-node::after {
      content: '';
      width: 8px;
      height: 8px;
      border-radius: 50%;
      display: block;
    }

    .ta-step-node.is-completed {
      background-color: #4f46e5;
      border: 2px solid #4f46e5;
    }

    .ta-step-node.is-completed::after {
      background-color: #ffffff;
    }

    .ta-step-node.is-active {
      background-color: #ffffff;
      border: 2px solid #4f46e5;
      box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.16);
    }

    .ta-step-node.is-active::after {
      background-color: #4f46e5;
    }

    .ta-step-node.is-failed {
      background-color: #ffffff;
      border: 2px solid #dc2626;
      box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.14);
    }

    .ta-step-node.is-failed::after {
      background-color: #dc2626;
    }

    .ta-step-node.is-upcoming {
      background-color: #ffffff;
      border: 1.5px solid #e2e8f0;
    }

    .ta-step-node.is-upcoming::after {
      background-color: #cbd5e1;
    }

    .ta-step-link {
      text-decoration: none;
      color: inherit;
      border-radius: 8px;
      padding: 4px 6px;
      transition: background-color 0.15s ease;
    }

    .ta-step-link:hover {
      background-color: #f8fafc;
      color: inherit;
    }

    .ta-step-title {
      font-size: 0.9rem;
      font-weight: 600;
      color: #111827;
      margin-bottom: 4px;
      line-height: 1.3;
    }

    .ta-step-title.is-upcoming {
      color: #9ca3af;
    }

    .ta-step-desc {
      font-size: 0.78rem;
      color: #6b7280;
      line-height: 1.45;
      max-width: 210px;
    }

    .ta-step-desc.is-upcoming {
      color: #9ca3af;
    }

    @media (max-width: 767.98px) {
      .ta-stepper {
        flex-direction: column;
        gap: 0;
      }

      .ta-step {
        flex-direction: row;
        align-items: flex-start;
        text-align: left;
        width: 100%;
        padding: 0 0 22px 0;
        gap: 14px;
      }

      .ta-step:last-child {
        padding-bottom: 0;
      }

      .ta-step::before,
      .ta-step::after {
        left: 13px;
        right: auto;
        width: 2px;
        height: auto;
      }

      .ta-step::before {
        top: 0;
        bottom: calc(100% - 14px);
      }

      .ta-step::after {
        top: 14px;
        bottom: 0;
      }

      .ta-step-node {
        margin-bottom: 0;
        flex-shrink: 0;
      }

      .ta-step-desc {
        max-width: none;
      }
    }

    /* Collapsible eCourse-style section cards (Liquid Glass) */
    .ecourse-section-card {
      border: 1px solid rgba(255, 255, 255, 0.85);
      border-radius: 16px;
      background: linear-gradient(180deg, rgba(255, 255, 255, 0.80) 0%, rgba(255, 255, 255, 0.66) 100%);
      backdrop-filter: blur(18px) saturate(175%);
      -webkit-backdrop-filter: blur(18px) saturate(175%);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.96), 0 8px 24px rgba(15, 23, 42, 0.05);
      overflow: hidden;
    }

    .ecourse-section-body.is-collapsed {
      display: none;
    }

    .ecourse-section-toggle {
      width: 30px;
      height: 30px;
      border-radius: 50%;
      border: none;
      background-color: #eff6ff;
      color: #0f4c81;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
      transition: background-color 0.15s ease, transform 0.2s ease;
    }

    .ecourse-section-toggle:hover {
      background-color: #dbeafe;
    }

    .ecourse-section-toggle.is-collapsed i {
      transform: rotate(-90deg);
    }

    .ecourse-section-toggle i {
      transition: transform 0.2s ease;
      font-size: 0.85rem;
    }

    /* Kalender Agenda Harian Seminar & Sidang TA (Liquid Glass) */
    .exam-cal-shell {
      background: linear-gradient(180deg, rgba(255, 255, 255, 0.78) 0%, rgba(255, 255, 255, 0.64) 100%);
      backdrop-filter: blur(18px) saturate(175%);
      -webkit-backdrop-filter: blur(18px) saturate(175%);
      border: 1px solid rgba(255, 255, 255, 0.88);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.96), 0 8px 24px rgba(15, 23, 42, 0.05);
      border-radius: 16px;
      overflow: hidden;
    }

    .exam-cal-month-strip {
      display: flex;
      align-items: center;
      justify-content: space-between;
      width: 100%;
      gap: 6px;
      overflow-x: auto;
      background: rgba(255, 255, 255, 0.45);
      scrollbar-width: thin;
    }

    .exam-cal-month-pill {
      position: relative;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 5px;
      height: 30px;
      min-width: 48px;
      padding: 0 12px;
      border-radius: 999px;
      border: 1px solid transparent;
      background-color: transparent;
      color: #4b5563;
      font-size: 0.78rem;
      font-weight: 500;
      white-space: nowrap;
      flex-shrink: 0;
      cursor: pointer;
      transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }

    .exam-cal-month-pill:hover {
      background-color: #eef0f4;
      color: #111827;
    }

    .exam-cal-month-pill.is-active {
      background-color: #111827;
      color: #ffffff;
      font-weight: 600;
    }

    .exam-cal-month-dot {
      width: 5px;
      height: 5px;
      border-radius: 999px;
      background-color: #2563eb;
      display: inline-block;
    }

    .exam-cal-month-pill.is-active .exam-cal-month-dot {
      background-color: #93c5fd;
    }

    .exam-cal-agenda {
      display: flex;
      flex-direction: column;
      max-height: 640px;
      overflow-y: auto;
    }

    .exam-cal-day-row {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      padding: 12px 16px;
      border-bottom: 1px solid #f1f5f9;
    }

    .exam-cal-day-row:last-child {
      border-bottom: none;
    }

    .exam-cal-day-row.is-empty {
      align-items: center;
      padding: 8px 16px;
      min-height: 38px;
    }

    .exam-cal-day-col {
      width: 38px;
      flex-shrink: 0;
      display: flex;
      justify-content: center;
    }

    .exam-cal-day-num {
      width: 28px;
      height: 28px;
      border-radius: 999px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 0.78rem;
      font-weight: 600;
      color: #374151;
    }

    .exam-cal-day-num.is-today {
      background-color: #111827;
      color: #ffffff;
      font-weight: 700;
    }

    .exam-cal-day-content {
      flex: 1 1 auto;
      min-width: 0;
    }

    .exam-cal-empty-text {
      color: #9ca3af;
      font-size: 0.78rem;
    }

    .exam-cal-card {
      border-radius: 14px;
      padding: 10px;
      min-width: 244px;
      max-width: 292px;
      flex: 0 1 268px;
      border: 1px solid transparent;
      transition: transform 0.14s ease, box-shadow 0.14s ease;
    }

    .exam-cal-card:hover {
      transform: translateY(-1px);
      box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
    }

    .exam-cal-card--blue {
      background: linear-gradient(180deg, rgba(225, 232, 252, 0.82) 0%, rgba(212, 224, 252, 0.68) 100%);
      border-color: rgba(255, 255, 255, 0.72);
      backdrop-filter: blur(14px) saturate(165%);
      -webkit-backdrop-filter: blur(14px) saturate(165%);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.82), 0 4px 14px rgba(37, 99, 235, 0.08);
    }

    .exam-cal-card--amber {
      background: linear-gradient(180deg, rgba(251, 237, 205, 0.84) 0%, rgba(249, 229, 184, 0.70) 100%);
      border-color: rgba(255, 255, 255, 0.72);
      backdrop-filter: blur(14px) saturate(165%);
      -webkit-backdrop-filter: blur(14px) saturate(165%);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.82), 0 4px 14px rgba(180, 83, 9, 0.08);
    }

    .exam-cal-card--coral {
      background: linear-gradient(180deg, rgba(250, 219, 211, 0.84) 0%, rgba(248, 206, 196, 0.70) 100%);
      border-color: rgba(255, 255, 255, 0.72);
      backdrop-filter: blur(14px) saturate(165%);
      -webkit-backdrop-filter: blur(14px) saturate(165%);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.82), 0 4px 14px rgba(194, 65, 12, 0.08);
    }

    .exam-cal-card--mint {
      background: linear-gradient(180deg, rgba(211, 244, 227, 0.84) 0%, rgba(196, 238, 216, 0.70) 100%);
      border-color: rgba(255, 255, 255, 0.72);
      backdrop-filter: blur(14px) saturate(165%);
      -webkit-backdrop-filter: blur(14px) saturate(165%);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.82), 0 4px 14px rgba(4, 120, 87, 0.08);
    }

    .exam-cal-room-badge {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 44px;
      height: 32px;
      padding: 0 7px;
      border-radius: 8px;
      background-color: #ffffff;
      color: #111827;
      font-weight: 700;
      font-size: 0.68rem;
      letter-spacing: 0.01em;
      flex-shrink: 0;
      box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06);
    }

    .exam-cal-inner {
      background-color: #ffffff;
      border-radius: 10px;
      padding: 9px 10px;
      border: 1px solid rgba(15, 23, 42, 0.05);
    }

    .exam-cal-stage-icon {
      width: 28px;
      height: 28px;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
      font-size: 0.85rem;
    }

    .exam-cal-stage-icon--blue { background-color: #edf2fe; color: #2563eb; }
    .exam-cal-stage-icon--amber { background-color: #fef6e4; color: #b45309; }
    .exam-cal-stage-icon--coral { background-color: #fdeee9; color: #c2410c; }
    .exam-cal-stage-icon--mint { background-color: #e6f9ef; color: #047857; }

    .exam-cal-pill {
      background-color: rgba(255, 255, 255, 0.92);
      border-radius: 999px;
      padding: 3px 9px;
      font-size: 0.69rem;
      font-weight: 600;
      color: #374151;
      line-height: 1.25;
      white-space: nowrap;
    }

    .exam-cal-more-btn {
      width: 26px;
      height: 24px;
      border-radius: 8px;
      border: none;
      background-color: transparent;
      color: #374151;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: background-color 0.15s ease;
    }

    .exam-cal-more-btn:hover {
      background-color: rgba(255, 255, 255, 0.7);
    }

    .exam-cal-year-btn {
      width: 26px;
      height: 26px;
      padding: 0;
      border-radius: 999px;
      border: none;
      background: transparent;
      color: #475569;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: background-color 0.14s ease, color 0.14s ease;
    }

    .exam-cal-year-btn:hover {
      background-color: rgba(15, 23, 42, 0.07);
      color: #0f172a;
    }

    .exam-cal-legend-btn {
      height: 26px;
      padding: 0 11px;
      border-radius: 999px;
      border: 1px solid rgba(15, 23, 42, 0.08);
      background: rgba(255, 255, 255, 0.72);
      color: #475569;
      font-size: 0.72rem;
      font-weight: 500;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      cursor: pointer;
      transition: background-color 0.14s ease, color 0.14s ease, border-color 0.14s ease;
    }

    .exam-cal-legend-btn:hover {
      background: rgba(255, 255, 255, 0.95);
      color: #0f172a;
    }

    .exam-cal-legend-btn.is-active {
      background: #0f172a;
      border-color: #0f172a;
      color: #ffffff;
    }

    @media print {
      * {
        backdrop-filter: none !important;
        -webkit-backdrop-filter: none !important;
      }
      .gh-shell-bg {
        background: #ffffff !important;
      }
    }
  </style>
  @stack('styles')
</head>
<body class="overflow-x-hidden" x-data="{
    notifDropdownOpen: false,
    sidebarOpen: localStorage.getItem('ta_fite_sidebar_open') !== 'false',
    toggleSidebar(state) {
      this.sidebarOpen = typeof state === 'boolean' ? state : !this.sidebarOpen;
      localStorage.setItem('ta_fite_sidebar_open', this.sidebarOpen ? 'true' : 'false');
    }
  }">

  <!-- Flash Toast Notifications (Bootstrap Style) -->
  @if (session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="toast show align-items-center text-bg-dark border-0 position-fixed bottom-0 end-0 m-3 z-3" role="alert" aria-live="assertive" aria-atomic="true">
      <div class="d-flex">
        <div class="toast-body d-flex align-items-center gap-2">
          <i class="bi bi-check-circle-fill text-success"></i>
          <span>{{ session('success') }}</span>
        </div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" @click="show = false"></button>
      </div>
    </div>
  @endif

  @if (session('error'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
         class="toast show align-items-center text-bg-danger border-0 position-fixed bottom-0 end-0 m-3 z-3" role="alert">
      <div class="d-flex">
        <div class="toast-body d-flex align-items-center gap-2">
          <i class="bi bi-exclamation-triangle-fill"></i>
          <span>{{ session('error') }}</span>
        </div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" @click="show = false"></button>
      </div>
    </div>
  @endif

  @if (session('info'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         class="toast show align-items-center text-bg-primary border-0 position-fixed bottom-0 end-0 m-3 z-3" role="alert">
      <div class="d-flex">
        <div class="toast-body d-flex align-items-center gap-2">
          <i class="bi bi-info-circle-fill"></i>
          <span>{{ session('info') }}</span>
        </div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" @click="show = false"></button>
      </div>
    </div>
  @endif

  @if (isset($errors) && $errors->any())
    <div x-data="{ show: true }" x-show="show"
         class="toast show align-items-center text-bg-danger border-0 position-fixed bottom-0 end-0 m-3 z-3" role="alert">
      <div class="d-flex">
        <div class="toast-body d-flex align-items-center gap-2">
          <i class="bi bi-exclamation-circle-fill"></i>
          <span>{{ $errors->first() }}</span>
        </div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" @click="show = false"></button>
      </div>
    </div>
  @endif

  <div class="d-flex h-100 gh-shell-bg" style="height: 100vh; overflow: hidden;">
    <!-- ================================================================= -->
    <!-- SOFT-CANVAS COLLAPSIBLE SIDEBAR (WHITE ACTIVE PILL)              -->
    <!-- ================================================================= -->
    <aside class="gh-sidebar select-none"
           :class="{ 'is-collapsed': !sidebarOpen }"
           aria-label="Navigasi Utama">
      <div class="gh-sidebar-inner">
        @php
          $sbBadges = $sidebarBadges ?? ['batch' => 0, 'logbook' => 0, 'bimbingan' => 0, 'ujian' => 0, 'arsip' => 0];
          $fmtBadge = fn (int $n): string => $n > 99 ? '99+' : (string) $n;
          $roleLabel = 'Pengguna';
          if (auth()->check()) {
              $authUser = auth()->user();
              if ($authUser->isKoordinator()) {
                  $roleLabel = 'Koordinator TA';
              } elseif ($authUser->isDosen()) {
                  $roleLabel = 'Dosen Pembimbing';
              } elseif ($authUser->isBaak()) {
                  $roleLabel = 'BAAK';
              } elseif ($authUser->isTA()) {
                  $roleLabel = 'Teaching Assistant';
              } elseif ($authUser->isMahasiswa()) {
                  $roleLabel = 'Mahasiswa';
              }
          }
        @endphp

        <!-- Top Section -->
        <div class="overflow-y-auto flex-grow-1">
          <!-- Sidebar Header: Logo Del & Tombol Collapse Sidebar -->
          <div class="px-3 d-flex align-items-center justify-content-between" style="height: 60px;">
            <a href="{{ route('dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none min-w-0">
              <img src="{{ asset('images/logo-del.png') }}" alt="Logo Institut Teknologi Del" class="flex-shrink-0 object-contain" style="width: 28px; height: 28px;">
              <div style="min-width: 0;">
                <span class="d-block fw-bold text-dark lh-1 text-nowrap" style="font-size: 13.5px; letter-spacing: -0.2px;">TA FITE IT Del</span>
                <span class="d-block text-secondary lh-1 mt-1 text-nowrap" style="font-size: 10.5px;">Workspace Akademik</span>
              </div>
            </a>

            <button type="button"
                    @click="toggleSidebar(false)"
                    class="gh-close-btn"
                    title="Tutup menu"
                    aria-label="Tutup menu">
              <i class="bi bi-layout-sidebar-inset" style="font-size: 0.95rem;"></i>
            </button>
          </div>

          <!-- Navigation Items dengan Pill Putih Aktif & Badge Counter Antrean -->
          <nav class="px-3 py-2">
            <div class="gh-sidebar-section-label">Menu Utama</div>
            <div class="d-flex flex-column gap-1">
              <a href="{{ route('dashboard') }}"
                 class="nav-link-academic {{ request()->routeIs('dashboard') || request()->routeIs('workspace') ? 'active' : '' }}"
                 title="Dashboard">
                <i class="bi bi-house-door text-center" style="width: 18px;"></i>
                <span class="text-truncate">Dashboard</span>
              </a>

              @if (auth()->check() && ! auth()->user()->isMahasiswa())
                @if (auth()->user()->isDosen())
                  <a href="{{ route('koordinator.batch-ta.index') }}"
                     class="nav-link-academic {{ request()->routeIs('koordinator.batch-ta.*') ? 'active' : '' }}"
                     title="Ruang & Periode TA">
                    <i class="bi bi-collection text-center" style="width: 18px;"></i>
                    <span class="text-truncate">Ruang &amp; Periode TA</span>
                    @if (($sbBadges['batch'] ?? 0) > 0)
                      <span class="gh-nav-badge">{{ $fmtBadge((int) $sbBadges['batch']) }}</span>
                    @endif
                  </a>

                  <a href="{{ route('logbook.index') }}"
                     class="nav-link-academic {{ request()->routeIs('logbook.*') ? 'active' : '' }}"
                     title="Logbook Bimbingan">
                    <i class="bi bi-journal-text text-center" style="width: 18px;"></i>
                    <span class="text-truncate">Logbook Bimbingan</span>
                    @if (($sbBadges['logbook'] ?? 0) > 0)
                      <span class="gh-nav-badge">{{ $fmtBadge((int) $sbBadges['logbook']) }}</span>
                    @endif
                  </a>

                  <a href="{{ route('bimbingan.index') }}"
                     class="nav-link-academic {{ request()->routeIs('bimbingan.*') ? 'active' : '' }}"
                     title="Janji Bimbingan">
                    <i class="bi bi-calendar-check text-center" style="width: 18px;"></i>
                    <span class="text-truncate">Janji Bimbingan</span>
                    @if (($sbBadges['bimbingan'] ?? 0) > 0)
                      <span class="gh-nav-badge">{{ $fmtBadge((int) $sbBadges['bimbingan']) }}</span>
                    @endif
                  </a>
                @endif

                @php
                  $ujianMenuLabel = auth()->user()->isDosen() ? 'Seminar & Sidang TA' : 'Seminar & Ujian TA';
                @endphp
                <a href="{{ route('ujian.index') }}"
                   class="nav-link-academic {{ request()->routeIs('ujian.*') ? 'active' : '' }}"
                   title="{{ $ujianMenuLabel }}">
                  <i class="bi bi-mortarboard text-center" style="width: 18px;"></i>
                  <span class="text-truncate">{{ $ujianMenuLabel }}</span>
                  @if (($sbBadges['ujian'] ?? 0) > 0)
                    <span class="gh-nav-badge">{{ $fmtBadge((int) $sbBadges['ujian']) }}</span>
                  @endif
                </a>
              @endif
            </div>

            @if (auth()->check() && auth()->user()->isKoordinator())
              <div class="gh-nav-divider"></div>
              <div class="gh-sidebar-section-label">Kelola Koordinator</div>
              <div class="d-flex flex-column gap-1">
                <a href="{{ route('koordinator.rekap-proposal') }}"
                   class="nav-link-academic {{ request()->routeIs('koordinator.rekap-proposal') ? 'active' : '' }}"
                   title="Rekap Proposal Topik">
                  <i class="bi bi-file-earmark-check text-center" style="width: 18px;"></i>
                  <span class="text-truncate">Rekap Proposal Topik</span>
                </a>
              </div>
            @endif

            <div class="gh-nav-divider"></div>
            <div class="gh-sidebar-section-label">Repositori</div>
            <div class="d-flex flex-column gap-1">
              <a href="{{ route('arsip.index') }}"
                 class="nav-link-academic {{ request()->routeIs('arsip.*') ? 'active' : '' }}"
                 title="Pustaka Arsip TA">
                <i class="bi bi-archive text-center" style="width: 18px;"></i>
                <span class="text-truncate">Pustaka Arsip TA</span>
                @if (($sbBadges['arsip'] ?? 0) > 0)
                  <span class="gh-nav-badge">{{ $fmtBadge((int) $sbBadges['arsip']) }}</span>
                @endif
              </a>
            </div>
          </nav>
        </div>

        <!-- Sidebar Footer: Kartu Akun Pengguna -->
        <div class="px-3 pb-3 pt-2 flex-shrink-0">
          @auth
            <div class="gh-sidebar-section-label px-1 mb-1.5">Akun</div>
            <div class="gh-account-card">
              <div class="rounded-circle bg-dark text-white d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0 lh-1"
                   style="width: 34px; height: 34px; font-size: 11.5px;">
                {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
              </div>
              <div class="min-w-0 flex-grow-1 lh-sm">
                <div class="fw-semibold text-dark text-truncate" style="font-size: 12.5px;" title="{{ auth()->user()->name }}">
                  {{ auth()->user()->name }}
                </div>
                <div class="text-secondary text-truncate" style="font-size: 11px;">
                  {{ $roleLabel }}
                </div>
              </div>
              <form action="{{ route('logout') }}" method="POST" class="d-inline-flex mb-0 flex-shrink-0">
                @csrf
                <button type="submit"
                        class="btn btn-sm btn-outline-danger d-inline-flex align-items-center justify-content-center p-0 rounded-2"
                        title="Keluar dari akun"
                        aria-label="Keluar dari akun"
                        style="width: 30px; height: 30px;">
                  <i class="bi bi-box-arrow-right" style="font-size: 0.85rem;"></i>
                </button>
              </form>
            </div>
          @else
            <div class="text-center py-1">
              <span class="text-secondary d-block" style="font-size: 11px;">
                LogBookTA &middot; FITE IT Del
              </span>
            </div>
          @endauth
        </div>
      </div>
    </aside>

    <!-- ================================================================= -->
    <!-- MAIN CONTENT & TOP HEADER                                         -->
    <!-- ================================================================= -->
    <div class="flex-grow-1 d-flex flex-column h-100 overflow-hidden gh-main-panel"
         :class="{ 'has-sidebar': sidebarOpen }"
         style="min-width: 0;">
      
      <!-- Top Header 56px -->
      <header class="gh-glass-header px-3 px-md-4 d-flex align-items-center justify-content-between flex-shrink-0" style="height: 56px;">
        
        <!-- Left: Hamburger Toggle Button (shown when sidebar collapsed) + Breadcrumb -->
        <div class="d-flex align-items-center gap-2.5 min-w-0">
          <button type="button"
                  x-show="!sidebarOpen"
                  x-cloak
                  @click="toggleSidebar(true)"
                  class="gh-icon-btn flex-shrink-0"
                  title="Buka menu navigasi"
                  aria-label="Buka menu navigasi">
            <i class="bi bi-list fs-5"></i>
          </button>

          <a href="{{ route('dashboard') }}"
             x-show="!sidebarOpen"
             x-cloak
             class="flex-shrink-0"
             style="line-height: 0;"
             title="Dashboard TA FITE IT Del">
            <img src="{{ asset('images/logo-del.png') }}" alt="Logo Institut Teknologi Del" class="object-contain" style="width: 26px; height: 26px;">
          </a>

          <!-- Breadcrumb Bootstrap Sederhana -->
          <nav aria-label="breadcrumb" class="min-w-0">
            <ol class="breadcrumb mb-0 text-xs flex-nowrap" style="font-size: 12.5px;">
              <li class="breadcrumb-item text-nowrap"><a href="{{ route('dashboard') }}" class="text-secondary text-decoration-none">TA FITE</a></li>
              <li class="breadcrumb-item active text-dark fw-semibold text-truncate" aria-current="page">@yield('breadcrumb', 'Workspace')</li>
            </ol>
          </nav>
        </div>

        <!-- Right Quick Actions -->
        <div class="d-flex align-items-center gap-3">
          
          <!-- Lonceng Notifikasi In-App -->
          <div class="position-relative" @click.away="notifDropdownOpen = false">
            <button type="button"
                    @click="notifDropdownOpen = !notifDropdownOpen"
                    class="btn btn-light p-0 rounded-circle position-relative"
                    style="width: 34px; height: 34px;"
                    title="Pemberitahuan">
              <i class="bi bi-bell fs-6"></i>
              <span class="position-absolute top-0 end-0 translate-middle p-1 bg-primary border border-light rounded-circle" style="margin-top: 6px; margin-right: -2px;">
                <span class="visually-hidden">Notifikasi</span>
              </span>
            </button>

            <!-- Dropdown Notifikasi -->
            <div x-show="notifDropdownOpen" x-cloak
                 class="position-absolute end-0 mt-2 bg-white border rounded shadow p-3 z-3 text-xs" style="width: 320px; font-size: 12px;">
              <div class="d-flex align-items-center justify-content-between pb-2 border-bottom mb-2">
                <span class="fw-bold text-dark">Pemberitahuan Sistem</span>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle text-[10px]">Aktif</span>
              </div>
              <div class="d-flex flex-column gap-2" style="max-height: 240px; overflow-y: auto;">
                <div class="p-2 rounded bg-light border">
                  <p class="fw-semibold text-dark mb-0.5">Catatan Evaluasi Logbook</p>
                  <p class="text-secondary mb-0" style="font-size: 11px;">Dosen pembimbing telah memperbarui catatan asistensi.</p>
                </div>
                <div class="p-2 rounded bg-light border">
                  <p class="fw-semibold text-dark mb-0.5">Verifikasi Berkas Ujian TA</p>
                  <p class="text-secondary mb-0" style="font-size: 11px;">Koordinator TA melakukan validasi persyaratan naskah.</p>
                </div>
                <div class="p-2 rounded bg-light border">
                  <p class="fw-semibold text-dark mb-0.5">Jadwal & Ruangan Ujian</p>
                  <p class="text-secondary mb-0" style="font-size: 11px;">BAAK mengalokasikan ruang sidang dan tautan daring.</p>
                </div>
              </div>
            </div>
          </div>

          <!-- User Block Topbar (Compact, only shown when sidebar collapsed) -->
          @auth
            <div x-show="!sidebarOpen" x-cloak>
              <div class="d-flex align-items-center gap-2 border-start ps-3" style="border-color: #e9ecef !important;">
                <div class="rounded-circle bg-dark text-white d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0 lh-1"
                     title="{{ auth()->user()->name }} ({{ $roleLabel }})"
                     style="width: 32px; height: 32px; font-size: 11px;">
                  {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                </div>
                <form action="{{ route('logout') }}" method="POST" class="d-inline-flex align-items-center mb-0">
                  @csrf
                  <button type="submit" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center justify-content-center p-0 rounded-2" title="Keluar dari akun" style="width: 32px; height: 32px;">
                    <i class="bi bi-box-arrow-right fs-6"></i>
                  </button>
                </form>
              </div>
            </div>
          @else
            <a href="{{ route('login') }}" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1.5">
              <i class="bi bi-box-arrow-in-right"></i>
              <span>Masuk Akun</span>
            </a>
          @endauth

        </div>

      </header>

      <!-- Main Canvas View (Generous Acme-style breathing room) -->
      <main class="flex-grow-1 overflow-y-auto main-workspace-canvas w-100 mx-auto" style="max-width: 1200px;">
        @yield('content')
      </main>

    </div>

  </div>

  <!-- Bootstrap 5.3 JS Bundle -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

  @stack('scripts')
</body>
</html>
