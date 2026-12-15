<!DOCTYPE html>
<html>
<head>
    <title>QuerySpy Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: sans-serif; padding: 2rem; }
        input, button {
            padding: 0.4rem 0.6rem;
            margin-right: 0.5rem;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        button {
            background-color: #2d6cdf;
            color: white;
            cursor: pointer;
        }
        button:hover {
            background-color: #1b4fab;
        }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { padding: 0.5rem; border: 1px solid #ccc; text-align: left; vertical-align: top; }
        th { background: #f8f8f8; }
        tr:hover { background: #f4f4f4; }
        code { font-family: monospace; background: #f4f4f4; padding: 2px 4px; border-radius: 3px; }
        .filters { display: flex; flex-wrap: wrap; align-items: end; gap: .75rem; margin-bottom: 1.5rem; }
        .filter-field { display: grid; gap: .35rem; color: #475569; font-size: .85rem; font-weight: 600; }
        .filter-field input, .filter-field select { box-sizing: border-box; height: 2.5rem; margin: 0; padding: .5rem .75rem; border: 1px solid #cbd5e1; border-radius: 6px; background: white; color: #1e293b; font: inherit; font-weight: 400; }
        .filter-field input:focus, .filter-field select:focus, .filters button:focus-visible, .pagination a:focus-visible { outline: 2px solid #2d6cdf; outline-offset: 2px; }
        .filters button { height: 2.5rem; margin: 0; padding: 0 1rem; border: 0; border-radius: 6px; font-weight: 600; }
        .reset-link { align-self: center; color: #475569; font-size: .9rem; }
        .pagination { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .75rem; margin-top: 1rem; color: #64748b; font-size: .875rem; }
        .pagination-links { display: flex; flex-wrap: wrap; gap: .35rem; align-items: center; }
        .pagination a, .pagination .page-current, .pagination .page-disabled, .pagination .page-dots { display: inline-flex; min-width: 2.25rem; height: 2.25rem; box-sizing: border-box; align-items: center; justify-content: center; padding: 0 .65rem; border: 1px solid #cbd5e1; border-radius: 6px; color: #334155; text-decoration: none; }
        .pagination a:hover { background: #eff6ff; border-color: #93b4ec; }
        .pagination .page-current { background: #2d6cdf; border-color: #2d6cdf; color: white; font-weight: 600; }
        .pagination .page-disabled { color: #94a3b8; background: #f8fafc; }
        .pagination .page-dots { border-color: transparent; }
        /* Dashboard theme */
        * { box-sizing: border-box; }
        body { margin: 0; padding: 0; color: #e8edf6; background: radial-gradient(ellipse at 75% -20%, #1b2940, transparent 46%), #0b1019; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        .topbar { border-bottom: 1px solid #253044; background: #0d131e; }
        .topbar-inner { max-width: 1500px; margin: auto; padding: 18px 32px; display: flex; align-items: center; gap: 12px; }
        .brand-icon { display: grid; place-items: center; width: 36px; height: 36px; border-radius: 11px; background: #a7f3d0; color: #0c3028; font-weight: 800; font-size: 19px; }
        .brand { font-size: 15px; font-weight: 750; } .brand small { display: block; margin-top: 2px; color: #8492a8; font-size: 10px; letter-spacing: .12em; text-transform: uppercase; }
        main { max-width: 1500px; padding: 48px 32px 72px; margin: auto; }
        .eyebrow { color: #8be2bc; font-size: 11px; letter-spacing: .15em; font-weight: 750; text-transform: uppercase; }
        h1 { margin: 10px 0 8px; font-size: clamp(28px, 3vw, 40px); letter-spacing: -.045em; }
        .subtitle { margin: 0; color: #9aa8bb; line-height: 1.6; font-size: 14px; }
        .panel { margin-top: 30px; border: 1px solid #283449; border-radius: 16px; background: #111a28; box-shadow: 0 20px 60px #0002; overflow: hidden; }
        .panel-heading { display: flex; justify-content: space-between; align-items: center; gap: 16px; padding: 24px 24px 0; }
        .panel-heading h2 { margin: 0; font-size: 16px; } .panel-heading p { margin: 6px 0 0; color: #8797ad; font-size: 13px; }
        .count { color: #a7f3d0; background: #183c36; padding: 6px 10px; border-radius: 99px; white-space: nowrap; font-size: 12px; font-weight: 650; }
        .filters { gap: 12px; padding: 24px; margin: 0; } .filter-field { color: #a9b5c6; font-size: 11px; letter-spacing: .04em; text-transform: uppercase; flex: 1 1 145px; } .filter-field:first-child { flex-grow: 1.6; }
        .filter-field input, .filter-field select { width: 100%; height: 42px; padding: 0 12px; border: 1px solid #344258; border-radius: 8px; background: #0c1421; color: #e5ebf5; font: 400 13px sans-serif; }
        .filter-field input::placeholder { color: #718198; }
        .filter-field input:focus, .filter-field select:focus, a:focus-visible, button:focus-visible { outline: 2px solid #8be2bc; outline-offset: 2px; }
        .filters button { height: 42px; padding: 0 20px; background: #a7f3d0; color: #10382e; font-weight: 700; } .filters button:hover { background: #c3f9df; }
        .reset-link { align-self: end; display: grid; place-items: center; height: 42px; padding: 0 8px; color: #a5b3c5; text-decoration: none; }
        .table-wrap { width: 100%; overflow-x: auto; border-top: 1px solid #283449; }
        table { margin: 0; font-size: 13px; } th { padding: 14px 18px; border: 0; background: #162131; color: #8fa0b6; font-size: 10px; letter-spacing: .09em; text-transform: uppercase; white-space: nowrap; }
        td { padding: 17px 18px; border: 0; border-top: 1px solid #263246; color: #b6c2d1; line-height: 1.5; } tr:hover { background: #172335; }
        .duration { color: #f5c984; font-weight: 700; white-space: nowrap; } .date { white-space: nowrap; }
        code { color: #d7e9ef; background: transparent; padding: 0; font: 12px/1.65 ui-monospace, SFMono-Regular, Menlo, monospace; overflow-wrap: anywhere; }
        .sql-cell { min-width: 240px; max-width: 460px; } .suggestion { min-width: 200px; color: #94a5b9; }
        .route-summary { margin: 0 24px 24px; border: 1px solid #344258; border-radius: 10px; overflow: hidden; }
        .route-summary h3 { margin: 18px 18px 0; font-size: 14px; }
        .route-summary p { margin: 8px 18px 16px; color: #a9b5c6; font-size: 12px; line-height: 1.5; }
        .copy-sql { display: block; margin: 10px 0 0; padding: 5px 9px; border: 1px solid #40516a; border-radius: 6px; background: #192638; color: #c4d2e2; font-size: 11px; font-weight: 600; }
        .copy-sql[hidden] { display: none; } .copy-sql:hover { background: #263a50; color: #fff; }
        .copy-status { display: block; margin-top: 5px; color: #a7f3d0; font-size: 11px; }
        .detail-link { display: inline-block; margin-top: 6px; color: #a7f3d0; font-size: 12px; text-decoration: none; } .detail-link:hover { text-decoration: underline; }
        .detail-sql { margin: 20px 24px; padding: 16px; border: 1px solid #344258; border-radius: 8px; background: #0c1421; }
        .badge { display: inline-block; padding: 4px 8px; border-radius: 6px; background: #3a3023; color: #f0c484; font-size: 11px; font-weight: 700; white-space: nowrap; } .badge.n-plus-one { background: #3b2940; color: #e6b4ed; }
        .pagination { padding: 20px 24px; margin: 0; border-top: 1px solid #283449; color: #94a5b9; } .pagination a, .pagination .page-current, .pagination .page-disabled { border-color: #344258; color: #c5d0df; } .pagination a:hover { background: #25364a; } .pagination .page-current { background: #a7f3d0; border-color: #a7f3d0; color: #10382e; } .pagination .page-disabled { color: #627186; background: transparent; }
        .empty { padding: 56px 24px; text-align: center; border-top: 1px solid #283449; } .empty strong { color: #e3eaf3; } .empty p { margin: 8px 0 0; color: #91a1b5; font-size: 13px; }
        @media (max-width: 650px) { .topbar-inner { padding: 16px 20px; } main { padding: 34px 16px 48px; } .panel-heading { padding: 20px 18px 0; } .filters { padding: 20px 18px; } .filter-field { flex-basis: 100%; } .filters button { flex: 1; } .pagination { padding: 18px; } }
    </style>
</head>
<body>

<header class="topbar"><div class="topbar-inner"><span class="brand-icon" aria-hidden="true">Q</span><div class="brand">QuerySpy<small>Database profiler</small></div></div></header>
<main>
<div class="eyebrow">Performance / Overview</div>
<h1>Query activity</h1>
<p class="subtitle">Find slow queries and repeated patterns in your application.</p>
@yield('content')
</main>

</body>
</html>
