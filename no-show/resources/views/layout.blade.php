<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>No-show · Agenda</title>
<style>
:root{--bg:#f6f7f9;--card:#fff;--tx:#1b2430;--mu:#667085;--br:#e2e6ec;--ac:#0b6e6e;--ok:#1a7f4b;--bad:#b42318;--warn:#b54708}
@media (prefers-color-scheme:dark){:root{--bg:#12171d;--card:#1b222b;--tx:#e8edf3;--mu:#9aa5b3;--br:#2c3641;--ac:#4fc3c3;--ok:#5fd08d;--bad:#ff8a80;--warn:#f6b26b;color-scheme:dark}}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--tx);font:15px/1.4 system-ui,-apple-system,Segoe UI,sans-serif}
header{background:var(--card);border-bottom:1px solid var(--br)}
.top{max-width:1000px;margin:auto;padding:12px 16px;display:flex;flex-wrap:wrap;gap:10px;align-items:center}
.top b{font-size:17px;margin-right:8px}
input,select{background:var(--bg);color:var(--tx);border:1px solid var(--br);border-radius:6px;padding:5px 7px;font:inherit}
nav{max-width:1000px;margin:auto;padding:8px 16px;display:flex;gap:4px;flex-wrap:wrap}
nav a{border:1px solid var(--br);background:var(--card);color:var(--tx);padding:6px 12px;border-radius:16px;text-decoration:none}
nav a.on{background:var(--ac);color:#fff;border-color:var(--ac)}
main{max-width:1000px;margin:auto;padding:0 16px 24px}
.card{background:var(--card);border:1px solid var(--br);border-radius:10px;padding:12px;margin:10px 0;overflow-x:auto}
.card h3{margin:0 0 8px;font-size:15px}
table{border-collapse:collapse;width:100%}td,th{padding:5px 8px;border-bottom:1px solid var(--br);text-align:left;font-size:14px;white-space:nowrap}th{color:var(--mu);font-weight:600;font-size:12px}
form{display:inline}button{cursor:pointer;border:1px solid var(--br);background:var(--bg);color:var(--tx);border-radius:6px;padding:3px 8px;margin-right:4px;font-size:13px}button:hover{border-color:var(--ac)}
.msg{margin:10px 0;padding:8px 12px;border-radius:8px;background:var(--card);border-left:4px solid var(--ac)}.msg.err{border-color:var(--bad)}
.p{padding:1px 8px;border-radius:10px;font-size:12px;border:1px solid var(--br)}
.e-agendada{color:var(--mu)}.e-confirmada{color:var(--ac)}.e-llego,.e-atendida{color:var(--ok)}.e-cancelada{color:var(--bad)}.e-no_asistio{color:var(--warn)}
.riesgo{color:var(--bad);border:1px solid var(--bad);margin-left:6px;font-size:11px;padding:0 6px;border-radius:8px}
.k{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px}.k div{background:var(--bg);border:1px solid var(--br);border-radius:10px;padding:10px}.k b{font-size:24px;display:block}.k span{color:var(--mu);font-size:12px}
.mu{color:var(--mu)}
.cal{display:grid;grid-template-columns:repeat(7,1fr);gap:4px;max-width:420px}.cal a,.cal span.h{text-align:center;padding:4px 0;border-radius:6px;text-decoration:none;color:var(--tx);font-size:13px;border:1px solid transparent}.cal span.h{color:var(--mu);font-size:11px}
.cal a.fuera{opacity:.35}.cal a.sel{background:var(--ac);color:#fff}.cal a.hoy{border-color:var(--ac)}.cal small{display:block;color:var(--bad);font-size:10px;min-height:12px}.cal a.sel small{color:#fff}
.nav a,.nav button{display:inline-block;border:1px solid var(--br);background:var(--bg);color:var(--tx);border-radius:6px;padding:3px 10px;text-decoration:none;margin-right:4px}
</style>
</head>
<body>
<header><div class="top">
  <b>No-show · Agenda</b>
  {{-- No hay login real: se elige la secretaria en una lista y se guarda al cambiarla. --}}
  <form method="post" action="{{ route('reloj') }}">@csrf
    <label class="mu">Secretaria
      <select name="secretaria" onchange="this.form.submit()">@foreach(['Secretaria 1','Secretaria 2'] as $s)<option @selected(session('secretaria')===$s)>{{ $s }}</option>@endforeach</select>
    </label>
  </form>
</div></header>
<nav>
  @foreach(['agenda' => 'Agenda', 'cupos' => 'Cupos y ofertas', 'espera' => 'Lista de espera', 'panel' => 'Panel y recordatorios'] as $ruta => $texto)
    <a href="{{ route($ruta) }}" class="{{ request()->routeIs($ruta) ? 'on' : '' }}">{{ $texto }}</a>
  @endforeach
</nav>
<main>
  @if(session('ok'))<div class="msg">{{ session('ok') }}</div>@endif
  @if(session('error'))<div class="msg err">{{ session('error') }}</div>@endif
  @yield('contenido')
</main>
</body>
</html>
