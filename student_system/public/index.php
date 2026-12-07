<?php
$apiBase = getenv('SCHOLARHUB_API_URL') ?: 'http://127.0.0.1:8000';
$apiBaseJson = json_encode(
    rtrim($apiBase, '/'),
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#6f1014">
  <title>ScholarHub | EVSU Scholarship Portal</title>
  <style>
    :root {
      color-scheme: light;
      --maroon: #7a1116;
      --maroon-dark: #580b0f;
      --maroon-soft: #fdf2f2;
      --gold: #d9a426;
      --gold-soft: #fef8e7;
      --ink: #1d1b1b;
      --ink-2: #464040;
      --muted: #6f6767;
      --bg: #f6f4f1;
      --surface: #ffffff;
      --line: #e7e2dc;
      --line-strong: #d5cdc4;
      --success: #166534;
      --success-bg: #dcfce7;
      --warn: #854d0e;
      --warn-bg: #fef3c7;
      --info: #1d4ed8;
      --info-bg: #dbeafe;
      --danger: #991b1b;
      --danger-bg: #fee2e2;
      --radius-sm: 10px;
      --radius-md: 16px;
      --radius-lg: 24px;
      --shadow-sm: 0 4px 14px rgba(38, 18, 18, 0.045);
      --shadow-md: 0 18px 48px rgba(42, 16, 16, 0.09);
    }

    * { box-sizing: border-box; }

    body {
      margin: 0;
      color: var(--ink);
      background: var(--bg);
      font: 15px/1.55 "Inter", ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
      -webkit-font-smoothing: antialiased;
    }

    button, input, select, textarea { font: inherit; }
    button { cursor: pointer; }
    [hidden] { display: none !important; }

    /* Topbar */
    .topbar {
      position: sticky;
      top: 0;
      z-index: 20;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      padding: 14px max(4vw, 20px);
      color: #fff;
      background: linear-gradient(95deg, var(--maroon-dark), var(--maroon));
      border-bottom: 3px solid var(--gold);
      box-shadow: 0 6px 24px rgba(88, 11, 15, 0.18);
    }

    .brand {
      display: flex;
      align-items: center;
      gap: 12px;
      font-weight: 800;
      font-size: 17px;
      letter-spacing: -0.02em;
    }

    .brand-mark {
      display: grid;
      place-items: center;
      width: 40px;
      height: 40px;
      border-radius: 12px;
      color: var(--maroon-dark);
      background: linear-gradient(135deg, #f3ce67, var(--gold));
      font-weight: 900;
      font-size: 18px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.18);
    }

    .brand small {
      display: block;
      color: #f4d8d9;
      font-size: 11px;
      font-weight: 500;
      letter-spacing: 0.07em;
      text-transform: uppercase;
    }

    .top-user {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .user-pill {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 6px 12px;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.12);
      border: 1px solid rgba(255, 255, 255, 0.18);
      font-size: 13px;
      color: #fff;
    }

    .role-badge {
      padding: 2px 8px;
      border-radius: 999px;
      background: var(--gold);
      color: var(--maroon-dark);
      font-size: 10px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.06em;
    }

    /* Buttons */
    .button {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 11px 16px;
      border: 1px solid transparent;
      border-radius: var(--radius-sm);
      color: #fff;
      background: var(--maroon);
      font-weight: 650;
      font-size: 14px;
      transition: transform 0.14s ease, background 0.14s ease, box-shadow 0.14s ease, opacity 0.14s ease;
    }

    .button:hover:not(:disabled) {
      transform: translateY(-1px);
      background: var(--maroon-dark);
      box-shadow: 0 6px 16px rgba(122, 17, 22, 0.22);
    }

    .button:disabled {
      opacity: 0.55;
      cursor: not-allowed;
      transform: none;
    }

    .button.secondary {
      border-color: var(--line-strong);
      color: var(--ink);
      background: var(--surface);
    }

    .button.secondary:hover:not(:disabled) {
      background: #f8f5f1;
      box-shadow: none;
    }

    .button.ghost-light {
      border-color: rgba(255, 255, 255, 0.35);
      background: rgba(255, 255, 255, 0.08);
      color: #fff;
    }

    .button.ghost-light:hover:not(:disabled) {
      background: rgba(255, 255, 255, 0.18);
      box-shadow: none;
    }

    .button.small {
      padding: 7px 12px;
      font-size: 13px;
    }

    .button.wide { width: 100%; }

    /* Page Container */
    .page {
      width: min(1240px, calc(100% - 36px));
      margin: 30px auto 72px;
    }

    .eyebrow {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      color: var(--maroon);
      font-size: 11px;
      font-weight: 800;
      letter-spacing: 0.12em;
      text-transform: uppercase;
    }

    .subtle { color: var(--muted); }

    /* Auth Screen */
    .auth-layout {
      display: grid;
      grid-template-columns: 1.05fr 460px;
      min-height: 640px;
      overflow: hidden;
      border-radius: var(--radius-lg);
      background: var(--surface);
      border: 1px solid var(--line);
      box-shadow: var(--shadow-md);
    }

    .auth-intro {
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      padding: clamp(32px, 5vw, 64px);
      color: #fff;
      background:
        radial-gradient(circle at 86% 16%, rgba(217, 164, 38, 0.28), transparent 36%),
        radial-gradient(circle at 12% 88%, rgba(255, 255, 255, 0.08), transparent 34%),
        linear-gradient(145deg, #4b090c 0%, #7a1116 58%, #981b21 100%);
    }

    .auth-intro .eyebrow { color: #f6d57a; }

    .auth-intro h1 {
      margin: 16px 0 14px;
      font-size: clamp(34px, 4.4vw, 52px);
      line-height: 1.06;
      letter-spacing: -0.04em;
    }

    .auth-intro p {
      max-width: 470px;
      color: #f2dada;
      font-size: 16px;
      margin: 0;
    }

    .auth-highlights {
      display: grid;
      gap: 12px;
      margin: 28px 0;
    }

    .highlight-item {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      padding: 13px 15px;
      border-radius: 14px;
      background: rgba(255, 255, 255, 0.09);
      border: 1px solid rgba(255, 255, 255, 0.14);
      font-size: 13.5px;
      color: #fceeee;
    }

    .highlight-dot {
      flex: 0 0 auto;
      width: 26px;
      height: 26px;
      border-radius: 8px;
      display: grid;
      place-items: center;
      background: rgba(217, 164, 38, 0.24);
      color: #f8d878;
      font-weight: 800;
      font-size: 12px;
    }

    .intro-foot {
      font-size: 12.5px;
      color: #e4c4c6;
      border-top: 1px solid rgba(255, 255, 255, 0.15);
      padding-top: 16px;
    }

    .auth-card {
      display: flex;
      flex-direction: column;
      justify-content: center;
      padding: clamp(28px, 4vw, 44px);
    }

    .auth-card h2 {
      margin: 6px 0 4px;
      font-size: 26px;
      letter-spacing: -0.03em;
    }

    .segmented {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 6px;
      padding: 5px;
      margin: 18px 0 12px;
      border-radius: 12px;
      background: #f1ede8;
      border: 1px solid var(--line);
    }

    .segmented button {
      padding: 9px 12px;
      border: 0;
      border-radius: 8px;
      color: var(--muted);
      background: transparent;
      font-weight: 700;
      font-size: 13.5px;
      transition: all 0.15s ease;
    }

    .segmented button.active {
      color: var(--maroon);
      background: var(--surface);
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
    }

    .mode-links {
      display: flex;
      gap: 16px;
      margin: 6px 0 14px;
      border-bottom: 1px solid var(--line);
    }

    .mode-links button {
      padding: 8px 2px;
      border: 0;
      border-bottom: 2px solid transparent;
      background: none;
      color: var(--muted);
      font-weight: 700;
      font-size: 13.5px;
    }

    .mode-links button.active {
      color: var(--maroon);
      border-bottom-color: var(--maroon);
    }

    /* Form Controls */
    .field {
      display: grid;
      gap: 6px;
      margin: 12px 0;
    }

    .field label {
      display: flex;
      align-items: center;
      justify-content: space-between;
      color: var(--ink-2);
      font-size: 12.5px;
      font-weight: 700;
    }

    .field label small {
      color: var(--muted);
      font-weight: 500;
      font-size: 11.5px;
    }

    input, select, textarea {
      width: 100%;
      min-height: 43px;
      padding: 10px 13px;
      border: 1px solid var(--line-strong);
      border-radius: var(--radius-sm);
      outline: none;
      color: var(--ink);
      background: #fff;
      transition: border-color 0.15s, box-shadow 0.15s;
    }

    input:focus, select:focus, textarea:focus {
      border-color: var(--maroon);
      box-shadow: 0 0 0 3px rgba(122, 17, 22, 0.12);
    }

    input.invalid {
      border-color: var(--danger);
      background: #fff9f9;
    }

    textarea {
      min-height: 92px;
      resize: vertical;
    }

    .otp-input {
      font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
      font-size: 18px;
      font-weight: 700;
      letter-spacing: 0.35em;
      text-align: center;
    }

    .field-error {
      color: var(--danger);
      font-size: 12px;
      font-weight: 600;
    }

    .hint-box {
      display: flex;
      align-items: flex-start;
      gap: 9px;
      margin-top: 12px;
      padding: 11px 13px;
      border-radius: var(--radius-sm);
      background: var(--gold-soft);
      border: 1px solid #f2dfa4;
      color: #6b4e0b;
      font-size: 12.5px;
    }

    .setup-card {
      margin-top: 14px;
      padding: 18px;
      border: 1px solid var(--line-strong);
      border-radius: var(--radius-md);
      background: #fbf9f6;
      text-align: center;
    }

    .setup-card img {
      display: block;
      width: 168px;
      height: 168px;
      margin: 12px auto;
      padding: 8px;
      background: #fff;
      border: 1px solid var(--line);
      border-radius: 12px;
    }

    .secret-box {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      margin: 10px 0 14px;
      padding: 8px 10px;
      border-radius: 8px;
      background: #fff;
      border: 1px dashed var(--line-strong);
      font-family: ui-monospace, monospace;
      font-size: 12px;
      word-break: break-all;
      text-align: left;
    }

    /* Dashboard Header & Tabs */
    .dashboard-head {
      display: flex;
      align-items: flex-end;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 16px;
      margin-bottom: 20px;
    }

    .dashboard-head h1 {
      margin: 4px 0 2px;
      font-size: clamp(26px, 3.6vw, 38px);
      letter-spacing: -0.04em;
      line-height: 1.1;
    }

    .nav-tabs {
      display: flex;
      gap: 6px;
      margin-bottom: 22px;
      border-bottom: 1px solid var(--line-strong);
    }

    .nav-tabs button {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 11px 16px;
      border: 0;
      border-bottom: 3px solid transparent;
      color: var(--muted);
      background: transparent;
      font-weight: 700;
      font-size: 14px;
    }

    .nav-tabs button.active {
      color: var(--maroon);
      border-bottom-color: var(--maroon);
    }

    .tab-count {
      padding: 1px 7px;
      border-radius: 999px;
      background: #ece7e1;
      color: var(--ink-2);
      font-size: 11px;
      font-weight: 800;
    }

    .nav-tabs button.active .tab-count {
      background: var(--maroon-soft);
      color: var(--maroon);
    }

    /* Panels & Stat Strip */
    .panel {
      padding: 24px;
      border: 1px solid var(--line);
      border-radius: var(--radius-md);
      background: var(--surface);
      box-shadow: var(--shadow-sm);
    }

    .panel-head {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 12px;
      margin-bottom: 16px;
    }

    .panel h2, .panel h3 {
      margin: 3px 0 0;
      letter-spacing: -0.03em;
    }

    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
      gap: 14px;
      margin-bottom: 22px;
    }

    .stat-card {
      padding: 16px 18px;
      border-radius: var(--radius-md);
      background: var(--surface);
      border: 1px solid var(--line);
      box-shadow: var(--shadow-sm);
    }

    .stat-label {
      color: var(--muted);
      font-size: 12px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.06em;
    }

    .stat-value {
      margin-top: 6px;
      font-size: 28px;
      font-weight: 800;
      letter-spacing: -0.03em;
      color: var(--ink);
    }

    .stat-card.accent {
      border-left: 4px solid var(--maroon);
    }

    .stat-card.gold {
      border-left: 4px solid var(--gold);
    }

    .stat-card.success {
      border-left: 4px solid var(--success);
    }

    /* Client Scholarships Catalog Strip */
    .catalog-section {
      margin-bottom: 22px;
    }

    .catalog-controls {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
    }

    .filter-pills {
      display: inline-flex;
      gap: 6px;
      padding: 4px;
      border-radius: 10px;
      background: #f1ede8;
    }

    .filter-pills button {
      padding: 6px 12px;
      border: 0;
      border-radius: 7px;
      background: transparent;
      color: var(--muted);
      font-size: 12.5px;
      font-weight: 700;
    }

    .filter-pills button.active {
      background: #fff;
      color: var(--maroon);
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
    }

    .catalog-search {
      width: 240px;
      min-height: 36px;
      padding: 6px 12px;
      font-size: 13.5px;
    }

    .scholarship-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(255px, 1fr));
      gap: 12px;
    }

    .scholarship-card {
      position: relative;
      display: flex;
      flex-direction: column;
      gap: 8px;
      padding: 16px;
      border: 1.5px solid var(--line);
      border-radius: 14px;
      background: #fff;
      text-align: left;
      color: var(--ink);
      transition: transform 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
    }

    .scholarship-card:hover {
      transform: translateY(-2px);
      border-color: #c78b8e;
      box-shadow: 0 10px 24px rgba(122, 17, 22, 0.08);
    }

    .scholarship-card.active {
      border-color: var(--maroon);
      background: var(--maroon-soft);
      box-shadow: 0 10px 26px rgba(122, 17, 22, 0.12);
    }

    .card-top-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
    }

    .category-pill {
      font-size: 11px;
      font-weight: 750;
      color: var(--maroon);
      background: #f5e6e7;
      padding: 3px 8px;
      border-radius: 999px;
    }

    .rec-pill {
      font-size: 10.5px;
      font-weight: 800;
      color: #7c5605;
      background: #fdeaa8;
      padding: 3px 8px;
      border-radius: 999px;
      text-transform: uppercase;
      letter-spacing: 0.04em;
    }

    .scholarship-card h3 {
      margin: 2px 0 0;
      font-size: 15.5px;
      line-height: 1.25;
    }

    .card-meta {
      margin-top: auto;
      padding-top: 8px;
      border-top: 1px dashed var(--line);
      display: flex;
      align-items: center;
      justify-content: space-between;
      font-size: 12px;
      color: var(--muted);
    }

    .card-grant {
      font-weight: 800;
      color: var(--ink);
    }

    /* Split Application Workspace (Left Form, Right Requirements) */
    .application-layout {
      display: grid;
      grid-template-columns: minmax(0, 1.12fr) minmax(320px, 0.88fr);
      gap: 20px;
      align-items: start;
    }

    .selected-banner {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      padding: 13px 15px;
      margin: 14px 0 18px;
      border-radius: 12px;
      background: var(--maroon-soft);
      border: 1px solid #ecc6c8;
    }

    .selected-banner strong {
      display: block;
      color: var(--maroon-dark);
      font-size: 14.5px;
    }

    .selected-banner span {
      font-size: 12.5px;
      color: var(--ink-2);
    }

    .form-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 0 14px;
    }

    .field.full { grid-column: 1 / -1; }

    .sticky-panel {
      position: sticky;
      top: 88px;
    }

    .detail-box {
      padding: 20px;
      border-radius: 14px;
      background: #faf7f3;
      border: 1px solid var(--line);
    }

    .detail-box h2 {
      margin: 8px 0 4px;
      font-size: 22px;
      line-height: 1.2;
    }

    .scholarship-meta {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      margin: 14px 0;
    }

    .chip {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 5px 10px;
      border-radius: 999px;
      background: #efe6dc;
      color: var(--ink-2);
      font-size: 12px;
      font-weight: 700;
    }

    .chip.gold {
      background: #fdeaa8;
      color: #6b4b06;
    }

    .req-list {
      list-style: none;
      padding: 0;
      margin: 12px 0 0;
      display: grid;
      gap: 8px;
    }

    .req-item {
      display: flex;
      align-items: flex-start;
      gap: 10px;
      padding: 10px 12px;
      border-radius: 10px;
      background: #fff;
      border: 1px solid var(--line);
      font-size: 13.5px;
      color: var(--ink-2);
    }

    .req-item input[type="checkbox"] {
      width: 17px;
      height: 17px;
      min-height: 17px;
      margin-top: 2px;
      accent-color: var(--maroon);
      flex: 0 0 auto;
    }

    .req-item.checked span {
      text-decoration: line-through;
      color: var(--muted);
    }

    /* Status Badges & Application Cards */
    .status {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 5px 10px;
      border-radius: 999px;
      font-size: 11.5px;
      font-weight: 800;
      white-space: nowrap;
      color: var(--warn);
      background: var(--warn-bg);
    }

    .status.under-review { color: var(--info); background: var(--info-bg); }
    .status.approved { color: var(--success); background: var(--success-bg); }
    .status.rejected { color: var(--danger); background: var(--danger-bg); }

    .application-list {
      display: grid;
      gap: 12px;
    }

    .application-card {
      display: grid;
      gap: 10px;
      padding: 18px;
      border: 1px solid var(--line);
      border-radius: 14px;
      background: #fff;
    }

    .application-card-top {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 14px;
    }

    .application-card h3 { margin: 0 0 4px; font-size: 16.5px; }
    .application-card p { margin: 0; font-size: 13px; color: var(--muted); }

    .remarks-box {
      padding: 11px 14px;
      border-radius: 10px;
      background: #faf7f3;
      border-left: 3px solid var(--maroon);
      font-size: 13px;
      color: var(--ink-2);
    }

    /* Admin Layout */
    .admin-grid {
      display: grid;
      grid-template-columns: minmax(0, 1.28fr) minmax(330px, 0.78fr);
      gap: 20px;
      align-items: start;
    }

    .toolbar {
      display: flex;
      flex-wrap: wrap;
      gap: 9px;
      margin-bottom: 16px;
    }

    .toolbar input[type="search"] { flex: 1 1 210px; }
    .toolbar select { width: auto; min-width: 145px; }

    .table-wrap {
      overflow-x: auto;
      border: 1px solid var(--line);
      border-radius: 12px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      font-size: 13.5px;
    }

    th, td {
      padding: 12px 13px;
      border-bottom: 1px solid var(--line);
      text-align: left;
      vertical-align: top;
    }

    th {
      background: #faf7f3;
      color: var(--muted);
      font-size: 11px;
      font-weight: 800;
      letter-spacing: 0.08em;
      text-transform: uppercase;
    }

    tbody tr {
      cursor: pointer;
      transition: background 0.12s;
    }

    tbody tr:last-child td { border-bottom: 0; }
    tbody tr:hover { background: #fbf8f4; }
    tbody tr.selected-row { background: var(--maroon-soft); }

    .cell-primary { font-weight: 700; color: var(--ink); }
    .cell-sub { font-size: 12px; color: var(--muted); margin-top: 2px; }

    .applicant-profile {
      display: grid;
      gap: 10px;
      padding: 15px;
      margin-bottom: 16px;
      border-radius: 12px;
      background: #faf7f3;
      border: 1px solid var(--line);
      font-size: 13px;
    }

    .profile-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px 12px;
    }

    .profile-kv span {
      display: block;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: var(--muted);
    }

    .profile-kv strong {
      color: var(--ink);
      font-size: 13px;
      word-break: break-word;
    }

    .template-bar {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      margin: 10px 0 4px;
    }

    .template-chip {
      padding: 5px 10px;
      border: 1px solid var(--line-strong);
      border-radius: 999px;
      background: #fff;
      color: var(--ink-2);
      font-size: 11.5px;
      font-weight: 700;
    }

    .template-chip:hover {
      border-color: var(--maroon);
      color: var(--maroon);
      background: var(--maroon-soft);
    }

    .notification-list {
      display: grid;
      gap: 10px;
    }

    .notification-row {
      padding: 16px;
      border: 1px solid var(--line);
      border-radius: 12px;
      background: #fff;
    }

    .notification-top {
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 8px;
      margin-bottom: 6px;
    }

    .notification-row p {
      margin: 4px 0 0;
      color: var(--ink-2);
      font-size: 13.5px;
    }

    .empty {
      padding: 36px 18px;
      color: var(--muted);
      text-align: center;
      font-size: 14px;
    }

    /* Toast */
    #toast {
      position: fixed;
      right: 22px;
      bottom: 22px;
      z-index: 50;
      max-width: min(440px, calc(100% - 40px));
      padding: 14px 18px;
      border-radius: 12px;
      color: #fff;
      background: #1f2937;
      border-left: 4px solid var(--gold);
      box-shadow: 0 16px 40px rgba(0, 0, 0, 0.22);
      font-size: 14px;
      font-weight: 500;
    }

    #toast.error {
      background: var(--danger);
      border-left-color: #fca5a5;
    }

    #toast.success {
      background: #14532d;
      border-left-color: #86efac;
    }

    @media (max-width: 960px) {
      .auth-layout { grid-template-columns: 1fr; }
      .auth-intro { min-height: auto; }
      .application-layout, .admin-grid { grid-template-columns: 1fr; }
      .sticky-panel { position: static; }
    }

    @media (max-width: 600px) {
      .page { width: calc(100% - 24px); margin-top: 18px; }
      .topbar { padding: 12px 14px; }
      .user-pill .user-email-text { display: none; }
      .panel { padding: 18px; }
      .form-grid, .profile-grid { grid-template-columns: 1fr; }
      .field.full { grid-column: auto; }
      .catalog-search { width: 100%; }
    }
  </style>
  <style>
    .hub-wrap{max-width:1240px;margin:32px auto;padding:0 20px}
    .hub-card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:22px;box-shadow:var(--shadow-sm);margin-bottom:20px}
    .hub-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px}
    .hub-split{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(300px,.9fr);gap:20px;align-items:start}
    .hub-row{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
    .hub-tabs{display:flex;gap:8px;overflow:auto;margin:18px 0}
    .hub-tabs button{border:1px solid var(--line);border-radius:999px;background:#fff;padding:9px 14px;color:var(--ink);white-space:nowrap}
    .hub-tabs button.active{background:var(--maroon);border-color:var(--maroon);color:#fff}
    .hub-field{display:grid;gap:5px;margin:12px 0}
    .hub-field label{font-size:13px;font-weight:700}
    .hub-field input,.hub-field select,.hub-field textarea{width:100%;padding:10px 12px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;color:var(--ink)}
    .hub-field textarea{min-height:90px;resize:vertical}
    .hub-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 14px}
    .hub-form-grid .wide{grid-column:1/-1}
    .hub-muted{color:var(--muted);font-size:13px}
    .hub-list{display:grid;gap:12px}
    .hub-item{border:1px solid var(--line);border-radius:12px;padding:16px;background:#fff}
    .hub-item h3{margin:4px 0}
    .hub-chip{display:inline-block;border-radius:999px;background:var(--maroon-soft);color:var(--maroon);padding:4px 9px;font-size:12px;font-weight:700;margin:3px}
    .hub-chip.gold{background:var(--gold-soft);color:#765609}
    .hub-checklist{padding-left:20px}
    .hub-checklist li{margin:7px 0}
    .hub-table{width:100%;border-collapse:collapse;min-width:650px}
    .hub-table th,.hub-table td{text-align:left;padding:10px;border-bottom:1px solid var(--line);vertical-align:top}
    .hub-scroll{overflow:auto}
    .hub-actions{display:flex;gap:8px;flex-wrap:wrap}
    .hub-error{color:var(--danger);font-size:13px}
    .hub-success{color:var(--success);font-size:13px}
    .hub-notice{border-radius:10px;background:var(--info-bg);padding:12px;margin:12px 0}
    .hub-empty{padding:24px;text-align:center;color:var(--muted)}
    .hub-inline{display:flex;gap:8px;align-items:center}
    #hub-toast{position:fixed;right:20px;bottom:20px;z-index:99;max-width:min(420px,calc(100vw - 40px));padding:14px 18px;border-radius:12px;background:#222;color:#fff;box-shadow:var(--shadow-md)}
    #hub-toast.error{background:var(--danger)} #hub-toast.success{background:var(--success)}
    .hub-profile-gate{border-left:4px solid var(--gold)}
    .hub-selected{border-color:var(--maroon);box-shadow:0 0 0 2px rgba(122,17,22,.12)}
    .hub-secret{word-break:break-all;font-family:monospace;background:#f7f5f2;padding:8px;border-radius:8px}
    @media(max-width:850px){.hub-split{grid-template-columns:1fr}}
    @media(max-width:560px){.hub-form-grid{grid-template-columns:1fr}.hub-form-grid .wide{grid-column:auto}.hub-wrap{padding:0 12px;margin-top:18px}.hub-card{padding:16px}}
  </style>
</head>
<body>
  <header class="topbar">
    <div class="brand">
      <div class="brand-mark" aria-hidden="true">E</div>
      <div>
        ScholarHub
        <small>Eastern Visayas State University</small>
      </div>
    </div>
    <div id="top-user" class="top-user" hidden>
      <div class="user-pill">
        <span id="user-role-badge" class="role-badge">Student</span>
        <span id="user-label" class="user-email-text"></span>
      </div>
      <button class="button ghost-light small" id="logout-button" type="button">Sign out</button>
    </div>
  </header>

  <main class="hub-wrap" id="hub-app">
    <section class="hub-card" id="hub-auth">
      <div class="hub-split">
        <div>
          <div class="eyebrow">EVSU Office of Student Affairs &amp; Scholarships</div>
          <h1>Scholarship opportunities, all in one place.</h1>
          <p class="hub-muted">Students sign in with a verified @evsu.edu.ph Google account. Administrators can manage scholarship programs, review submissions, and send notifications.</p>
        </div>
        <div>
          <div class="hub-tabs" aria-label="Choose sign-in type">
            <button type="button" class="active" data-hub-auth="student">Student sign-in</button>
            <button type="button" data-hub-auth="admin">Admin sign-in</button>
          </div>
          <div id="hub-student-login">
            <p class="hub-muted">Use your verified EVSU Google account. Personal Google passwords are never requested by ScholarHub.</p>
            <div id="google-signin"></div>
            <div id="hub-totp-challenge" hidden>
              <div class="hub-field"><label for="hub-login-totp">Authenticator code</label><input id="hub-login-totp" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="6-digit code"></div>
              <button class="button" type="button" id="hub-totp-submit">Verify and continue</button>
            </div>
            <div id="hub-password-login">
              <p class="hub-muted"><strong>Or sign in with EVSU account</strong></p>
              <form id="hub-student-password-form">
                <div class="hub-field"><label for="hub-student-email">EVSU email</label><input id="hub-student-email" type="email" required autocomplete="username" placeholder="juan.delacruz@evsu.edu.ph"></div>
                <div class="hub-field"><label for="hub-student-password">Password</label><input id="hub-student-password" type="password" required autocomplete="current-password"></div>
                <div class="hub-field"><label for="hub-student-otp">Google Authenticator code</label><input id="hub-student-otp" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" placeholder="6-digit code" required></div>
                <button class="button" type="submit">Sign in as student</button>
              </form>
              <button class="button secondary" type="button" id="hub-student-register-toggle">Create student account</button>
              <form id="hub-student-register-form" hidden>
                <div class="hub-field"><label for="hub-register-name">Full name</label><input id="hub-register-name" type="text" required minlength="2"></div>
                <div class="hub-field"><label for="hub-register-email">EVSU email</label><input id="hub-register-email" type="email" required autocomplete="email" placeholder="juan.delacruz@evsu.edu.ph"></div>
                <div class="hub-field"><label for="hub-register-password">Password</label><input id="hub-register-password" type="password" required minlength="6" autocomplete="new-password"></div>
                <button class="button" type="submit">Create account and set up authenticator</button>
              </form>
              <div id="hub-register-setup" hidden>
                <p class="hub-muted">Scan this QR code in Google Authenticator, then use the 6-digit code to sign in.</p>
                <img id="hub-register-qr" alt="Google Authenticator QR code" width="180" height="180">
                <p class="hub-secret" id="hub-register-secret"></p>
              </div>
            </div>
          </div>
          <form id="hub-admin-login" hidden>
            <div class="hub-field"><label for="hub-admin-email">Administrator email</label><input id="hub-admin-email" type="email" required autocomplete="username"></div>
            <div class="hub-field"><label for="hub-admin-password">Password</label><input id="hub-admin-password" type="password" required autocomplete="current-password"></div>
            <button class="button" type="submit">Sign in as administrator</button>
          </form>
          <p id="hub-auth-error" class="hub-error" role="alert"></p>
        </div>
      </div>
    </section>

    <section id="hub-student" hidden>
      <div class="hub-row">
        <div><div class="eyebrow">Student dashboard</div><h1>Welcome, <span id="hub-student-name"></span></h1><p class="hub-muted" id="hub-student-email"></p></div>
        <button class="button secondary" type="button" data-hub-logout>Sign out</button>
      </div>
      <div id="hub-profile-gate" class="hub-card hub-profile-gate" hidden>
        <h2>Complete your student profile first</h2><p class="hub-muted">Your verified EVSU email is used for application updates. Enter accurate academic details; administrators verify eligibility.</p>
      </div>
      <nav class="hub-tabs" aria-label="Student sections">
        <button class="active" type="button" data-student-tab="scholarships">Scholarships</button>
        <button type="button" data-student-tab="applications">My applications</button>
        <button type="button" data-student-tab="notifications">Notifications <span id="hub-unread-count"></span></button>
        <button type="button" data-student-tab="profile">My profile &amp; security</button>
      </nav>
      <section id="hub-student-scholarships">
        <div class="hub-card">
          <div class="hub-row"><div><h2>Available scholarships</h2><p class="hub-muted">Select a program to see its benefits, qualifications, and requirements.</p></div><input id="hub-scholarship-search" type="search" placeholder="Search opportunities"></div>
          <div id="hub-scholarship-list" class="hub-grid"></div>
        </div>
        <div class="hub-split" id="hub-application-workspace" hidden>
          <form id="hub-application-form" class="hub-card">
            <div class="eyebrow">Application</div><h2 id="hub-application-title">Apply</h2>
            <p class="hub-muted">Profile information is included automatically. Your application email is your verified EVSU account.</p>
            <div class="hub-field"><label for="hub-income">Household income (optional)</label><select id="hub-income"><option>Prefer not to say</option><option>Below PHP 150,000 / year</option><option>PHP 150,000 - 300,000 / year</option><option>PHP 300,001 - 400,000 / year</option><option>Above PHP 400,000 / year</option></select></div>
            <div class="hub-field"><label for="hub-notes">Additional information (optional)</label><textarea id="hub-notes" maxlength="5000"></textarea></div>
            <div class="hub-field"><label for="hub-documents">Supporting documents (PDF, JPG, PNG; up to 5 files, 10 MB each)</label><input id="hub-documents" type="file" accept=".pdf,.jpg,.jpeg,.png" multiple></div>
            <button class="button" id="hub-application-submit" type="submit">Submit application</button>
          </form>
          <aside class="hub-card" id="hub-scholarship-detail"><div class="hub-empty">Choose a scholarship to view details.</div></aside>
        </div>
      </section>
      <section id="hub-student-applications" hidden><div class="hub-card"><div class="hub-row"><div><h2>Application tracking</h2><p class="hub-muted">Review application status and administrator remarks.</p></div><button class="button secondary" type="button" id="hub-refresh-applications">Refresh</button></div><div id="hub-my-applications" class="hub-list"></div></div></section>
      <section id="hub-student-notifications" hidden><div class="hub-card"><div class="hub-row"><h2>Notifications</h2><button class="button secondary" type="button" id="hub-refresh-client-notifications">Refresh</button></div><div id="hub-client-notifications" class="hub-list"></div></div></section>
      <section id="hub-student-profile" hidden>
        <div class="hub-card"><h2>Student profile</h2><form id="hub-profile-form" class="hub-form-grid">
          <div class="hub-field"><label for="profile-name">Full name</label><input id="profile-name" required minlength="2"></div>
          <div class="hub-field"><label for="profile-id">EVSU student ID</label><input id="profile-id" required></div>
          <div class="hub-field"><label for="profile-program">Program / course</label><input id="profile-program" required></div>
          <div class="hub-field"><label for="profile-year">Year level (1-5)</label><input id="profile-year" type="number" min="1" max="5" required></div>
          <div class="hub-field"><label for="profile-section">Section</label><input id="profile-section" required></div>
          <div class="hub-field"><label for="profile-gwa">GWA (1.00-5.00)</label><input id="profile-gwa" type="number" min="1" max="5" step="0.01" required></div>
          <div class="hub-field"><label for="profile-phone">Contact number</label><input id="profile-phone" type="tel" required></div>
          <div class="hub-field"><label>Verified notification email</label><input id="profile-email" readonly></div>
          <div class="wide"><button class="button" type="submit">Save profile</button></div>
        </form></div>
        <div class="hub-card"><h2>Optional Google Authenticator</h2><p class="hub-muted">Add an extra verification step to your ScholarHub sign-in.</p><div class="hub-actions"><button class="button secondary" id="hub-totp-setup" type="button">Set up authenticator</button><button class="button secondary" id="hub-totp-disable" type="button">Disable authenticator</button></div><div id="hub-totp-setup-area" hidden><img id="hub-totp-qr" alt="Authenticator setup QR code" width="180" height="180"><p class="hub-secret" id="hub-totp-secret"></p><div class="hub-inline"><input id="hub-totp-enable-code" inputmode="numeric" maxlength="6" placeholder="6-digit code"><button class="button" id="hub-totp-enable" type="button">Enable</button></div></div><div id="hub-totp-disable-area" hidden><div class="hub-inline"><input id="hub-totp-disable-code" inputmode="numeric" maxlength="6" placeholder="6-digit code"><button class="button" id="hub-totp-disable-confirm" type="button">Confirm disable</button></div></div></div>
      </section>
    </section>

    <section id="hub-admin" hidden>
      <div class="hub-row"><div><div class="eyebrow">Administrator console</div><h1>Scholarship management</h1><p class="hub-muted" id="hub-admin-email"></p></div><button class="button secondary" type="button" data-hub-logout>Sign out</button></div>
      <div class="hub-grid" id="hub-admin-stats"></div>
      <nav class="hub-tabs" aria-label="Admin sections">
        <button class="active" data-admin-tab="applications" type="button">Applications</button><button data-admin-tab="scholarships" type="button">Scholarships</button><button data-admin-tab="students" type="button">Students &amp; announcements</button><button data-admin-tab="delivery" type="button">Notification log</button>
      </nav>
      <section id="hub-admin-applications"><div class="hub-split">
        <div class="hub-card"><div class="hub-row"><h2>Application log</h2><button class="button secondary" id="hub-admin-refresh" type="button">Refresh</button></div><div class="hub-inline"><input id="hub-admin-search" type="search" placeholder="Search applications"><select id="hub-admin-filter"><option>All</option><option>Pending</option><option>Under Review</option><option>Approved</option><option>Rejected</option></select></div><div class="hub-scroll"><table class="hub-table"><thead><tr><th>Applicant</th><th>Program</th><th>Scholarship</th><th>Status</th></tr></thead><tbody id="hub-admin-application-rows"></tbody></table></div></div>
        <div class="hub-card"><h2>Review selected application</h2><div id="hub-review-empty" class="hub-empty">Select an application to review.</div><div id="hub-review-area" hidden><div id="hub-review-profile"></div><form id="hub-review-form"><div class="hub-field"><label for="hub-review-status">Status</label><select id="hub-review-status"><option>Pending</option><option>Under Review</option><option>Approved</option><option>Rejected</option></select></div><div class="hub-field"><label for="hub-review-subject">Email subject (optional)</label><input id="hub-review-subject" maxlength="200"></div><div class="hub-field"><label for="hub-review-message">Message to applicant</label><textarea id="hub-review-message" required minlength="5"></textarea></div><button class="button" type="submit">Save review and notify by email</button></form></div></div>
      </div></section>
      <section id="hub-admin-scholarships" hidden><div class="hub-split">
        <div class="hub-card"><h2 id="hub-scholarship-form-heading">Create scholarship</h2><form id="hub-admin-scholarship-form" class="hub-form-grid">
          <input type="hidden" id="admin-scholarship-id">
          <div class="hub-field"><label for="admin-scholarship-title">Title</label><input id="admin-scholarship-title" required></div><div class="hub-field"><label for="admin-scholarship-provider">Provider</label><input id="admin-scholarship-provider" required></div>
          <div class="hub-field"><label for="admin-scholarship-category">Category</label><input id="admin-scholarship-category" value="Academic"></div><div class="hub-field"><label for="admin-scholarship-amount">Grant / benefit amount</label><input id="admin-scholarship-amount" required></div>
          <div class="hub-field wide"><label for="admin-scholarship-link">Official opportunity / application link (optional)</label><input id="admin-scholarship-link" type="url" maxlength="2048" placeholder="https://example.org/scholarship/apply"><span class="hub-muted">Students can open this link from the scholarship details.</span></div>
          <div class="hub-field"><label for="admin-scholarship-deadline">Deadline</label><input id="admin-scholarship-deadline" type="date" required></div><div class="hub-field"><label for="admin-scholarship-slots">Slots</label><input id="admin-scholarship-slots" type="number" min="1" value="50" required></div>
          <div class="hub-field wide"><label for="admin-scholarship-description">Description</label><textarea id="admin-scholarship-description" required></textarea></div><div class="hub-field wide"><label for="admin-scholarship-benefits">Benefits</label><textarea id="admin-scholarship-benefits"></textarea></div>
          <div class="hub-field wide"><label for="admin-scholarship-qualifications">Qualifications</label><textarea id="admin-scholarship-qualifications"></textarea></div><div class="hub-field wide"><label for="admin-scholarship-requirements">Requirements (one per line)</label><textarea id="admin-scholarship-requirements" required></textarea></div>
          <label class="hub-field wide"><span><input id="admin-scholarship-recommended" type="checkbox"> Mark as recommended</span></label>
          <div class="hub-field wide" id="hub-scholarship-recipients-field"><label for="hub-scholarship-recipients">Notify selected students (optional, creation only)</label><select id="hub-scholarship-recipients" multiple size="4"></select></div>
          <div class="hub-actions wide"><button class="button" type="submit">Save scholarship</button><button class="button secondary" type="button" id="hub-scholarship-cancel-edit">Cancel edit</button></div>
        </form></div><div class="hub-card"><div class="hub-row"><h2>Scholarship programs</h2><button class="button secondary" id="hub-admin-scholarships-refresh" type="button">Refresh</button></div><div id="hub-admin-scholarship-list" class="hub-list"></div></div>
      </div></section>
      <section id="hub-admin-students" hidden><div class="hub-split">
        <div class="hub-card"><div class="hub-row"><h2>Student accounts</h2><input id="hub-student-search" type="search" placeholder="Search students"></div><div id="hub-admin-student-list" class="hub-list"></div></div>
        <div class="hub-card"><h2>Send announcement</h2><p class="hub-muted">Choose recipients manually. Students receive an in-app notification and email attempt.</p><form id="hub-announcement-form"><div class="hub-field"><label for="hub-announcement-recipients">Recipients</label><select id="hub-announcement-recipients" multiple size="8" required></select></div><div class="hub-field"><label for="hub-announcement-scholarship">Related scholarship (optional)</label><select id="hub-announcement-scholarship"><option value="">None</option></select></div><div class="hub-field"><label for="hub-announcement-subject">Subject</label><input id="hub-announcement-subject" required minlength="3"></div><div class="hub-field"><label for="hub-announcement-message">Message</label><textarea id="hub-announcement-message" required minlength="5"></textarea></div><button class="button" type="submit">Send announcement</button></form></div>
      </div></section>
      <section id="hub-admin-delivery" hidden><div class="hub-card"><div class="hub-row"><h2>Email delivery history</h2><button class="button secondary" id="hub-delivery-refresh" type="button">Refresh</button></div><div id="hub-delivery-list" class="hub-list"></div></div></section>
    </section>
  </main>
  <div id="hub-toast" role="status" aria-live="polite" hidden></div>

  <main class="page" hidden aria-hidden="true">
    <!-- AUTHENTICATION PORTAL (CLIENT + ADMIN) -->
    <section id="auth-screen" class="auth-layout">
      <div class="auth-intro">
        <div>
          <div class="eyebrow">EVSU Office of Student Affairs &amp; Scholarships</div>
          <h1>Apply smarter. Track every opportunity.</h1>
          <p>Discover recommended and available scholarships, check exact requirements before applying, and receive direct updates in your EVSU inbox.</p>
          <div class="auth-highlights">
            <div class="highlight-item">
              <div class="highlight-dot">1</div>
              <div><strong>EVSU Account + Google Authenticator:</strong> Protected student login using your official <code>@evsu.edu.ph</code> email and 6-digit TOTP code.</div>
            </div>
            <div class="highlight-item">
              <div class="highlight-dot">2</div>
              <div><strong>Side-by-Side Application View:</strong> Fill out your information on the left while reviewing scholarship requirements on the right.</div>
            </div>
            <div class="highlight-item">
              <div class="highlight-dot">3</div>
              <div><strong>Application Updates:</strong> Administrators review logs and send status notifications to your verified EVSU email.</div>
            </div>
          </div>
        </div>
        <div class="intro-foot">ScholarHub Portal &middot; Eastern Visayas State University</div>
      </div>

      <div class="auth-card">
        <div class="eyebrow" id="portal-eyebrow">Student Portal</div>
        <h2 id="auth-title">Student Sign In</h2>
        <p class="subtle" id="auth-subtitle">Sign in using your EVSU email and Google Authenticator code.</p>

        <div class="segmented" role="tablist" aria-label="Select portal">
          <button type="button" class="active" data-role="client" role="tab" aria-selected="true">Student Login</button>
          <button type="button" data-role="admin" role="tab" aria-selected="false">Admin Login</button>
        </div>

        <div class="mode-links" id="mode-switch">
          <button type="button" class="active" data-mode="login">Sign in</button>
          <button type="button" data-mode="register">Create student account</button>
        </div>

        <form id="login-form" novalidate>
          <div class="field">
            <label for="login-email" id="login-email-label">EVSU email <small>@evsu.edu.ph required</small></label>
            <input id="login-email" type="email" autocomplete="username" placeholder="juan.delacruz@evsu.edu.ph" required>
            <span id="login-email-error" class="field-error" hidden></span>
          </div>
          <div class="field">
            <label for="login-password">Password</label>
            <input id="login-password" type="password" autocomplete="current-password" placeholder="Enter your password" required>
          </div>
          <div class="field" id="otp-field">
            <label for="login-otp">Google Authenticator code <small>6 digits</small></label>
            <input id="login-otp" class="otp-input" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6" placeholder="000000">
            <span id="login-otp-error" class="field-error" hidden></span>
          </div>
          <button class="button wide" id="login-submit" type="submit">Sign in</button>
          <div class="hint-box" id="login-hint">
            <span>Open <strong>Google Authenticator</strong> on your phone and enter the current 6-digit code linked to your EVSU email.</span>
          </div>
        </form>

        <form id="register-form" hidden novalidate>
          <div class="field">
            <label for="register-name">Full name</label>
            <input id="register-name" autocomplete="name" minlength="2" maxlength="120" placeholder="Juan Dela Cruz" required>
          </div>
          <div class="field">
            <label for="register-email">EVSU email <small>@evsu.edu.ph only</small></label>
            <input id="register-email" type="email" autocomplete="email" placeholder="juan.delacruz@evsu.edu.ph" required>
            <span id="register-email-error" class="field-error" hidden></span>
          </div>
          <div class="field">
            <label for="register-password">Password <small>Min. 6 characters</small></label>
            <input id="register-password" type="password" minlength="6" autocomplete="new-password" placeholder="Create a strong password" required>
          </div>
          <button class="button wide" id="register-submit" type="submit">Register &amp; Set Up Authenticator</button>
          <div class="hint-box">
            <span>After registering, scan the generated QR code using <strong>Google Authenticator</strong> to activate two-factor sign-in.</span>
          </div>
        </form>

        <div id="setup-card" class="setup-card" hidden>
          <div class="eyebrow">Step 2 of 2</div>
          <h3 style="margin: 4px 0 6px;">Link Google Authenticator</h3>
          <p class="subtle" style="margin: 0; font-size: 13px;">Scan this QR code in Google Authenticator, or enter the setup key manually.</p>
          <img id="setup-qr" alt="Google Authenticator QR code">
          <div class="secret-box">
            <span id="setup-secret"></span>
            <button type="button" class="button secondary small" id="copy-secret-btn">Copy</button>
          </div>
          <button type="button" class="button wide" id="setup-done">I scanned it &mdash; Continue to Sign In</button>
        </div>
      </div>
    </section>

    <!-- CLIENT (STUDENT) DASHBOARD -->
    <section id="client-screen" hidden>
      <div class="dashboard-head">
        <div>
          <div class="eyebrow">Student Scholarship Dashboard</div>
          <h1>Scholarships &amp; Applications</h1>
          <div class="subtle">Select a recommended or available scholarship below to view requirements and submit your application.</div>
        </div>
      </div>

      <div class="stats-grid" id="client-stats">
        <div class="stat-card accent">
          <div class="stat-label">Available Scholarships</div>
          <div class="stat-value" id="stat-client-available">0</div>
        </div>
        <div class="stat-card gold">
          <div class="stat-label">Recommended for You</div>
          <div class="stat-value" id="stat-client-recommended">0</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">My Applications</div>
          <div class="stat-value" id="stat-client-submitted">0</div>
        </div>
        <div class="stat-card success">
          <div class="stat-label">Approved</div>
          <div class="stat-value" id="stat-client-approved">0</div>
        </div>
      </div>

      <nav class="nav-tabs" aria-label="Student dashboard sections">
        <button type="button" class="active" data-client-tab="browse">
          Scholarships &amp; Apply <span class="tab-count" id="tab-count-scholarships">0</span>
        </button>
        <button type="button" data-client-tab="applications">
          My Applications <span class="tab-count" id="tab-count-my-apps">0</span>
        </button>
      </nav>

      <section id="client-browse">
        <!-- Available & Recommended Scholarships Selector -->
        <div class="panel catalog-section">
          <div class="panel-head">
            <div>
              <div class="eyebrow">Step 1 &middot; Choose an Opportunity</div>
              <h2>Recommended &amp; Available Scholarships</h2>
            </div>
            <div class="catalog-controls">
              <div class="filter-pills" role="group" aria-label="Filter scholarships">
                <button type="button" class="active" data-scholarship-filter="all">All</button>
                <button type="button" data-scholarship-filter="recommended">Recommended</button>
              </div>
              <input id="scholarship-search" class="catalog-search" type="search" placeholder="Search scholarships...">
            </div>
          </div>
          <div id="scholarship-catalog" class="scholarship-grid" aria-label="Available scholarships">
            <div class="empty">Loading scholarships&hellip;</div>
          </div>
        </div>

        <!-- Split View: Left = Fill-up Information, Right = Scholarship Requirements -->
        <div class="application-layout" id="scholarship-workspace" hidden>
          <form id="application-form" class="panel">
            <div class="eyebrow">Step 2 &middot; Fill-Up Information</div>
            <h2>Applicant Information Form</h2>
            <p class="subtle" style="margin: 4px 0 0;">Complete all required fields accurately. Email updates and review notifications will be sent to your email below.</p>

            <div class="selected-banner" id="selected-scholarship-banner">
              <div>
                <strong id="banner-scholarship-title">Select a scholarship above</strong>
                <span id="banner-scholarship-sub">Click any available scholarship card to load its requirements on the right.</span>
              </div>
              <span class="chip gold" id="banner-scholarship-grant" hidden></span>
            </div>

            <input id="application-scholarship-id" type="hidden">

            <div class="form-grid">
              <div class="field full">
                <label for="application-name">Full name <small>As shown on EVSU ID</small></label>
                <input id="application-name" maxlength="120" required>
              </div>
              <div class="field">
                <label for="application-student-id">EVSU Student ID</label>
                <input id="application-student-id" placeholder="e.g. 2023-10452" maxlength="50" required>
              </div>
              <div class="field">
                <label for="application-email">EVSU notification email <small>Verified account address</small></label>
                <input id="application-email" type="email" autocomplete="email" readonly required>
              </div>
              <div class="field full">
                <label for="application-course">Course &amp; year level</label>
                <input id="application-course" placeholder="e.g. BSIT - 3rd Year" maxlength="100" required>
              </div>
              <div class="field">
                <label for="application-gwa">General Weighted Average (GWA)</label>
                <input id="application-gwa" placeholder="e.g. 1.50" maxlength="20" required>
              </div>
              <div class="field">
                <label for="application-contact">Mobile / Contact number</label>
                <input id="application-contact" type="tel" placeholder="e.g. 09171234567" minlength="7" maxlength="30" required>
              </div>
              <div class="field full">
                <label for="application-income">Annual household income bracket</label>
                <select id="application-income">
                  <option>Below PHP 150,000 / year</option>
                  <option>PHP 150,000 - 300,000 / year</option>
                  <option>PHP 300,001 - 400,000 / year</option>
                  <option>Above PHP 400,000 / year</option>
                  <option>Prefer not to say</option>
                </select>
              </div>
              <div class="field full">
                <label for="application-notes">Additional information / Supporting notes</label>
                <textarea id="application-notes" placeholder="Mention academic honors, extracurriculars, or any notes for the scholarship committee."></textarea>
              </div>
            </div>

            <button class="button wide" id="application-submit" type="submit" disabled>Submit Scholarship Application</button>
          </form>

          <aside class="panel sticky-panel" aria-live="polite">
            <div class="eyebrow">Scholarship Requirements</div>
            <h2>Selected Program Details</h2>
            <p class="subtle" style="margin: 4px 0 16px;">Check off each requirement as you prepare your documents.</p>
            <div id="scholarship-detail">
              <div class="empty">Click a scholarship card above to view its requirements.</div>
            </div>
          </aside>
        </div>
      </section>

      <section id="client-applications" hidden>
        <div class="panel">
          <div class="panel-head">
            <div>
              <div class="eyebrow">Submission Tracker</div>
              <h2>My Applications</h2>
            </div>
            <button type="button" class="button secondary small" id="client-apps-refresh">Refresh</button>
          </div>
          <div id="my-applications" class="application-list">
            <div class="empty">Loading your applications&hellip;</div>
          </div>
        </div>
      </section>
    </section>

    <!-- ADMIN DASHBOARD -->
    <section id="admin-screen" hidden>
      <div class="dashboard-head">
        <div>
          <div class="eyebrow">Administrator Console</div>
          <h1>Scholarship Review &amp; Client Logs</h1>
          <div class="subtle">Inspect client submissions, update review decisions, and dispatch email notifications.</div>
        </div>
      </div>

      <div class="stats-grid" id="admin-stats">
        <div class="stat-card accent">
          <div class="stat-label">Total Logged</div>
          <div class="stat-value" id="stat-admin-total">0</div>
        </div>
        <div class="stat-card gold">
          <div class="stat-label">Pending</div>
          <div class="stat-value" id="stat-admin-pending">0</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Under Review</div>
          <div class="stat-value" id="stat-admin-review">0</div>
        </div>
        <div class="stat-card success">
          <div class="stat-label">Approved</div>
          <div class="stat-value" id="stat-admin-approved">0</div>
        </div>
      </div>

      <nav class="nav-tabs" aria-label="Administrator dashboard sections">
        <button type="button" class="active" data-admin-tab="applications">
          Client Application Log <span class="tab-count" id="tab-count-admin-apps">0</span>
        </button>
        <button type="button" data-admin-tab="notifications">
          Email Notification Log <span class="tab-count" id="tab-count-admin-notifs">0</span>
        </button>
      </nav>

      <section id="admin-applications">
        <div class="admin-grid">
          <div class="panel">
            <div class="panel-head">
              <div>
                <div class="eyebrow">Client Information Log</div>
                <h2>Submitted Applications</h2>
              </div>
              <div style="display: flex; gap: 8px;">
                <button type="button" class="button secondary small" id="admin-export-csv">Export CSV</button>
                <button type="button" class="button small" id="admin-refresh">Refresh</button>
              </div>
            </div>

            <div class="toolbar">
              <input id="admin-search" type="search" placeholder="Search client name, EVSU email, or student ID...">
              <select id="admin-status" aria-label="Filter by status">
                <option value="All">All Statuses</option>
                <option value="Pending">Pending</option>
                <option value="Under Review">Under Review</option>
                <option value="Approved">Approved</option>
                <option value="Rejected">Rejected</option>
              </select>
            </div>

            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Client / Student</th>
                    <th>Academic Info</th>
                    <th>Scholarship</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody id="admin-rows"></tbody>
              </table>
            </div>
            <div class="empty" id="admin-empty" hidden>No client applications match your current filters.</div>
          </div>

          <div class="panel sticky-panel" id="review-panel">
            <div class="eyebrow">Review &amp; Email Dispatch</div>
            <h2>Client Details &amp; Notification</h2>
            <p class="subtle">Gmail delivery uses the API's SMTP settings. Without them, the review is saved and the notification appears in the log, but no email is sent.</p>
            <div id="review-empty" class="empty">Select any row from the client application log to inspect details and send an email notification.</div>

            <div id="review-content" hidden>
              <div id="review-profile" class="applicant-profile"></div>

              <form id="review-form">
                <div class="field">
                  <label for="review-status">Application decision</label>
                  <select id="review-status">
                    <option value="Pending">Pending</option>
                    <option value="Under Review">Under Review</option>
                    <option value="Approved">Approved</option>
                    <option value="Rejected">Rejected</option>
                  </select>
                </div>

                <div>
                  <span style="font-size: 11.5px; font-weight: 700; color: var(--muted);">Quick email templates:</span>
                  <div class="template-bar">
                    <button type="button" class="template-chip" data-template="approved">Approval</button>
                    <button type="button" class="template-chip" data-template="review">Under Review</button>
                    <button type="button" class="template-chip" data-template="docs">Request Docs</button>
                    <button type="button" class="template-chip" data-template="rejected">Not Selected</button>
                  </div>
                </div>

                <div class="field">
                  <label for="review-subject">Email subject <small>Optional</small></label>
                  <input id="review-subject" maxlength="200" placeholder="e.g. EVSU Scholarship Application Update">
                </div>

                <div class="field">
                  <label for="review-message">Email notification message</label>
                  <textarea id="review-message" minlength="5" placeholder="Write the notification message to send to the student's email..." required></textarea>
                </div>

                <button class="button wide" id="review-submit" type="submit">Save Review &amp; Send Email Notification</button>
              </form>
            </div>
          </div>
        </div>
      </section>

      <section id="admin-notifications" hidden>
        <div class="panel">
          <div class="panel-head">
            <div>
              <div class="eyebrow">Outbound Email Log</div>
              <h2>Notification History</h2>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
              <input id="notif-search" class="catalog-search" type="search" placeholder="Search recipient or subject...">
              <button type="button" class="button secondary small" id="notif-refresh">Refresh</button>
            </div>
          </div>
          <div id="notifications-list" class="notification-list">
            <div class="empty">Loading notification history&hellip;</div>
          </div>
        </div>
      </section>
    </section>
  </main>

  <div id="toast" role="status" aria-live="polite" hidden></div>

  <script type="text/plain" id="legacy-dashboard-script">
    const API_BASE = <?= $apiBaseJson ?>;
    const $ = (id) => document.getElementById(id);

    const state = {
      role: "client",
      mode: "login",
      token: localStorage.getItem("scholarhub_token") || "",
      user: JSON.parse(localStorage.getItem("scholarhub_user") || "null"),
      scholarships: [],
      scholarshipFilter: "all",
      selectedScholarship: null,
      myApplications: [],
      applications: [],
      selectedApplication: null,
      notifications: [],
      toastTimer: null,
      searchTimer: null
    };

    function isEvsuEmail(email) {
      return /^[^\s@]+@evsu\.edu\.ph$/i.test(String(email || "").trim());
    }

    function setButtonBusy(button, busy, busyLabel, defaultLabel) {
      if (!button) return;
      button.disabled = busy;
      button.textContent = busy ? busyLabel : defaultLabel;
    }

    async function api(path, options = {}) {
      const headers = { ...(options.headers || {}) };
      if (state.token) headers.Authorization = `Bearer ${state.token}`;
      if (options.body) headers["Content-Type"] = "application/json";

      let response;
      try {
        response = await fetch(`${API_BASE}${path}`, { ...options, headers });
      } catch (error) {
        if (error instanceof TypeError) {
          throw new Error(`Cannot reach the ScholarHub API at ${API_BASE}. Start the FastAPI server and try again.`);
        }
        throw error;
      }
      const contentType = response.headers.get("content-type") || "";
      const data = response.status === 204
        ? null
        : (contentType.includes("application/json") ? await response.json() : await response.text());

      if (response.status === 401 && state.token && !path.includes("/api/auth/")) {
        clearSession();
        showAuth();
        throw new Error("Your session expired. Please sign in again.");
      }

      if (!response.ok) {
        const detail = data && typeof data === "object" ? data.detail : null;
        throw new Error(detail || `Request failed (${response.status}).`);
      }
      return data;
    }

    function clearSession() {
      state.token = "";
      state.user = null;
      localStorage.removeItem("scholarhub_token");
      localStorage.removeItem("scholarhub_user");
    }

    function notify(message, type = "info") {
      const toast = $("toast");
      toast.textContent = message;
      toast.classList.remove("error", "success");
      if (type === true || type === "error") toast.classList.add("error");
      if (type === "success") toast.classList.add("success");
      toast.hidden = false;
      clearTimeout(state.toastTimer);
      state.toastTimer = setTimeout(() => { toast.hidden = true; }, 4500);
    }

    function clearInlineErrors() {
      ["login-email-error", "login-otp-error", "register-email-error"].forEach((id) => {
        $(id).hidden = true;
        $(id).textContent = "";
      });
      ["login-email", "login-otp", "register-email"].forEach((id) => $(id).classList.remove("invalid"));
    }

    function showFieldError(inputId, errorId, message) {
      $(inputId).classList.add("invalid");
      $(errorId).textContent = message;
      $(errorId).hidden = false;
    }

    function setRole(role) {
      state.role = role;
      clearInlineErrors();
      document.querySelectorAll("[data-role]").forEach((btn) => {
        const active = btn.dataset.role === role;
        btn.classList.toggle("active", active);
        btn.setAttribute("aria-selected", String(active));
      });

      const isAdmin = role === "admin";
      $("mode-switch").hidden = isAdmin;
      $("otp-field").hidden = isAdmin;
      $("login-otp").required = !isAdmin;
      $("portal-eyebrow").textContent = isAdmin ? "Administrator Portal" : "Student Portal";
      $("login-email-label").innerHTML = isAdmin
        ? "Administrator email"
        : 'EVSU email <small>@evsu.edu.ph required</small>';
      $("login-email").placeholder = isAdmin ? "admin@evsu.edu.ph" : "juan.delacruz@evsu.edu.ph";
      $("login-hint").innerHTML = isAdmin
        ? "<span>Sign in with your authorized <strong>ScholarHub administrator</strong> credentials to access client logs and email notifications.</span>"
        : "<span>Open <strong>Google Authenticator</strong> on your phone and enter the current 6-digit code linked to your EVSU email.</span>";

      if (isAdmin) {
        setMode("login");
      } else {
        setMode(state.mode);
      }
    }

    function setMode(mode) {
      state.mode = mode;
      clearInlineErrors();
      const isAdmin = state.role === "admin";
      $("login-form").hidden = mode !== "login";
      $("register-form").hidden = mode !== "register";
      $("setup-card").hidden = true;

      if (isAdmin) {
        $("auth-title").textContent = "Administrator Sign In";
        $("auth-subtitle").textContent = "Access the scholarship review desk and client application logs.";
      } else if (mode === "login") {
        $("auth-title").textContent = "Student Sign In";
        $("auth-subtitle").textContent = "Use your official EVSU email and Google Authenticator code.";
      } else {
        $("auth-title").textContent = "Create Student Account";
        $("auth-subtitle").textContent = "Register with your @evsu.edu.ph email and pair Google Authenticator.";
      }

      document.querySelectorAll("[data-mode]").forEach((btn) => {
        btn.classList.toggle("active", btn.dataset.mode === mode);
      });
    }

    function showAuth() {
      $("auth-screen").hidden = false;
      $("client-screen").hidden = true;
      $("admin-screen").hidden = true;
      $("top-user").hidden = true;
    }

    function showDashboard() {
      $("auth-screen").hidden = true;
      $("top-user").hidden = false;
      $("user-label").textContent = `${state.user.full_name} · ${state.user.email}`;
      $("user-role-badge").textContent = state.user.role === "admin" ? "Admin" : "Student";

      if (state.user.role === "admin") {
        $("client-screen").hidden = true;
        $("admin-screen").hidden = false;
        loadAdminApplications().catch((err) => notify(err.message, "error"));
        loadNotifications().catch((err) => notify(err.message, "error"));
      } else {
        $("admin-screen").hidden = true;
        $("client-screen").hidden = false;
        $("application-name").value = state.user.full_name || "";
        $("application-email").value = state.user.email || "";
        loadScholarships().catch((err) => notify(err.message, "error"));
        loadMyApplications().catch((err) => notify(err.message, "error"));
      }
    }

    function statusClass(status) {
      return String(status || "Pending").toLowerCase().replace(/\s+/g, "-");
    }

    function makeStatus(status) {
      const badge = document.createElement("span");
      badge.className = `status ${statusClass(status)}`;
      badge.textContent = status;
      return badge;
    }

    /* ---------------- CLIENT SCHOLARSHIPS ---------------- */
    async function loadScholarships() {
      state.scholarships = await api("/api/scholarships");
      $("stat-client-available").textContent = state.scholarships.length;
      $("stat-client-recommended").textContent = state.scholarships.filter((s) => s.is_recommended).length;
      $("tab-count-scholarships").textContent = state.scholarships.length;
      renderScholarshipCatalog();
    }

    function renderScholarshipCatalog() {
      const catalog = $("scholarship-catalog");
      const query = $("scholarship-search").value.trim().toLowerCase();
      const filtered = state.scholarships.filter((s) => {
        if (state.scholarshipFilter === "recommended" && !s.is_recommended) return false;
        if (query) {
          const hay = `${s.title} ${s.category} ${s.provider} ${s.description}`.toLowerCase();
          if (!hay.includes(query)) return false;
        }
        return true;
      });

      catalog.replaceChildren();

      if (!filtered.length) {
        const empty = document.createElement("div");
        empty.className = "empty";
        empty.style.gridColumn = "1 / -1";
        empty.textContent = state.scholarships.length
          ? "No scholarships match your filter."
          : "There are no scholarships available right now.";
        catalog.appendChild(empty);
        state.selectedScholarship = null;
        $("application-scholarship-id").value = "";
        $("scholarship-workspace").hidden = true;
        $("banner-scholarship-title").textContent = "No scholarship selected";
        $("banner-scholarship-sub").textContent = state.scholarships.length
          ? "Adjust your search or filter, then select an opportunity."
          : "There are no scholarships available right now.";
        $("banner-scholarship-grant").hidden = true;
        $("scholarship-detail").replaceChildren(empty.cloneNode(true));
        $("application-submit").disabled = true;
        return;
      }

      filtered.forEach((scholarship) => {
        const card = document.createElement("button");
        card.type = "button";
        card.className = "scholarship-card";
        card.dataset.scholarshipId = scholarship.id;
        card.setAttribute("aria-pressed", "false");

        const topRow = document.createElement("div");
        topRow.className = "card-top-row";

        const cat = document.createElement("span");
        cat.className = "category-pill";
        cat.textContent = scholarship.category;
        topRow.appendChild(cat);

        if (scholarship.is_recommended) {
          const rec = document.createElement("span");
          rec.className = "rec-pill";
          rec.textContent = "Recommended";
          topRow.appendChild(rec);
        }

        const title = document.createElement("h3");
        title.textContent = scholarship.title;

        const provider = document.createElement("div");
        provider.className = "subtle";
        provider.style.fontSize = "12.5px";
        provider.textContent = scholarship.provider;

        const meta = document.createElement("div");
        meta.className = "card-meta";
        const grant = document.createElement("span");
        grant.className = "card-grant";
        grant.textContent = scholarship.grant_amount;
        const deadline = document.createElement("span");
        deadline.textContent = `Due ${scholarship.deadline}`;
        meta.append(grant, deadline);

        card.append(topRow, title, provider, meta);
        card.addEventListener("click", () => selectScholarship(scholarship));
        catalog.appendChild(card);
      });

      const currentStillVisible = state.selectedScholarship &&
        filtered.some((s) => s.id === state.selectedScholarship.id);
      if (currentStillVisible) {
        selectScholarship(state.selectedScholarship);
      } else {
        state.selectedScholarship = null;
        $("application-scholarship-id").value = "";
        $("scholarship-workspace").hidden = true;
        $("application-submit").disabled = true;
      }
    }

    function selectScholarship(scholarship) {
      const workspace = $("scholarship-workspace");
      const wasHidden = workspace.hidden;
      workspace.hidden = false;
      state.selectedScholarship = scholarship;
      $("application-scholarship-id").value = scholarship.id;
      $("application-submit").disabled = false;

      // Update left form banner
      $("banner-scholarship-title").textContent = `Applying for: ${scholarship.title}`;
      $("banner-scholarship-sub").textContent = `${scholarship.provider} · Deadline: ${scholarship.deadline}`;
      $("banner-scholarship-grant").textContent = scholarship.grant_amount;
      $("banner-scholarship-grant").hidden = false;

      // Highlight selected card
      document.querySelectorAll(".scholarship-card").forEach((card) => {
        const isSelected = Number(card.dataset.scholarshipId) === scholarship.id;
        card.classList.toggle("active", isSelected);
        card.setAttribute("aria-pressed", String(isSelected));
      });

      // Render Right Panel Requirements
      const detail = $("scholarship-detail");
      detail.replaceChildren();

      const box = document.createElement("div");
      box.className = "detail-box";

      const cat = document.createElement("span");
      cat.className = "eyebrow";
      cat.textContent = scholarship.category;

      const title = document.createElement("h2");
      title.textContent = scholarship.title;

      const provider = document.createElement("div");
      provider.className = "subtle";
      provider.style.fontSize = "13.5px";
      provider.textContent = scholarship.provider;

      const meta = document.createElement("div");
      meta.className = "scholarship-meta";
      const chips = [
        { text: scholarship.grant_amount, gold: true },
        { text: `Deadline: ${scholarship.deadline}`, gold: false },
        { text: `${scholarship.slots} slots`, gold: false }
      ];
      if (scholarship.is_recommended) chips.push({ text: "Recommended", gold: true });
      chips.forEach((c) => {
        const chip = document.createElement("span");
        chip.className = c.gold ? "chip gold" : "chip";
        chip.textContent = c.text;
        meta.appendChild(chip);
      });

      const desc = document.createElement("p");
      desc.style.margin = "10px 0 16px";
      desc.style.fontSize = "14px";
      desc.style.color = "var(--ink-2)";
      desc.textContent = scholarship.description;

      const reqTitle = document.createElement("h3");
      reqTitle.style.fontSize = "15px";
      reqTitle.textContent = `Required Documents & Criteria (${scholarship.requirements.length})`;

      const list = document.createElement("ul");
      list.className = "req-list";

      scholarship.requirements.forEach((reqText) => {
        const li = document.createElement("li");
        li.className = "req-item";
        const cb = document.createElement("input");
        cb.type = "checkbox";
        cb.addEventListener("change", () => li.classList.toggle("checked", cb.checked));
        const span = document.createElement("span");
        span.textContent = reqText;
        li.append(cb, span);
        list.appendChild(li);
      });

      box.append(cat, title, provider, meta, desc, reqTitle, list);
      detail.appendChild(box);
      if (wasHidden) workspace.scrollIntoView({ behavior: "smooth", block: "start" });
    }

    async function loadMyApplications() {
      const applications = await api("/api/client/applications");
      state.myApplications = applications;
      $("stat-client-submitted").textContent = applications.length;
      $("stat-client-approved").textContent = applications.filter((a) => a.status === "Approved").length;
      $("tab-count-my-apps").textContent = applications.length;

      const list = $("my-applications");
      list.replaceChildren();

      if (!applications.length) {
        const empty = document.createElement("div");
        empty.className = "empty";
        empty.textContent = "You have not submitted any scholarship applications yet.";
        list.appendChild(empty);
        return;
      }

      applications.forEach((app) => {
        const card = document.createElement("article");
        card.className = "application-card";

        const top = document.createElement("div");
        top.className = "application-card-top";

        const info = document.createElement("div");
        const title = document.createElement("h3");
        title.textContent = app.scholarship_title;

        const sub = document.createElement("p");
        const dateStr = app.created_at ? new Date(app.created_at).toLocaleDateString() : "Submitted";
        sub.textContent = `Submitted ${dateStr} · Student ID: ${app.student_id_number}${app.email ? ` · Alerts to ${app.email}` : ""}`;

        info.append(title, sub);
        top.append(info, makeStatus(app.status));
        card.appendChild(top);

        if (app.admin_remarks) {
          const remarks = document.createElement("div");
          remarks.className = "remarks-box";
          const strong = document.createElement("strong");
          strong.textContent = "Administrator Note: ";
          remarks.append(strong, document.createTextNode(app.admin_remarks));
          card.appendChild(remarks);
        }

        list.appendChild(card);
      });
    }

    /* ---------------- ADMIN LOGS & REVIEW ---------------- */
    async function loadAdminApplications() {
      const query = new URLSearchParams();
      const search = $("admin-search").value.trim();
      const status = $("admin-status").value;
      if (search) query.set("search", search);
      if (status !== "All") query.set("status_filter", status);

      const suffix = query.toString() ? `?${query}` : "";
      const [stats, applications] = await Promise.all([
        api("/api/admin/application-stats"),
        api(`/api/admin/applications${suffix}`)
      ]);
      state.applications = applications;

      $("stat-admin-total").textContent = stats.total;
      $("stat-admin-pending").textContent = stats.pending;
      $("stat-admin-review").textContent = stats.under_review;
      $("stat-admin-approved").textContent = stats.approved;
      $("tab-count-admin-apps").textContent = stats.total;

      const rows = $("admin-rows");
      rows.replaceChildren();
      $("admin-empty").hidden = state.applications.length > 0;

      state.applications.forEach((app) => {
        const tr = document.createElement("tr");
        tr.dataset.applicationId = app.id;
        if (state.selectedApplication && state.selectedApplication.id === app.id) {
          tr.classList.add("selected-row");
        }

        const tdStudent = document.createElement("td");
        const nameEl = document.createElement("div");
        nameEl.className = "cell-primary";
        nameEl.textContent = app.full_name;
        const emailEl = document.createElement("div");
        emailEl.className = "cell-sub";
        emailEl.textContent = app.email;
        const idEl = document.createElement("div");
        idEl.className = "cell-sub";
        idEl.textContent = `ID: ${app.student_id_number}`;
        tdStudent.append(nameEl, emailEl, idEl);

        const tdAcad = document.createElement("td");
        const courseEl = document.createElement("div");
        courseEl.className = "cell-primary";
        courseEl.textContent = app.course_year || "—";
        const gwaEl = document.createElement("div");
        gwaEl.className = "cell-sub";
        gwaEl.textContent = `GWA: ${app.gwa || "—"}`;
        tdAcad.append(courseEl, gwaEl);

        const tdSch = document.createElement("td");
        const schEl = document.createElement("div");
        schEl.className = "cell-primary";
        schEl.textContent = app.scholarship_title;
        if (app.created_at) {
          const dtEl = document.createElement("div");
          dtEl.className = "cell-sub";
          dtEl.textContent = new Date(app.created_at).toLocaleDateString();
          tdSch.append(schEl, dtEl);
        } else {
          tdSch.appendChild(schEl);
        }

        const tdStatus = document.createElement("td");
        tdStatus.appendChild(makeStatus(app.status));

        tr.append(tdStudent, tdAcad, tdSch, tdStatus);
        tr.addEventListener("click", () => selectApplication(app));
        rows.appendChild(tr);
      });

      if (state.selectedApplication) {
        const refreshed = state.applications.find((item) => item.id === state.selectedApplication.id);
        if (refreshed) {
          selectApplication(refreshed, false);
        } else {
          state.selectedApplication = null;
          $("review-content").hidden = true;
          $("review-empty").hidden = false;
        }
      }
    }

    function selectApplication(app, updateRows = true) {
      state.selectedApplication = app;
      $("review-empty").hidden = true;
      $("review-content").hidden = false;

      const profile = $("review-profile");
      profile.replaceChildren();

      const header = document.createElement("div");
      header.style.display = "flex";
      header.style.justifyContent = "space-between";
      header.style.alignItems = "center";
      header.style.gap = "8px";
      const hTitle = document.createElement("strong");
      hTitle.style.fontSize = "15px";
      hTitle.textContent = app.full_name;
      header.append(hTitle, makeStatus(app.status));

      const grid = document.createElement("div");
      grid.className = "profile-grid";
      const fields = [
        ["Notification Email", app.email],
        ["Student ID", app.student_id_number],
        ["Scholarship", app.scholarship_title],
        ["Course & Year", app.course_year],
        ["GWA", app.gwa],
        ["Contact Number", app.contact_number]
      ];
      if (app.income_bracket) fields.push(["Household Income", app.income_bracket]);

      fields.forEach(([label, value]) => {
        const kv = document.createElement("div");
        kv.className = "profile-kv";
        const lbl = document.createElement("span");
        lbl.textContent = label;
        const val = document.createElement("strong");
        val.textContent = value || "—";
        kv.append(lbl, val);
        grid.appendChild(kv);
      });

      profile.append(header, grid);

      if (app.notes) {
        const notesDiv = document.createElement("div");
        notesDiv.className = "profile-kv";
        notesDiv.style.borderTop = "1px dashed var(--line-strong)";
        notesDiv.style.paddingTop = "8px";
        const lbl = document.createElement("span");
        lbl.textContent = "Applicant Notes";
        const val = document.createElement("div");
        val.style.color = "var(--ink-2)";
        val.textContent = app.notes;
        notesDiv.append(lbl, val);
        profile.appendChild(notesDiv);
      }

      $("review-status").value = app.status;
      $("review-subject").value = "";
      $("review-message").value = app.admin_remarks || "";

      if (updateRows) {
        document.querySelectorAll("#admin-rows tr").forEach((row) => {
          row.classList.toggle("selected-row", Number(row.dataset.applicationId) === app.id);
        });
      }
    }

    async function loadNotifications() {
      state.notifications = await api("/api/admin/notifications");
      $("tab-count-admin-notifs").textContent = state.notifications.length;
      renderNotifications();
    }

    function renderNotifications() {
      const list = $("notifications-list");
      const query = $("notif-search").value.trim().toLowerCase();
      const filtered = state.notifications.filter((n) => {
        if (!query) return true;
        return `${n.recipient_email} ${n.subject} ${n.message} ${n.delivery_status}`.toLowerCase().includes(query);
      });

      list.replaceChildren();
      if (!filtered.length) {
        const empty = document.createElement("div");
        empty.className = "empty";
        empty.textContent = state.notifications.length
          ? "No notifications match your search."
          : "No email notifications have been sent yet.";
        list.appendChild(empty);
        return;
      }

      filtered.forEach((n) => {
        const row = document.createElement("article");
        row.className = "notification-row";

        const top = document.createElement("div");
        top.className = "notification-top";

        const subject = document.createElement("strong");
        subject.textContent = n.subject;

        const deliveryBadge = document.createElement("span");
        const isSent = String(n.delivery_status || "").toLowerCase().includes("sent") ||
          String(n.delivery_status || "").toLowerCase().includes("deliver");
        deliveryBadge.className = `status ${isSent ? "approved" : "under-review"}`;
        deliveryBadge.textContent = n.delivery_status;

        top.append(subject, deliveryBadge);

        const meta = document.createElement("div");
        meta.className = "subtle";
        meta.style.fontSize = "12.5px";
        meta.textContent = `To: ${n.recipient_email} · ${new Date(n.sent_at).toLocaleString()}`;

        const msg = document.createElement("p");
        msg.textContent = n.message;

        row.append(top, meta, msg);
        list.appendChild(row);
      });
    }

    function exportAdminCsv() {
      if (!state.applications.length) {
        notify("There are no applications to export.", "error");
        return;
      }
      const headers = [
        "ID", "Full Name", "Email", "Student ID", "Course & Year",
        "GWA", "Contact Number", "Income Bracket", "Scholarship", "Status", "Remarks"
      ];
      const escapeCsv = (val) => `"${String(val ?? "").replace(/"/g, '""')}"`;
      const lines = [headers.join(",")];
      state.applications.forEach((a) => {
        lines.push([
          a.id, a.full_name, a.email, a.student_id_number, a.course_year,
          a.gwa, a.contact_number, a.income_bracket || "", a.scholarship_title,
          a.status, a.admin_remarks || ""
        ].map(escapeCsv).join(","));
      });
      const blob = new Blob([lines.join("\n")], { type: "text/csv;charset=utf-8;" });
      const url = URL.createObjectURL(blob);
      const a = document.createElement("a");
      a.href = url;
      a.download = `evsu-scholarship-log-${new Date().toISOString().slice(0, 10)}.csv`;
      a.click();
      URL.revokeObjectURL(url);
      notify("Client application log exported as CSV.", "success");
    }

    /* ---------------- EVENT LISTENERS ---------------- */
    document.querySelectorAll("[data-role]").forEach((btn) => {
      btn.addEventListener("click", () => setRole(btn.dataset.role));
    });

    document.querySelectorAll("[data-mode]").forEach((btn) => {
      btn.addEventListener("click", () => setMode(btn.dataset.mode));
    });

    $("login-otp").addEventListener("input", (e) => {
      e.target.value = e.target.value.replace(/\D/g, "").slice(0, 6);
    });

    $("copy-secret-btn").addEventListener("click", async () => {
      const secretText = $("setup-secret").dataset.rawSecret || "";
      if (!secretText) return;
      try {
        await navigator.clipboard.writeText(secretText);
        notify("Authenticator setup key copied.", "success");
      } catch {
        notify("Could not copy automatically. Please highlight and copy the key.", "error");
      }
    });

    $("setup-done").addEventListener("click", () => {
      $("setup-card").hidden = true;
      setMode("login");
      $("login-otp").focus();
    });

    $("register-form").addEventListener("submit", async (e) => {
      e.preventDefault();
      clearInlineErrors();
      const fullName = $("register-name").value.trim();
      const email = $("register-email").value.trim();
      const password = $("register-password").value;

      if (!isEvsuEmail(email)) {
        showFieldError("register-email", "register-email-error", "Please use a valid EVSU email address (@evsu.edu.ph).");
        return;
      }
      if (fullName.length < 2 || password.length < 6) {
        notify("Please enter your full name and a password with at least 6 characters.", "error");
        return;
      }

      const btn = $("register-submit");
      setButtonBusy(btn, true, "Creating account...", "Register & Set Up Authenticator");
      try {
        const result = await api("/api/auth/client/register", {
          method: "POST",
          body: JSON.stringify({ full_name: fullName, email, password })
        });
        $("setup-qr").src = result.qr_code_base64;
        $("setup-secret").textContent = `Key: ${result.totp_secret}`;
        $("setup-secret").dataset.rawSecret = result.totp_secret;
        $("login-email").value = result.email;
        $("login-form").hidden = true;
        $("register-form").hidden = true;
        $("setup-card").hidden = false;
        notify("Student account created! Scan the QR code with Google Authenticator.", "success");
      } catch (err) {
        notify(err.message, "error");
      } finally {
        setButtonBusy(btn, false, "", "Register & Set Up Authenticator");
      }
    });

    $("login-form").addEventListener("submit", async (e) => {
      e.preventDefault();
      clearInlineErrors();
      const email = $("login-email").value.trim();
      const password = $("login-password").value;
      const otp = $("login-otp").value.trim();

      if (state.role === "client") {
        if (!isEvsuEmail(email)) {
          showFieldError("login-email", "login-email-error", "Student sign-in requires an @evsu.edu.ph email address.");
          return;
        }
        if (!/^\d{6}$/.test(otp)) {
          showFieldError("login-otp", "login-otp-error", "Enter the 6-digit code from Google Authenticator.");
          return;
        }
      }

      const btn = $("login-submit");
      setButtonBusy(btn, true, "Signing in...", "Sign in");
      try {
        const payload = { email, password };
        const endpoint = state.role === "admin" ? "/api/auth/admin/login" : "/api/auth/client/login";
        if (state.role === "client") payload.otp_code = otp;

        const result = await api(endpoint, { method: "POST", body: JSON.stringify(payload) });
        state.token = result.token;
        state.user = result.user;
        localStorage.setItem("scholarhub_token", state.token);
        localStorage.setItem("scholarhub_user", JSON.stringify(state.user));
        $("login-password").value = "";
        $("login-otp").value = "";
        showDashboard();
        notify(`Welcome back, ${state.user.full_name}!`, "success");
      } catch (err) {
        notify(err.message, "error");
      } finally {
        setButtonBusy(btn, false, "", "Sign in");
      }
    });

    $("logout-button").addEventListener("click", async () => {
      let logoutError = "";
      try {
        await api("/api/auth/logout", { method: "POST" });
      } catch (err) {
        logoutError = err.message;
      }
      clearSession();
      showAuth();
      if (logoutError) {
        notify(`Signed out locally, but the server logout request failed: ${logoutError}`, "error");
      } else {
        notify("You have signed out.");
      }
    });

    /* Client Catalog & Application Form Events */
    document.querySelectorAll("[data-scholarship-filter]").forEach((btn) => {
      btn.addEventListener("click", () => {
        state.scholarshipFilter = btn.dataset.scholarshipFilter;
        document.querySelectorAll("[data-scholarship-filter]").forEach((b) => b.classList.toggle("active", b === btn));
        renderScholarshipCatalog();
      });
    });

    $("scholarship-search").addEventListener("input", renderScholarshipCatalog);

    $("application-form").addEventListener("submit", async (e) => {
      e.preventDefault();
      if (!state.selectedScholarship) {
        notify("Please select a scholarship first.", "error");
        return;
      }

      const btn = $("application-submit");
      setButtonBusy(btn, true, "Submitting application...", "Submit Scholarship Application");
      try {
        await api("/api/applications", {
          method: "POST",
          body: JSON.stringify({
            scholarship_id: Number($("application-scholarship-id").value),
            full_name: $("application-name").value.trim(),
            student_id_number: $("application-student-id").value.trim(),
            email: $("application-email").value.trim(),
            course_year: $("application-course").value.trim(),
            gwa: $("application-gwa").value.trim(),
            contact_number: $("application-contact").value.trim(),
            income_bracket: $("application-income").value,
            notes: $("application-notes").value.trim()
          })
        });
        $("application-form").reset();
        $("application-name").value = state.user.full_name || "";
        $("application-email").value = state.user.email || "";
        $("application-scholarship-id").value = state.selectedScholarship.id;
        await loadMyApplications();
        notify("Application submitted! Updates will be emailed to your notification address.", "success");
      } catch (err) {
        notify(err.message, "error");
      } finally {
        setButtonBusy(btn, false, "", "Submit Scholarship Application");
      }
    });

    $("client-apps-refresh").addEventListener("click", () => {
      loadMyApplications().catch((err) => notify(err.message, "error"));
    });

    /* Admin Review & Template Events */
    document.querySelectorAll("[data-template]").forEach((btn) => {
      btn.addEventListener("click", () => {
        if (!state.selectedApplication) return;
        const app = state.selectedApplication;
        const templates = {
          approved: {
            status: "Approved",
            subject: `Approved: ${app.scholarship_title}`,
            message: `Dear ${app.full_name},\n\nCongratulations! Your application for the ${app.scholarship_title} has been approved. Please visit the EVSU Scholarship Office with your original documents for final verification.`
          },
          review: {
            status: "Under Review",
            subject: `Application Under Review: ${app.scholarship_title}`,
            message: `Dear ${app.full_name},\n\nYour application for the ${app.scholarship_title} is currently under review by the EVSU Scholarship Committee. We will notify you via email once a decision is finalized.`
          },
          docs: {
            status: "Under Review",
            subject: `Action Needed: Missing Requirements for ${app.scholarship_title}`,
            message: `Dear ${app.full_name},\n\nWe reviewed your application for the ${app.scholarship_title} and need additional supporting documents. Please coordinate with the EVSU Scholarship Office at your earliest convenience.`
          },
          rejected: {
            status: "Rejected",
            subject: `Update on Your ${app.scholarship_title} Application`,
            message: `Dear ${app.full_name},\n\nThank you for applying for the ${app.scholarship_title}. After careful evaluation, we are unable to approve your application for this cycle. We encourage you to explore other available EVSU scholarships.`
          }
        };
        const chosen = templates[btn.dataset.template];
        if (!chosen) return;
        $("review-status").value = chosen.status;
        $("review-subject").value = chosen.subject;
        $("review-message").value = chosen.message;
      });
    });

    $("review-form").addEventListener("submit", async (e) => {
      e.preventDefault();
      if (!state.selectedApplication) return;

      const btn = $("review-submit");
      setButtonBusy(btn, true, "Saving & sending email...", "Save Review & Send Email Notification");
      try {
        const result = await api(`/api/admin/applications/${state.selectedApplication.id}/review`, {
          method: "POST",
          body: JSON.stringify({
            status: $("review-status").value,
            subject: $("review-subject").value.trim() || null,
            message: $("review-message").value.trim()
          })
        });
        const deliveryStatus = String(result.delivery_status || "");
        const noticeType = deliveryStatus === "Sent via SMTP"
          ? "success"
          : deliveryStatus.startsWith("SMTP failed")
            ? "error"
            : "info";
        notify(result.message || "Review saved. Check the delivery status in the notification log.", noticeType);
        await Promise.all([loadAdminApplications(), loadNotifications()]);
      } catch (err) {
        notify(err.message, "error");
      } finally {
        setButtonBusy(btn, false, "", "Save Review & Send Email Notification");
      }
    });

    /* Tabs */
    document.querySelectorAll("[data-client-tab]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const tab = btn.dataset.clientTab;
        document.querySelectorAll("[data-client-tab]").forEach((b) => b.classList.toggle("active", b === btn));
        $("client-browse").hidden = tab !== "browse";
        $("client-applications").hidden = tab !== "applications";
        if (tab === "applications") loadMyApplications().catch((err) => notify(err.message, "error"));
      });
    });

    document.querySelectorAll("[data-admin-tab]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const tab = btn.dataset.adminTab;
        document.querySelectorAll("[data-admin-tab]").forEach((b) => b.classList.toggle("active", b === btn));
        $("admin-applications").hidden = tab !== "applications";
        $("admin-notifications").hidden = tab !== "notifications";
        if (tab === "notifications") loadNotifications().catch((err) => notify(err.message, "error"));
      });
    });

    /* Admin Toolbar Listeners */
    $("admin-search").addEventListener("input", () => {
      clearTimeout(state.searchTimer);
      state.searchTimer = setTimeout(() => {
        loadAdminApplications().catch((err) => notify(err.message, "error"));
      }, 250);
    });
    $("admin-status").addEventListener("change", () => {
      loadAdminApplications().catch((err) => notify(err.message, "error"));
    });
    $("admin-refresh").addEventListener("click", () => {
      loadAdminApplications().catch((err) => notify(err.message, "error"));
    });
    $("admin-export-csv").addEventListener("click", exportAdminCsv);
    $("notif-search").addEventListener("input", renderNotifications);
    $("notif-refresh").addEventListener("click", () => {
      loadNotifications().catch((err) => notify(err.message, "error"));
    });

    /* Initial Boot */
    if (state.token && state.user) {
      showDashboard();
    } else {
      showAuth();
      const initialRole = window.location.hash === "#admin" ? "admin" : "client";
      setRole(initialRole);
      setMode("login");
    }
  </script>
  <script src="https://accounts.google.com/gsi/client" async defer></script>
  <script>
    const API_BASE = <?= $apiBaseJson ?>;
    const byId = (id) => document.getElementById(id);
    const hub = {
      token: localStorage.getItem("scholarhub_token") || "",
      user: null,
      role: "student",
      profile: null,
      profileComplete: false,
      googleClientId: "",
      challenge: "",
      scholarships: [],
      selectedScholarship: null,
      applications: [],
      adminApplications: [],
      selectedApplication: null,
      students: [],
      adminScholarships: [],
      timer: null
    };

    function hubMessage(message, type) {
      const toast = byId("hub-toast");
      toast.textContent = message;
      toast.className = type || "";
      toast.hidden = false;
      window.clearTimeout(hub.timer);
      hub.timer = window.setTimeout(() => { toast.hidden = true; }, 5000);
    }

    async function hubApi(path, options) {
      const config = options || {};
      const headers = new Headers(config.headers || {});
      if (hub.token) headers.set("Authorization", `Bearer ${hub.token}`);
      if (config.body && !(config.body instanceof FormData)) headers.set("Content-Type", "application/json");
      let response;
      try {
        response = await fetch(`${API_BASE}${path}`, { ...config, headers });
      } catch (error) {
        throw new Error(`Cannot reach the ScholarHub API at ${API_BASE}. Start the FastAPI server and try again.`);
      }
      const contentType = response.headers.get("content-type") || "";
      const data = response.status === 204 ? null : contentType.includes("application/json") ? await response.json() : await response.text();
      if (response.status === 401 && hub.token && !path.includes("/api/auth/")) {
        clearHubSession();
        showHubAuth();
        throw new Error("Your session expired. Please sign in again.");
      }
      if (!response.ok) throw new Error(data && typeof data === "object" ? data.detail || `Request failed (${response.status}).` : `Request failed (${response.status}).`);
      return data;
    }

    function clearHubSession() {
      hub.token = "";
      hub.user = null;
      hub.profile = null;
      localStorage.removeItem("scholarhub_token");
      localStorage.removeItem("scholarhub_user");
    }

    function storeHubSession(result) {
      hub.token = result.token;
      hub.user = result.user;
      localStorage.setItem("scholarhub_token", hub.token);
      localStorage.setItem("scholarhub_user", JSON.stringify(hub.user));
      hub.challenge = "";
      byId("hub-totp-challenge").hidden = true;
      byId("hub-auth-error").textContent = "";
      showHubDashboard().catch((error) => hubMessage(error.message, "error"));
    }

    function showHubAuth() {
      byId("hub-auth").hidden = false;
      byId("hub-student").hidden = true;
      byId("hub-admin").hidden = true;
      document.querySelectorAll("[data-hub-logout]").forEach((button) => { button.hidden = true; });
    }

    async function showHubDashboard() {
      if (!hub.user) {
        const savedUser = localStorage.getItem("scholarhub_user");
        if (savedUser) {
          try { hub.user = JSON.parse(savedUser); } catch (error) { clearHubSession(); showHubAuth(); return; }
        }
      }
      if (!hub.token || !hub.user) { showHubAuth(); return; }
      byId("hub-auth").hidden = true;
      document.querySelectorAll("[data-hub-logout]").forEach((button) => { button.hidden = false; });
      if (hub.user.role === "admin") {
        byId("hub-student").hidden = true;
        byId("hub-admin").hidden = false;
        byId("hub-admin-email").textContent = hub.user.email;
        await loadAdminDashboard();
      } else {
        byId("hub-admin").hidden = true;
        byId("hub-student").hidden = false;
        byId("hub-student-name").textContent = hub.user.full_name || "Student";
        byId("hub-student-email").textContent = hub.user.email;
        await loadStudentProfile();
        await Promise.all([loadHubScholarships(), loadHubApplications(), loadClientNotifications()]);
      }
    }

    function node(tag, text, className) {
      const element = document.createElement(tag);
      if (text !== undefined && text !== null) element.textContent = String(text);
      if (className) element.className = className;
      return element;
    }

    function hubButton(text, callback, className) {
      const button = node("button", text, className || "button secondary");
      button.type = "button";
      button.addEventListener("click", callback);
      return button;
    }

    function setHubTab(group, selected, ids) {
      document.querySelectorAll(`[data-${group}-tab]`).forEach((button) => button.classList.toggle("active", button.dataset[`${group}Tab`] === selected));
      ids.forEach(([tab, id]) => { byId(id).hidden = tab !== selected; });
    }

    async function loadHubScholarships() {
      hub.scholarships = await hubApi("/api/scholarships");
      renderHubScholarships();
    }

    function renderHubScholarships() {
      const list = byId("hub-scholarship-list");
      list.replaceChildren();
      const query = byId("hub-scholarship-search").value.trim().toLowerCase();
      const scholarships = hub.scholarships.filter((item) => `${item.title} ${item.provider} ${item.category} ${item.description}`.toLowerCase().includes(query));
      if (!scholarships.length) list.append(node("div", "No available scholarships match your search.", "hub-empty"));
      scholarships.forEach((scholarship) => {
        const card = node("article", null, `hub-item${hub.selectedScholarship && hub.selectedScholarship.id === scholarship.id ? " hub-selected" : ""}`);
        const heading = node("h3", scholarship.title);
        const sub = node("p", `${scholarship.provider} · ${scholarship.category}`, "hub-muted");
        const meta = node("p");
        meta.append(node("span", scholarship.grant_amount, "hub-chip gold"), node("span", `Deadline ${scholarship.deadline}`, "hub-chip"));
        if (scholarship.is_recommended) meta.append(node("span", "Recommended", "hub-chip gold"));
        const select = hubButton("View details and apply", () => selectHubScholarship(scholarship), "button");
        card.append(heading, sub, meta, select);
        list.append(card);
      });
    }

    function selectHubScholarship(scholarship) {
      hub.selectedScholarship = scholarship;
      byId("hub-application-workspace").hidden = false;
      byId("hub-application-title").textContent = `Apply: ${scholarship.title}`;
      byId("hub-application-submit").disabled = !hub.profileComplete;
      const detail = byId("hub-scholarship-detail");
      detail.replaceChildren(node("div", scholarship.category, "eyebrow"), node("h2", scholarship.title), node("p", scholarship.provider, "hub-muted"));
      detail.append(node("p", scholarship.description));
      detail.append(node("p", `Benefits: ${scholarship.benefits || scholarship.grant_amount}`));
      detail.append(node("p", `Qualifications: ${scholarship.qualifications || "See requirements below."}`));
      detail.append(node("p", `Grant: ${scholarship.grant_amount} · Slots: ${scholarship.slots} · Deadline: ${scholarship.deadline}`));
      if (scholarship.opportunity_url) {
        const externalLink = node("a", "Open official opportunity page", "button secondary");
        externalLink.href = scholarship.opportunity_url;
        externalLink.target = "_blank";
        externalLink.rel = "noopener noreferrer";
        detail.append(externalLink);
      }
      detail.append(node("h3", "Requirements"));
      const requirements = node("ul", null, "hub-checklist");
      scholarship.requirements.forEach((requirement) => requirements.append(node("li", requirement)));
      detail.append(requirements);
      renderHubScholarships();
      byId("hub-application-workspace").scrollIntoView({ behavior: "smooth", block: "start" });
    }

    async function loadStudentProfile() {
      const profile = await hubApi("/api/client/profile");
      hub.profile = profile;
      hub.profileComplete = profile.is_complete;
      byId("hub-profile-gate").hidden = profile.is_complete;
      byId("profile-name").value = profile.full_name || "";
      byId("profile-id").value = profile.student_id_number || "";
      byId("profile-program").value = profile.program || "";
      byId("profile-year").value = profile.year_level || "";
      byId("profile-section").value = profile.section || "";
      byId("profile-gwa").value = profile.gwa || "";
      byId("profile-phone").value = profile.contact_number || "";
      byId("profile-email").value = profile.email;
      byId("hub-application-submit").disabled = !profile.is_complete || !hub.selectedScholarship;
    }

    async function loadHubApplications() {
      hub.applications = await hubApi("/api/client/applications");
      const list = byId("hub-my-applications");
      list.replaceChildren();
      if (!hub.applications.length) list.append(node("div", "No applications submitted yet.", "hub-empty"));
      hub.applications.forEach((application) => {
        const card = node("article", null, "hub-item");
        card.append(node("h3", application.scholarship_title), node("span", application.status, "hub-chip gold"));
        card.append(node("p", `Submitted ${new Date(application.created_at).toLocaleString()} · ${application.program}, year ${application.year_level} · GWA ${application.gwa}`, "hub-muted"));
        if (application.admin_remarks) card.append(node("p", `Administrator remarks: ${application.admin_remarks}`));
        if (application.documents.length) card.append(node("p", `Documents: ${application.documents.map((doc) => doc.original_filename).join(", ")}`, "hub-muted"));
        list.append(card);
      });
    }

    async function loadClientNotifications() {
      const notifications = await hubApi("/api/client/notifications");
      const list = byId("hub-client-notifications");
      list.replaceChildren();
      const unread = notifications.filter((item) => !item.is_read).length;
      byId("hub-unread-count").textContent = unread ? `(${unread})` : "";
      if (!notifications.length) list.append(node("div", "No notifications yet.", "hub-empty"));
      notifications.forEach((item) => {
        const card = node("article", null, "hub-item");
        card.append(node("h3", item.subject), node("p", item.message), node("p", new Date(item.created_at).toLocaleString(), "hub-muted"));
        if (!item.is_read) card.append(hubButton("Mark as read", async () => {
          try { await hubApi(`/api/client/notifications/${item.id}/read`, { method: "PATCH" }); await loadClientNotifications(); }
          catch (error) { hubMessage(error.message, "error"); }
        }));
        list.append(card);
      });
    }

    async function loadAdminDashboard() {
      const [stats] = await Promise.all([hubApi("/api/admin/application-stats"), loadAdminApplications(), loadAdminScholarships(), loadAdminStudents(), loadDeliveryLog()]);
      const statsNode = byId("hub-admin-stats");
      statsNode.replaceChildren();
      [["Registered students", stats.registered_students], ["Applications", stats.total_applications], ["Pending", stats.pending], ["Under review", stats.under_review], ["Approved", stats.approved], ["Available scholarships", stats.available_scholarships], ["Expired scholarships", stats.expired_scholarships]].forEach(([label, value]) => {
        const card = node("div", null, "hub-card");
        card.append(node("div", label, "hub-muted"), node("h2", value));
        statsNode.append(card);
      });
    }

    async function loadAdminApplications() {
      const query = new URLSearchParams();
      const search = byId("hub-admin-search").value.trim();
      const status = byId("hub-admin-filter").value;
      if (search) query.set("search", search);
      if (status !== "All") query.set("status_filter", status);
      const queryString = query.toString();
      hub.adminApplications = await hubApi(`/api/admin/applications${queryString ? `?${queryString}` : ""}`);
      const rows = byId("hub-admin-application-rows");
      rows.replaceChildren();
      hub.adminApplications.forEach((application) => {
        const tr = node("tr");
        const applicant = node("td");
        applicant.append(node("strong", application.full_name), node("br"), node("span", application.email, "hub-muted"), node("br"), node("span", application.student_id_number, "hub-muted"));
        tr.append(applicant, node("td", `${application.program} · Year ${application.year_level} · ${application.section} · GWA ${application.gwa}`), node("td", application.scholarship_title), node("td", application.status));
        tr.tabIndex = 0;
        tr.addEventListener("click", () => selectAdminApplication(application));
        rows.append(tr);
      });
      if (hub.selectedApplication) {
        const updated = hub.adminApplications.find((item) => item.id === hub.selectedApplication.id);
        if (updated) selectAdminApplication(updated);
      }
    }

    function selectAdminApplication(application) {
      hub.selectedApplication = application;
      byId("hub-review-empty").hidden = true;
      byId("hub-review-area").hidden = false;
      const profile = byId("hub-review-profile");
      profile.replaceChildren(node("h3", application.full_name), node("p", `${application.email} · ${application.student_id_number}`), node("p", `${application.program} · Year ${application.year_level}, ${application.section} · GWA ${application.gwa}`), node("p", `Contact: ${application.contact_number} · Income: ${application.income_bracket}`), node("p", `Scholarship: ${application.scholarship_title}`), node("p", `Notes: ${application.notes || "None"}`));
      const docs = node("div");
      if (application.documents.length) {
        docs.append(node("strong", "Private supporting documents"));
        application.documents.forEach((document) => {
          const button = hubButton(`Download ${document.original_filename}`, () => downloadApplicationDocument(application.id, document).catch((error) => hubMessage(error.message, "error")), "button secondary");
          docs.append(button);
        });
      } else docs.append(node("p", "No supporting documents."));
      profile.append(docs);
      byId("hub-review-status").value = application.status;
      byId("hub-review-message").value = application.admin_remarks || "";
      byId("hub-review-subject").value = "";
    }

    async function downloadApplicationDocument(applicationId, document) {
      const response = await fetch(`${API_BASE}/api/applications/${applicationId}/documents/${document.id}`, { headers: { Authorization: `Bearer ${hub.token}` } });
      if (!response.ok) {
        let detail = `Download failed (${response.status}).`;
        try { const data = await response.json(); detail = data.detail || detail; } catch (error) {}
        throw new Error(detail);
      }
      const blob = await response.blob();
      const url = URL.createObjectURL(blob);
      const anchor = node("a");
      anchor.href = url;
      anchor.download = document.original_filename;
      anchor.click();
      URL.revokeObjectURL(url);
    }

    async function loadAdminScholarships() {
      hub.adminScholarships = await hubApi("/api/admin/scholarships");
      const list = byId("hub-admin-scholarship-list");
      list.replaceChildren();
      const related = byId("hub-announcement-scholarship");
      related.replaceChildren(new Option("None", ""));
      hub.adminScholarships.forEach((scholarship) => {
        const card = node("article", null, "hub-item");
        card.append(node("h3", scholarship.title), node("p", `${scholarship.provider} · ${scholarship.grant_amount} · ${scholarship.availability}`, "hub-muted"));
        card.append(hubButton("Edit", () => editAdminScholarship(scholarship)));
        if (scholarship.is_active) card.append(hubButton("Archive", async () => {
          if (!window.confirm(`Archive ${scholarship.title}?`)) return;
          try { await hubApi(`/api/admin/scholarships/${scholarship.id}/archive`, { method: "PATCH" }); await loadAdminScholarships(); }
          catch (error) { hubMessage(error.message, "error"); }
        }));
        else card.append(hubButton("Delete", async () => {
          if (!window.confirm(`Permanently delete ${scholarship.title}? Scholarships with applications cannot be deleted.`)) return;
          try { await hubApi(`/api/admin/scholarships/${scholarship.id}`, { method: "DELETE" }); await loadAdminScholarships(); }
          catch (error) { hubMessage(error.message, "error"); }
        }));
        list.append(card);
        related.add(new Option(scholarship.title, scholarship.id));
      });
    }

    function editAdminScholarship(scholarship) {
      byId("hub-scholarship-form-heading").textContent = "Edit scholarship";
      byId("admin-scholarship-id").value = scholarship.id;
      byId("admin-scholarship-title").value = scholarship.title;
      byId("admin-scholarship-provider").value = scholarship.provider;
      byId("admin-scholarship-category").value = scholarship.category;
      byId("admin-scholarship-amount").value = scholarship.grant_amount;
      byId("admin-scholarship-link").value = scholarship.opportunity_url || "";
      byId("admin-scholarship-deadline").value = scholarship.deadline;
      byId("admin-scholarship-slots").value = scholarship.slots;
      byId("admin-scholarship-description").value = scholarship.description;
      byId("admin-scholarship-benefits").value = scholarship.benefits;
      byId("admin-scholarship-qualifications").value = scholarship.qualifications;
      byId("admin-scholarship-requirements").value = scholarship.requirements.join("\n");
      byId("admin-scholarship-recommended").checked = scholarship.is_recommended;
      byId("hub-scholarship-recipients-field").hidden = true;
      byId("hub-admin-scholarship-form").scrollIntoView({ behavior: "smooth", block: "start" });
    }

    function resetScholarshipForm() {
      byId("hub-admin-scholarship-form").reset();
      byId("admin-scholarship-id").value = "";
      byId("admin-scholarship-slots").value = "50";
      byId("hub-scholarship-form-heading").textContent = "Create scholarship";
      byId("hub-scholarship-recipients-field").hidden = false;
    }

    async function loadAdminStudents() {
      hub.students = await hubApi("/api/admin/students");
      const list = byId("hub-admin-student-list");
      const recipientSelect = byId("hub-announcement-recipients");
      const scholarshipNotify = byId("hub-scholarship-recipients");
      list.replaceChildren();
      recipientSelect.replaceChildren();
      scholarshipNotify.replaceChildren();
      const query = byId("hub-student-search").value.trim().toLowerCase();
      hub.students.forEach((student) => {
        const optionLabel = `${student.full_name} — ${student.email}`;
        recipientSelect.add(new Option(optionLabel, student.id));
        scholarshipNotify.add(new Option(optionLabel, student.id));
        if (!`${student.full_name} ${student.email} ${student.student_id_number || ""} ${student.program || ""}`.toLowerCase().includes(query)) return;
        const card = node("article", null, "hub-item");
        card.append(node("h3", student.full_name), node("p", `${student.email} · ${student.student_id_number || "No ID"} · ${student.program || "Profile incomplete"}`, "hub-muted"));
        card.append(node("p", `${student.application_count} application(s) · ${student.is_active ? "Active" : "Disabled"}`));
        card.append(hubButton(student.is_active ? "Disable account" : "Enable account", async () => {
          try { await hubApi(`/api/admin/students/${student.id}`, { method: "PATCH", body: JSON.stringify({ is_active: !student.is_active }) }); await loadAdminStudents(); }
          catch (error) { hubMessage(error.message, "error"); }
        }));
        list.append(card);
      });
      if (!list.childElementCount) list.append(node("div", "No matching student accounts.", "hub-empty"));
    }

    async function loadDeliveryLog() {
      const records = await hubApi("/api/admin/notifications");
      const list = byId("hub-delivery-list");
      list.replaceChildren();
      if (!records.length) list.append(node("div", "No notification deliveries recorded.", "hub-empty"));
      records.forEach((record) => {
        const card = node("article", null, "hub-item");
        card.append(node("h3", record.subject), node("p", `${record.recipient_email} · ${record.delivery_status}`, "hub-muted"), node("p", record.message), node("p", new Date(record.sent_at).toLocaleString(), "hub-muted"));
        list.append(card);
      });
    }

    byId("hub-admin-login").addEventListener("submit", async (event) => {
      event.preventDefault();
      byId("hub-auth-error").textContent = "";
      try {
        const result = await hubApi("/api/auth/admin/login", { method: "POST", body: JSON.stringify({ email: byId("hub-admin-email").value, password: byId("hub-admin-password").value }) });
        storeHubSession(result);
      } catch (error) { byId("hub-auth-error").textContent = error.message; }
    });

    byId("hub-student-password-form").addEventListener("submit", async (event) => {
      event.preventDefault();
      byId("hub-auth-error").textContent = "";
      try {
        const result = await hubApi("/api/auth/client/login", {
          method: "POST",
          body: JSON.stringify({
            email: byId("hub-student-email").value,
            password: byId("hub-student-password").value,
            otp_code: byId("hub-student-otp").value
          })
        });
        storeHubSession(result);
      } catch (error) { byId("hub-auth-error").textContent = error.message; }
    });

    byId("hub-student-register-toggle").addEventListener("click", () => {
      byId("hub-student-register-form").hidden = !byId("hub-student-register-form").hidden;
      byId("hub-register-setup").hidden = true;
    });

    byId("hub-student-register-form").addEventListener("submit", async (event) => {
      event.preventDefault();
      byId("hub-auth-error").textContent = "";
      try {
        const result = await hubApi("/api/auth/client/register", {
          method: "POST",
          body: JSON.stringify({
            full_name: byId("hub-register-name").value,
            email: byId("hub-register-email").value,
            password: byId("hub-register-password").value
          })
        });
        byId("hub-register-qr").src = result.qr_code_base64;
        byId("hub-register-secret").textContent = `Setup key: ${result.totp_secret}`;
        byId("hub-register-setup").hidden = false;
        byId("hub-student-register-form").hidden = true;
        byId("hub-student-email").value = result.email;
        hubMessage("Account created. Add the setup key to Google Authenticator, then sign in with its 6-digit code.", "success");
      } catch (error) { byId("hub-auth-error").textContent = error.message; }
    });

    document.querySelectorAll("[data-hub-auth]").forEach((button) => button.addEventListener("click", () => {
      hub.role = button.dataset.hubAuth;
      document.querySelectorAll("[data-hub-auth]").forEach((item) => item.classList.toggle("active", item === button));
      byId("hub-student-login").hidden = hub.role !== "student";
      byId("hub-admin-login").hidden = hub.role !== "admin";
      byId("hub-auth-error").textContent = "";
    }));

    document.querySelectorAll("[data-hub-logout]").forEach((button) => button.addEventListener("click", async () => {
      try { await hubApi("/api/auth/logout", { method: "POST" }); }
      catch (error) { hubMessage(error.message, "error"); }
      clearHubSession();
      showHubAuth();
    }));

    byId("hub-totp-submit").addEventListener("click", async () => {
      try {
        const result = await hubApi("/api/auth/client/totp/verify", { method: "POST", body: JSON.stringify({ challenge_token: hub.challenge, code: byId("hub-login-totp").value }) });
        storeHubSession(result);
      } catch (error) { byId("hub-auth-error").textContent = error.message; }
    });

    document.querySelectorAll("[data-student-tab]").forEach((button) => button.addEventListener("click", () => {
      const tab = button.dataset.studentTab;
      setHubTab("student", tab, [["scholarships", "hub-student-scholarships"], ["applications", "hub-student-applications"], ["notifications", "hub-student-notifications"], ["profile", "hub-student-profile"]]);
    }));
    document.querySelectorAll("[data-admin-tab]").forEach((button) => button.addEventListener("click", () => {
      setHubTab("admin", button.dataset.adminTab, [["applications", "hub-admin-applications"], ["scholarships", "hub-admin-scholarships"], ["students", "hub-admin-students"], ["delivery", "hub-admin-delivery"]]);
    }));

    byId("hub-scholarship-search").addEventListener("input", renderHubScholarships);
    byId("hub-profile-gate").addEventListener("click", () => document.querySelector('[data-student-tab="profile"]').click());
    byId("hub-profile-form").addEventListener("submit", async (event) => {
      event.preventDefault();
      const profile = {
        full_name: byId("profile-name").value.trim(),
        student_id_number: byId("profile-id").value.trim(),
        program: byId("profile-program").value.trim(),
        year_level: Number(byId("profile-year").value),
        section: byId("profile-section").value.trim(),
        gwa: byId("profile-gwa").value,
        contact_number: byId("profile-phone").value.trim()
      };
      try { await hubApi("/api/client/profile", { method: "PUT", body: JSON.stringify(profile) }); await loadStudentProfile(); byId("hub-student-name").textContent = profile.full_name; hubMessage("Student profile saved.", "success"); }
      catch (error) { hubMessage(error.message, "error"); }
    });

    byId("hub-application-form").addEventListener("submit", async (event) => {
      event.preventDefault();
      if (!hub.selectedScholarship) { hubMessage("Select a scholarship first.", "error"); return; }
      if (!hub.profileComplete) { document.querySelector('[data-student-tab="profile"]').click(); hubMessage("Complete your student profile before applying.", "error"); return; }
      const files = Array.from(byId("hub-documents").files);
      if (files.length > 5 || files.some((file) => file.size > 10 * 1024 * 1024)) { hubMessage("Attach no more than five files, each 10 MB or smaller.", "error"); return; }
      const form = new FormData();
      form.append("scholarship_id", String(hub.selectedScholarship.id));
      form.append("income_bracket", byId("hub-income").value);
      form.append("notes", byId("hub-notes").value);
      files.forEach((file) => form.append("documents", file));
      try {
        await hubApi("/api/applications", { method: "POST", body: form });
        byId("hub-application-form").reset();
        await Promise.all([loadHubApplications(), loadClientNotifications()]);
        hubMessage("Application submitted. Check notifications for updates.", "success");
      } catch (error) { hubMessage(error.message, "error"); }
    });
    byId("hub-refresh-applications").addEventListener("click", () => loadHubApplications().catch((error) => hubMessage(error.message, "error")));
    byId("hub-refresh-client-notifications").addEventListener("click", () => loadClientNotifications().catch((error) => hubMessage(error.message, "error")));

    byId("hub-admin-refresh").addEventListener("click", () => loadAdminApplications().catch((error) => hubMessage(error.message, "error")));
    byId("hub-admin-filter").addEventListener("change", () => loadAdminApplications().catch((error) => hubMessage(error.message, "error")));
    byId("hub-admin-search").addEventListener("input", () => {
      window.clearTimeout(hub.timer);
      hub.timer = window.setTimeout(() => loadAdminApplications().catch((error) => hubMessage(error.message, "error")), 250);
    });
    byId("hub-review-form").addEventListener("submit", async (event) => {
      event.preventDefault();
      if (!hub.selectedApplication) return;
      try {
        const result = await hubApi(`/api/admin/applications/${hub.selectedApplication.id}/review`, { method: "POST", body: JSON.stringify({ status: byId("hub-review-status").value, subject: byId("hub-review-subject").value || null, message: byId("hub-review-message").value }) });
        hubMessage(result.message, result.delivery_status === "Sent" ? "success" : "error");
        await Promise.all([loadAdminApplications(), loadDeliveryLog()]);
      } catch (error) { hubMessage(error.message, "error"); }
    });
    byId("hub-admin-scholarships-refresh").addEventListener("click", () => loadAdminScholarships().catch((error) => hubMessage(error.message, "error")));
    byId("hub-scholarship-cancel-edit").addEventListener("click", resetScholarshipForm);
    byId("hub-admin-scholarship-form").addEventListener("submit", async (event) => {
      event.preventDefault();
      const id = byId("admin-scholarship-id").value;
      const payload = {
        title: byId("admin-scholarship-title").value.trim(),
        provider: byId("admin-scholarship-provider").value.trim(),
        category: byId("admin-scholarship-category").value.trim() || "Academic",
        grant_amount: byId("admin-scholarship-amount").value.trim(),
        opportunity_url: byId("admin-scholarship-link").value.trim() || null,
        deadline: byId("admin-scholarship-deadline").value,
        slots: Number(byId("admin-scholarship-slots").value),
        description: byId("admin-scholarship-description").value.trim(),
        benefits: byId("admin-scholarship-benefits").value.trim(),
        qualifications: byId("admin-scholarship-qualifications").value.trim(),
        requirements: byId("admin-scholarship-requirements").value.split(/\r?\n/).map((value) => value.trim()).filter(Boolean),
        is_recommended: byId("admin-scholarship-recommended").checked,
        is_active: true
      };
      if (!id) payload.notify_student_ids = Array.from(byId("hub-scholarship-recipients").selectedOptions).map((option) => Number(option.value));
      try {
        await hubApi(id ? `/api/admin/scholarships/${id}` : "/api/admin/scholarships", { method: id ? "PUT" : "POST", body: JSON.stringify(payload) });
        resetScholarshipForm();
        await Promise.all([loadAdminScholarships(), loadHubScholarships()]);
        hubMessage("Scholarship saved.", "success");
      } catch (error) { hubMessage(error.message, "error"); }
    });
    byId("hub-student-search").addEventListener("input", () => loadAdminStudents().catch((error) => hubMessage(error.message, "error")));
    byId("hub-announcement-form").addEventListener("submit", async (event) => {
      event.preventDefault();
      const studentIds = Array.from(byId("hub-announcement-recipients").selectedOptions).map((option) => Number(option.value));
      if (!studentIds.length) { hubMessage("Select at least one recipient.", "error"); return; }
      const scholarshipId = byId("hub-announcement-scholarship").value;
      try {
        const result = await hubApi("/api/admin/announcements", { method: "POST", body: JSON.stringify({ student_ids: studentIds, scholarship_id: scholarshipId ? Number(scholarshipId) : null, subject: byId("hub-announcement-subject").value, message: byId("hub-announcement-message").value }) });
        byId("hub-announcement-form").reset();
        hubMessage(`Announcement recorded for ${result.recipient_count} student(s).`, "success");
        await loadDeliveryLog();
      } catch (error) { hubMessage(error.message, "error"); }
    });
    byId("hub-delivery-refresh").addEventListener("click", () => loadDeliveryLog().catch((error) => hubMessage(error.message, "error")));
    byId("hub-totp-setup").addEventListener("click", async () => {
      try { const result = await hubApi("/api/client/totp/setup", { method: "POST" }); byId("hub-totp-qr").src = result.qr_code_base64; byId("hub-totp-secret").textContent = result.secret; byId("hub-totp-setup-area").hidden = false; }
      catch (error) { hubMessage(error.message, "error"); }
    });
    byId("hub-totp-enable").addEventListener("click", async () => {
      try { await hubApi("/api/client/totp/enable", { method: "POST", body: JSON.stringify({ code: byId("hub-totp-enable-code").value }) }); byId("hub-totp-setup-area").hidden = true; hubMessage("Authenticator enabled.", "success"); }
      catch (error) { hubMessage(error.message, "error"); }
    });
    byId("hub-totp-disable").addEventListener("click", () => { byId("hub-totp-disable-area").hidden = !byId("hub-totp-disable-area").hidden; });
    byId("hub-totp-disable-confirm").addEventListener("click", async () => {
      try { await hubApi("/api/client/totp/disable", { method: "POST", body: JSON.stringify({ code: byId("hub-totp-disable-code").value }) }); byId("hub-totp-disable-area").hidden = true; hubMessage("Authenticator disabled.", "success"); }
      catch (error) { hubMessage(error.message, "error"); }
    });

    async function startHub() {
      showHubAuth();
      try {
        const config = await hubApi("/api/public-config");
        hub.googleClientId = config.google_client_id;
        if (!hub.googleClientId) {
          byId("hub-auth-error").textContent = "Google Sign-In is not configured. Set GOOGLE_CLIENT_ID on the API server.";
          return;
        }
        let googleAttempts = 0;
        const initializeGoogle = () => {
          if (!window.google || !window.google.accounts || !window.google.accounts.id) {
            googleAttempts += 1;
            if (googleAttempts >= 50) {
              byId("hub-auth-error").textContent = "Google Sign-In could not load. Check your internet connection and reload the page.";
              return;
            }
            window.setTimeout(initializeGoogle, 100);
            return;
          }
          window.google.accounts.id.initialize({
            client_id: hub.googleClientId,
            callback: async (response) => {
              byId("hub-auth-error").textContent = "";
              try {
                const result = await hubApi("/api/auth/client/google", { method: "POST", body: JSON.stringify({ credential: response.credential }) });
                if (result.requires_totp) {
                  hub.challenge = result.challenge_token;
                  byId("hub-totp-challenge").hidden = false;
                } else storeHubSession(result);
              } catch (error) { byId("hub-auth-error").textContent = error.message; }
            }
          });
          window.google.accounts.id.renderButton(byId("google-signin"), { theme: "outline", size: "large", text: "continue_with", shape: "rectangular", width: 300 });
        };
        initializeGoogle();
      } catch (error) { byId("hub-auth-error").textContent = error.message; }
      if (hub.token) showHubDashboard().catch((error) => { clearHubSession(); showHubAuth(); hubMessage(error.message, "error"); });
    }
    startHub();
  </script>
</body>
</html>