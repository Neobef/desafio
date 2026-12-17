@extends('layout')
@section('contenido')
<div class="card">Día:
  <select onchange="location='{{ route('agenda') }}?fecha='+this.value">
    @foreach($dias as $d)<option value="{{ $d }}" @selected($d === $fecha)>{{ \Carbon\Carbon::parse($d)->format('d-m-Y') }}</option>@endforeach
  </select>
  <span class="mu">· {{ $enEspera }} personas en lista de espera · {{ $centro->nombre ?? '' }}, DEIS {{ $centro->codigo_deis ?? '' }}</span>
</div>
@forelse($citas as $profesional => $lista)
<div class="card">
  <h3>{{ $profesional }} · {{ $lista->first()->box }} · {{ $lista->first()->especialidad->nombre ?? $lista->first()->especialidad_codigo }}</h3>
  <table>
    <tr><th>Hora</th><th>Paciente</th><th>Estado</th><th>Acciones</th></tr>
    @foreach($lista as $c)
    <tr>
      <td>{{ $c->inicio->format('H:i') }}</td>
      <td>{{ $c->paciente_id }} @if($conteos->get($c->paciente_id, 0) >= 2)<span class="riesgo">riesgo de inasistencia</span>@endif</td>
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
@empty
<div class="card mu">No hay citas cargadas para este día. Revisa que corriste <code>php artisan db:seed --class=DatosCsvSeeder</code>.</div>
@endforelse
@endsection
