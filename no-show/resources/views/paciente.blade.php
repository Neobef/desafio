@extends('layout')
@section('contenido')
<div class="card"><h3>{{ $id }}
  @if($inasistencias >= 2)<span class="riesgo">riesgo de inasistencia</span>@endif</h3>
  <p class="mu">Inasistencias en los últimos 90 días: <b>{{ $inasistencias }}</b></p></div>
@if($espera->isNotEmpty())<div class="card"><h3>En lista de espera</h3><table>
  @foreach($espera as $w)<tr><td>{{ $w->especialidad->nombre ?? $w->especialidad_codigo }}</td><td>{{ $w->prioridad }}</td><td>desde {{ $w->fecha_ingreso->format('d-m-Y') }}</td><td>{{ $w->centro_id }}</td><td>{{ $w->activa ? 'activa' : 'ya tiene cupo' }}</td></tr>@endforeach
</table></div>@endif
<div class="card"><h3>Citas en la agenda</h3><table>
  @forelse($citas as $c)<tr><td>{{ $c->inicio->format('d-m-Y H:i') }}</td><td>{{ $c->especialidad->nombre ?? '' }}</td><td>{{ $c->box }}</td><td><span class="p e-{{ $c->estado->value }}">{{ str_replace('_', ' ', $c->estado->value) }}</span></td></tr>@empty<tr><td class="mu">Sin citas en la agenda.</td></tr>@endforelse
</table></div>
<div class="card"><h3>Asistencia de los últimos 6 meses</h3><table>
  @forelse($historial as $h)<tr><td>{{ \Carbon\Carbon::parse($h->fecha)->format('d-m-Y') }}</td><td>{{ str_replace('_', ' ', $h->estado_final) }}</td></tr>@empty<tr><td class="mu">Sin historial.</td></tr>@endforelse
</table></div>
@endsection
