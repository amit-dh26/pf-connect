<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="color-scheme" content="light"><title>@yield('title', 'Workspace') · PFConnect</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"><script src="{{ asset('js/app.js') }}" defer></script></head>
<body>
<div class="app-shell">
<aside class="sidebar">
<a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">pf<span>↗</span></span><span>PFConnect<small>PAYROLL & COMPLIANCE</small></span></a>
<div class="workspace-label">YOUR WORKSPACE</div>
<a class="nav-item {{ request()->routeIs('dashboard', 'companies.*') ? 'selected' : '' }}" href="{{ route('dashboard') }}"><span class="nav-icon">▦</span> Companies <span class="nav-arrow">↗</span></a>
@if(isset($company) && $company->exists)
<div class="company-context"><span class="context-dot"></span><div>{{ $company->name }}<small>{{ $company->code }} @if($company->is_demo) · DEMO DATA @endif</small></div></div>
<a class="nav-item {{ request()->routeIs('employees.*') ? 'selected' : '' }}" href="{{ route('employees.index', $company) }}"><span class="nav-icon">♧</span> Employee Master</a>
<a class="nav-item {{ request()->routeIs('monthly-inputs.*') ? 'selected' : '' }}" href="{{ route('monthly-inputs.index', $company) }}"><span class="nav-icon">▤</span> Monthly transactions</a>
<a class="nav-item {{ request()->routeIs('pf-review.*') ? 'selected' : '' }}" href="{{ route('pf-review.index', $company) }}"><span class="nav-icon">◈</span> PF contribution review</a>
<a class="nav-item {{ request()->routeIs('pf-approvals.*') ? 'selected' : '' }}" href="{{ route('pf-approvals.index', $company) }}"><span class="nav-icon">✓</span> PF month approval</a>
<a class="nav-item {{ request()->routeIs('ecr-exports.*') ? 'selected' : '' }}" href="{{ route('ecr-exports.index', $company) }}"><span class="nav-icon">⇩</span> ECR files</a>
<a class="nav-item {{ request()->routeIs('reports.*') ? 'selected' : '' }}" href="{{ route('reports.employees', $company) }}"><span class="nav-icon">▥</span> Employee register</a>
<a class="nav-item {{ request()->routeIs('master-records.*') ? 'selected' : '' }}" href="{{ route('master-records.index', [$company, 'state']) }}"><span class="nav-icon">▦</span> Master lists</a>
<a class="nav-item" href="{{ route('companies.edit', $company) }}"><span class="nav-icon">⚙</span> Company details</a>
@endif
<div class="workspace-label upcoming-label">NEXT IN DEVELOPMENT</div>

<div class="nav-item muted"><span class="nav-icon">◈</span> Portal acknowledgements</div>

<div class="sidebar-note"><span class="note-symbol">↳</span><strong>Your data stays here.</strong><p>Designed for independent, offline Windows installations.</p><span class="build-tag">DEVELOPMENT BUILD · 0.5</span></div>
<div class="profile"><span class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span><div>{{ auth()->user()->name }}<small>Local account</small></div><form method="post" action="{{ route('logout') }}">@csrf<button class="icon-button" aria-label="Sign out" title="Sign out">⇥</button></form></div>
</aside>
<div class="main-shell">
<header class="topbar"><span class="breadcrumb">Workspace <span>/</span> @yield('title', 'Companies')</span><div class="topbar-right"><span class="local-badge"><i></i> Local workspace</span><span class="date-label">{{ now()->format('d M Y') }}</span></div></header>
<nav class="legacy-menu" aria-label="Application menu">
<details><summary>File</summary><div class="menu-panel"><a href="{{ route('dashboard') }}">Company Master</a><a href="{{ route('companies.create') }}">New company</a>@if(isset($company) && $company->exists)@foreach(config('master_lists') as $type => $label)<a href="{{ route('master-records.index', [$company, $type]) }}">{{ $label }}</a>@endforeach<a href="{{ route('employees.index', $company) }}">Browse Employee Master</a><a href="{{ route('employees.create', $company) }}">Employee Master · new</a>@endif</div></details>
<details><summary>Transactions</summary><div class="menu-panel">@if(isset($company) && $company->exists)<a href="{{ route('monthly-inputs.index', $company) }}">Monthly attendance & wages</a><a href="{{ route('pf-review.index', $company) }}">PF contribution review</a><a href="{{ route('pf-approvals.index', $company) }}">PF month approval</a><a href="{{ route('ecr-exports.index', $company) }}">ECR validation & files</a>@else<a href="{{ route('dashboard') }}">Select a company first</a>@endif</div></details><details><summary>Reports</summary><div class="menu-panel">@if(isset($company) && $company->exists)<a href="{{ route('reports.employees', $company) }}">Employee register</a>@else<a href="{{ route('dashboard') }}">Select a company first</a>@endif</div></details><span class="menu-unavailable" title="Scheduled for a later milestone">Utilities</span><a href="{{ isset($company) && $company->exists ? route('companies.edit', $company) : route('companies.create') }}">Setup</a><details><summary>Help</summary><div class="menu-panel help-panel"><strong>PFConnect · foundation build</strong><p>Company and employee entry, the employee register, and monthly attendance/wage inputs are available. Standard capped PF review calculations are available from October 2026. PF month approval and correction history are available. Local ECR validation and text export are available. Net-pay payroll, portal submission, backup/restore, and Windows runtime provisioning are still in development.</p><p>Use Tab to move between fields. Required fields are marked *.</p></div></details>
<span class="menu-caption">FAMILIAR WORKFLOWS. A FRESH START.</span></nav>
<main id="main-content">
@if(session('success'))<div class="alert success" role="status"><span>✓</span> {{ session('success') }}</div>@endif
@if($errors->any())<div class="alert error" role="alert"><strong>Please check your entries.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('content')
</main><footer class="footer"><span>PFConnect <span class="footer-dot">·</span> Foundation release</span><span>Master records · Reports · Monthly inputs</span></footer>
</div></div></body></html>
