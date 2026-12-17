@extends('layout')
@section('contenido')
<div class="card">Especialidad:
  <select onchange="location='{{ route('espera') }}'+(this.value?'?esp='+this.value:'')">
    <option value="">Todas</option>
    @foreach($especialidades as $e)<option value="{{ $e->codigo }}" @selected((string)$esp === (string)$e->codigo)>{{ $e->nombre }} ({{ $e->codigo }})</option>@endforeach
  </select>
  <span class="mu">· {{ $lista->count() }} personas · orden de oferta: prioridad y luego ingreso más antiguo</span>
</div>
<div class="card">
  <table>
    <tr><th>Paciente</th><th>Especialidad</th><th>Prioridad</th><th>Ingreso</th><th>Centro</th></tr>
    @forelse($lista as $w)
    <tr>
      <td><a href="{{ route('paciente', $w->paciente_id) }}">{{ $w->paciente_id }}</a> @if($conteos->get($w->paciente_id, 0) >= 2)<span class="riesgo">riesgo de inasistencia</span>@endif</td>
      <td>{{ $w->especialidad->nombre ?? $w->especialidad_codigo }}</td>
      <td>{{ $w->prioridad }}</td><td>{{ $w->fecha_ingreso->format('d-m-Y') }}</td><td>{{ $w->centro_id }}</td>
    </tr>
    @empty
    <tr><td colspan="5" class="mu">Sin datos. Corre <code>php artisan db:seed --class=DatosCsvSeeder</code>.</td></tr>
    @endforelse
  </table>
</div>
@endsection
