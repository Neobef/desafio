@extends('layout')
@section('contenido')
@forelse($cupos as $q)
@php($pend = $q->ofertaPendiente())
<div class="card">
  <h3>{{ $q->especialidad->nombre ?? $q->especialidad_codigo }} · {{ $q->inicio->format('d-m H:i') }} · {{ $q->box }} <span class="p">{{ $q->estado }}</span></h3>
  @if($pend)
  <div class="msg">Ofrecer a <b>{{ $pend->paciente_id }}</b>: prioridad {{ $pend->prioridad }}, en espera desde {{ $pend->fecha_ingreso->format('d-m-Y') }}.
     Es la primera de {{ $pend->candidatos }} candidatas (prioridad y luego ingreso más antiguo).<br><br>
  @foreach(['acepta' => 'Aceptó', 'rechaza' => 'Rechazó', 'no_contesta' => 'No contestó'] as $valor => $texto)
    <form method="post" action="{{ route('ofertas.responder', $pend) }}">@csrf<input type="hidden" name="respuesta" value="{{ $valor }}"><button>{{ $texto }}</button></form>
  @endforeach
  </div>
  @endif
  @if(isset($fila[$q->id]) && $fila[$q->id]->isNotEmpty())
    <p class="mu">Siguientes en la fila: @foreach($fila[$q->id]->take(5) as $w){{ $w->paciente_id }} ({{ $w->prioridad }}, {{ $w->fecha_ingreso->format('d-m') }}){{ $loop->last ? '' : ', ' }}@endforeach</p>
  @endif
  @if($descartados[$q->id]->isNotEmpty())
    <p class="mu">No se les ofrece este cupo: @foreach($descartados[$q->id] as $x){{ $x['paciente_id'] }} ({{ $x['prioridad'] }}): {{ $x['motivo'] }}{{ $loop->last ? '' : '; ' }}@endforeach</p>
  @endif
  <table><tr><th>Paciente</th><th>Prioridad</th><th>Ofrecida</th><th>Respuesta</th><th>Registró</th></tr>
  @foreach($q->ofertas as $o)<tr><td><a href="{{ route('paciente', $o->paciente_id) }}">{{ $o->paciente_id }}</a></td><td>{{ $o->prioridad }}</td><td>{{ $o->ofrecida_en->format('d-m H:i') }}</td><td>{{ $o->respuesta }}</td><td>{{ $o->registrada_por ?? '—' }}</td></tr>@endforeach
  </table>
</div>
@empty
<div class="card mu">Aún no hay cupos liberados. Cancela una cita con 60 minutos o más de anticipación (la hora actual es simulada arriba).</div>
@endforelse
@endsection
