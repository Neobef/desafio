@extends('layout')
@section('contenido')
<div class="card"><h3>Panel de la jefa</h3>
  <div class="k">
    <div><b>{{ $r['cupos_liberados'] }}</b><span>cupos liberados</span></div>
    <div><b>{{ $r['cupos_recuperados'] }}</b><span>cupos recuperados</span></div>
    <div><b>{{ $r['tasa_recuperacion'] !== null ? $r['tasa_recuperacion'].'%' : '—' }}</b><span>tasa de recuperación</span></div>
    <div><b>{{ $r['cupos_sin_candidatos'] }}</b><span>sin candidatos</span></div>
  </div>
</div>
<div class="card"><h3>Por qué se pierden</h3>
  <div class="k">
    <div><b>{{ $r['citas_canceladas'] }}</b><span>canceladas</span></div>
    <div><b>{{ $r['citas_no_asistio'] }}</b><span>no asistió</span></div>
    <div><b>{{ $r['ofertas']['rechaza'] ?? 0 }}</b><span>ofertas rechazadas</span></div>
    <div><b>{{ $r['ofertas']['no_contesta'] ?? 0 }}</b><span>sin respuesta</span></div>
  </div>
</div>
@php($h = $r['historial_6m'])
<div class="card"><h3>Últimos 6 meses (historial de asistencia)</h3>
  <div class="k">
    <div><b>{{ $h->get('asistio', 0) }}</b><span>asistieron</span></div>
    <div><b>{{ $h->get('no_asistio', 0) }}</b><span>no asistieron</span></div>
    <div><b>{{ $h->get('cancelada', 0) }}</b><span>canceladas</span></div>
    <div><b>{{ $h->sum() ? round(($h->get('no_asistio', 0) + $h->get('cancelada', 0)) * 100 / $h->sum()).'%' : '—' }}</b><span>de citas perdidas</span></div>
  </div>
</div>
<div class="card"><h3>Recordatorios: a quién llamar primero</h3>
  <div class="mu">Orden: más inasistencias en 90 días, luego sin confirmar, luego la hora más próxima.</div>
  <table><tr><th>#</th><th>Paciente</th><th>Cita</th><th>Inasist. 90 d</th><th>Estado</th></tr>
  @foreach($recordatorios as $i => $x)<tr><td>{{ $i + 1 }}</td><td><a href="{{ route('paciente', $x['cita']->paciente_id) }}">{{ $x['cita']->paciente_id }}</a> @if($x['inasistencias'] >= 2)<span class="riesgo">riesgo</span>@endif</td><td>{{ $x['cita']->inicio->format('d-m H:i') }}</td><td>{{ $x['inasistencias'] }}</td><td><span class="p e-{{ $x['cita']->estado->value }}">{{ $x['cita']->estado->value }}</span></td></tr>@endforeach
  </table>
</div>
<div class="card"><h3>Historial de ofertas</h3>
  <table><tr><th>Cupo</th><th>Paciente</th><th>Ofrecida</th><th>Respuesta</th><th>Registró</th></tr>
  @forelse($ofertas as $o)<tr><td>{{ $o->cupo_id }}</td><td>{{ $o->paciente_id }}</td><td>{{ $o->ofrecida_en->format('d-m H:i') }}</td><td>{{ $o->respuesta }}</td><td>{{ $o->registrada_por ?? '—' }}</td></tr>@empty<tr><td colspan="5" class="mu">Sin ofertas todavía.</td></tr>@endforelse
  </table>
</div>
@endsection
