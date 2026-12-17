@extends('layout')
@section('contenido')
<div class="card nav">
  <a href="{{ route('agenda', ['fecha' => $fecha->copy()->subDay()->toDateString()]) }}">←</a>
  <form method="get" action="{{ route('agenda') }}" style="display:inline">
    <input type="date" name="fecha" value="{{ $fecha->toDateString() }}" onchange="this.form.submit()">
  </form>
  <a href="{{ route('agenda', ['fecha' => $fecha->copy()->addDay()->toDateString()]) }}">→</a>
  <a href="{{ route('agenda') }}">Hoy</a>
  <b>{{ $fecha->format('d-m-Y') }}</b>
  <span class="mu">· {{ $enEspera }} personas en lista de espera · {{ $centro->nombre ?? '' }} (DEIS {{ $centro->codigo_deis ?? '' }}) · {{ $centro?->ubicacion() }}</span>
  <details style="margin-top:8px"><summary>Calendario de {{ $calendario['titulo'] }} <span class="mu">(número rojo = no asistió)</span></summary>
    <p class="nav"><a href="{{ route('agenda', ['fecha' => $calendario['anterior']->toDateString()]) }}">‹ mes anterior</a>
      <a href="{{ route('agenda', ['fecha' => $calendario['siguiente']->toDateString()]) }}">mes siguiente ›</a></p>
    <div class="cal">
      @foreach(['L','M','M','J','V','S','D'] as $l)<span class="h">{{ $l }}</span>@endforeach
      @foreach($calendario['semanas'] as $semana)@foreach($semana as $d)
        <a href="{{ route('agenda', ['fecha' => $d['fecha']->toDateString()]) }}"
           class="{{ $d['delMes'] ? '' : 'fuera' }} {{ $d['fecha']->isSameDay($fecha) ? 'sel' : '' }} {{ $d['fecha']->isSameDay($hoy) ? 'hoy' : '' }}">
          {{ $d['fecha']->day }}<small>{{ $d['noshow'] ?: '' }}</small></a>
      @endforeach @endforeach
    </div>
  </details>
</div>

@foreach($citas as $profesional => $lista)
<div class="card">
  <h3>{{ $profesional }} · {{ $lista->first()->box }} · {{ $lista->first()->especialidad->nombre ?? $lista->first()->especialidad_codigo }}</h3>
  <table>
    <tr><th>Hora</th><th>Paciente</th><th>Consulta</th><th>Estado</th><th>Acciones</th></tr>
    @foreach($lista as $c)
    <tr>
      <td>{{ $c->inicio->format('H:i') }}</td>
      <td><a href="{{ route('paciente', $c->paciente_id) }}" title="{{ $c->identificadorNombre() }}">{{ $c->paciente_id }}</a>
        @if($conteos->get($c->paciente_id, 0) >= 2)<span class="riesgo">riesgo de inasistencia</span>@endif</td>
      <td class="mu">{{ $c->consultaNombre() }}</td>
      <td><span class="p e-{{ $c->estado->value }}">{{ str_replace('_', ' ', $c->estado->value) }}</span></td>
      <td>
        {{-- Solo se muestran los cambios permitidos por R1; el servidor igual los valida. --}}
        @foreach($c->estado->permitidos() as $e)
          <form method="post" action="{{ route('citas.estado', $c) }}">@csrf
            <input type="hidden" name="estado" value="{{ $e->value }}"><button>{{ ['confirmada'=>'Confirmar','llego'=>'Llegó','atendida'=>'Atendida','cancelada'=>'Cancelar','no_asistio'=>'No asistió'][$e->value] }}</button>
          </form>
        @endforeach
      </td>
    </tr>
    @endforeach
  </table>
</div>
@endforeach

@if($citas->isEmpty() && $hist->isNotEmpty())
@php($n = $hist->countBy('estado_final'))
<div class="card"><h3>Historial de asistencia del {{ $fecha->format('d-m-Y') }} <span class="p">solo lectura</span></h3>
  <p class="mu">Este día no tiene agenda detallada; se muestra el resultado final de cada cita (archivo de historial de 6 meses).</p>
  <div class="k">
    <div><b>{{ $n->get('asistio', 0) }}</b><span>asistieron</span></div>
    <div><b>{{ $n->get('no_asistio', 0) }}</b><span>no asistieron</span></div>
    <div><b>{{ $n->get('cancelada', 0) }}</b><span>canceladas</span></div>
  </div>
  <table><tr><th>Paciente</th><th>Resultado</th></tr>
  @foreach($hist as $h)<tr><td><a href="{{ route('paciente', $h->paciente_id) }}">{{ $h->paciente_id }}</a></td><td>{{ str_replace('_', ' ', $h->estado_final) }}</td></tr>@endforeach
  </table>
</div>
@elseif($citas->isEmpty())
<div class="card mu">No hay datos para este día.
  @if($cercano)<a href="{{ route('agenda', ['fecha' => $cercano->toDateString()]) }}">Ir al {{ $cercano->format('d-m-Y') }}</a> (día cercano con datos).
  @else Revisa que corriste <code>php artisan db:seed --class=DatosCsvSeeder</code>.@endif</div>
@endif
@endsection
