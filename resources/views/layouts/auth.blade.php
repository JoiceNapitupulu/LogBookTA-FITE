<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'Sign In') — ATLAS · Academic Thesis Logbook & Archive System</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

  <!-- Google Fonts: Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Bootstrap 5.3 CSS & Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

  @vite(['resources/css/app.css', 'resources/js/app.js'])

  <style>
    [x-cloak] { display: none !important; }

    * { box-sizing: border-box; }
    p { margin-bottom: 0; }
    a { text-decoration: none; }

    body {
      font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
      background-color: #F3F5F8;
      color: #1F2937;
      margin: 0;
      -webkit-font-smoothing: antialiased;
    }

    .atlas-glass-canvas {
      position: relative;
      min-height: 100vh;
      width: 100%;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 2rem 1.25rem;
      overflow: hidden;
      background:
        radial-gradient(circle at 18% 18%, rgba(47, 107, 255, 0.14) 0%, transparent 45%),
        radial-gradient(circle at 84% 80%, rgba(47, 107, 255, 0.10) 0%, transparent 44%),
        radial-gradient(circle at 75% 15%, rgba(91, 107, 127, 0.10) 0%, transparent 40%),
        #F3F5F8;
    }

    .atlas-dot-grid {
      position: absolute;
      inset: 0;
      pointer-events: none;
      background-image: radial-gradient(rgba(31, 41, 55, 0.08) 1px, transparent 1px);
      background-size: 28px 28px;
      mask-image: radial-gradient(circle at center, rgba(0, 0, 0, 0.55) 0%, transparent 78%);
      -webkit-mask-image: radial-gradient(circle at center, rgba(0, 0, 0, 0.55) 0%, transparent 78%);
    }

    .atlas-orb {
      position: absolute;
      border-radius: 999px;
      filter: blur(56px);
      pointer-events: none;
      will-change: transform;
    }

    .atlas-orb-primary {
      width: 340px;
      height: 340px;
      top: -90px;
      left: calc(50% - 340px);
      background: rgba(47, 107, 255, 0.22);
    }

    .atlas-orb-secondary {
      width: 300px;
      height: 300px;
      bottom: -80px;
      right: calc(50% - 330px);
      background: rgba(147, 197, 253, 0.34);
    }

    .atlas-glass-card {
      position: relative;
      z-index: 1;
      width: 100%;
      max-width: 440px;
      border-radius: 28px;
      padding: 2.25rem 2rem 2rem;
      background: linear-gradient(155deg, rgba(255, 255, 255, 0.78) 0%, rgba(255, 255, 255, 0.56) 100%);
      backdrop-filter: blur(28px) saturate(185%);
      -webkit-backdrop-filter: blur(28px) saturate(185%);
      border: 1px solid rgba(255, 255, 255, 0.85);
      box-shadow:
        0 24px 60px -24px rgba(31, 41, 55, 0.16),
        0 4px 16px -4px rgba(47, 107, 255, 0.08),
        inset 0 1px 0 rgba(255, 255, 255, 0.95),
        inset 0 -1px 0 rgba(255, 255, 255, 0.35);
    }

    @media (min-width: 576px) {
      .atlas-glass-card {
        padding: 2.5rem 2.35rem 2.25rem;
      }
    }

    .atlas-glass-alert {
      border-radius: 14px;
      padding: 0.75rem 0.9rem;
      font-size: 0.8125rem;
      line-height: 1.45;
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
    }

    .atlas-glass-alert-danger {
      background: rgba(254, 242, 242, 0.82);
      border: 1px solid rgba(239, 68, 68, 0.25);
      color: #B91C1C;
    }

    .atlas-glass-alert-info {
      background: rgba(239, 246, 255, 0.85);
      border: 1px solid rgba(47, 107, 255, 0.22);
      color: #1D4ED8;
    }

    .atlas-label {
      display: block;
      font-size: 0.8125rem;
      font-weight: 600;
      color: #1F2937;
      margin-bottom: 0.45rem;
      letter-spacing: -0.01em;
    }

    .atlas-input-wrap {
      position: relative;
      display: flex;
      align-items: center;
    }

    .atlas-input-icon {
      position: absolute;
      left: 1rem;
      color: #5B6B7F;
      font-size: 0.95rem;
      pointer-events: none;
      transition: color 0.15s ease;
    }

    .atlas-glass-input {
      width: 100%;
      height: 46px;
      padding: 0 1rem 0 2.7rem;
      border-radius: 14px;
      font-size: 0.875rem;
      color: #1F2937;
      background: rgba(255, 255, 255, 0.68);
      border: 1px solid rgba(31, 41, 55, 0.11);
      box-shadow: inset 0 1px 2px rgba(31, 41, 55, 0.04);
      outline: none;
      transition: background-color 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
    }

    .atlas-glass-input::placeholder {
      color: #8A98AA;
    }

    .atlas-glass-input:hover {
      background: rgba(255, 255, 255, 0.82);
      border-color: rgba(31, 41, 55, 0.2);
    }

    .atlas-glass-input:focus {
      background: rgba(255, 255, 255, 0.95);
      border-color: #2F6BFF;
      box-shadow: 0 0 0 4px rgba(47, 107, 255, 0.14), inset 0 1px 2px rgba(47, 107, 255, 0.03);
    }

    .atlas-input-wrap:focus-within .atlas-input-icon {
      color: #2F6BFF;
    }

    .atlas-eye-btn {
      position: absolute;
      right: 0.65rem;
      width: 32px;
      height: 32px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border: 0;
      background: transparent;
      border-radius: 10px;
      color: #5B6B7F;
      cursor: pointer;
      transition: background-color 0.15s ease, color 0.15s ease;
    }

    .atlas-eye-btn:hover {
      background: rgba(31, 41, 55, 0.06);
      color: #1F2937;
    }

    .atlas-glass-btn {
      width: 100%;
      height: 46px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
      border: 1px solid rgba(255, 255, 255, 0.24);
      border-radius: 14px;
      font-size: 0.9rem;
      font-weight: 600;
      letter-spacing: -0.01em;
      color: #FFFFFF;
      background: linear-gradient(180deg, #3B76FF 0%, #2F6BFF 100%);
      box-shadow:
        0 12px 28px -10px rgba(47, 107, 255, 0.6),
        inset 0 1px 0 rgba(255, 255, 255, 0.35);
      cursor: pointer;
      transition: transform 0.15s ease, box-shadow 0.18s ease, filter 0.18s ease;
    }

    .atlas-glass-btn:hover {
      filter: brightness(1.03);
      box-shadow:
        0 16px 32px -10px rgba(47, 107, 255, 0.68),
        inset 0 1px 0 rgba(255, 255, 255, 0.42);
      transform: translateY(-1px);
    }

    .atlas-glass-btn:active {
      transform: translateY(0);
    }

    .atlas-help-panel {
      margin-top: 0.75rem;
      padding: 0.7rem 0.85rem;
      border-radius: 12px;
      font-size: 0.78rem;
      line-height: 1.5;
      color: #5B6B7F;
      background: rgba(255, 255, 255, 0.6);
      border: 1px solid rgba(31, 41, 55, 0.08);
    }

    .atlas-glass-pill {
      position: relative;
      z-index: 1;
      margin-top: 1.5rem;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      padding: 0.45rem 0.9rem;
      border-radius: 999px;
      font-size: 0.75rem;
      font-weight: 500;
      color: #5B6B7F;
      background: rgba(255, 255, 255, 0.62);
      backdrop-filter: blur(18px);
      -webkit-backdrop-filter: blur(18px);
      border: 1px solid rgba(255, 255, 255, 0.82);
      box-shadow: 0 8px 24px -12px rgba(31, 41, 55, 0.14);
    }
  </style>
</head>
<body class="antialiased overflow-x-hidden">
  @yield('content')
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
