@extends('admin.layout')

@section('admin-content')
<div class="admin-head">
	<div>
		<h1>Estado de la base de datos</h1>
		<div class="admin-muted">Diagnóstico básico y gestión de copias de seguridad.</div>
	</div>
	<span class="admin-badge {{ $db['state'] === 'estable' ? 'good' : ($db['state'] === 'preventivo' ? 'warn' : 'bad') }}">{{ ucfirst($db['state']) }}</span>
</div>

<div class="admin-cards">
	<section class="admin-card"><small>Estado</small><strong>{{ ucfirst($db['state']) }}</strong><p class="admin-muted">{{ $db['message'] }}</p></section>
	<section class="admin-card"><small>Conexión configurada</small><strong>{{ $db['connection'] }}</strong><p class="admin-muted">Driver de Laravel</p></section>
</div>

<section class="admin-panel">
	<h2>Copia de seguridad PostgreSQL</h2>
	<p>Las copias se guardan en <code>storage/app/private/PostgreSQL</code> (no son públicas). Puedes crear una copia manual o descargar una existente. El archivo <code>.dump</code> es un respaldo de PostgreSQL: no se abre como documento de texto; para inspeccionar o restaurar su contenido se usa <code>pg_restore</code> o pgAdmin.</p>
	<p class="admin-muted">Programación automática: todos los días a las 02:00. El programador de Laravel debe estar activo para que se ejecute.</p>
	<form method="POST" action="{{ route('admin.database.backup') }}">
		@csrf
		<button class="admin-btn" type="submit">Crear copia ahora</button>
	</form>
</section>

<section class="admin-panel" style="margin-top:18px">
	<h2>Copias existentes</h2>
	<div class="admin-table-wrap">
		<table class="admin-table">
			<thead><tr><th>Archivo privado</th><th>Fecha</th><th>Tamaño</th><th>Acción</th></tr></thead>
			<tbody>
			@forelse ($backups as $file)
				<tr><td>{{ basename($file) }}</td><td>{{ date('d/m/Y H:i:s', Storage::disk('local')->lastModified($file)) }}</td><td>{{ number_format(Storage::disk('local')->size($file) / 1024, 1) }} KB</td><td><a class="admin-btn alt" href="{{ route('admin.database.download', ['filename' => basename($file)]) }}">Descargar copia</a></td></tr>
			@empty
				<tr><td colspan="4">Todavía no hay copias PostgreSQL guardadas.</td></tr>
			@endforelse
			</tbody>
		</table>
	</div>
</section>
@endsection
