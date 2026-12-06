<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; }
  h1 { font-size: 20px; margin: 0; color: #24247f; }
  .muted { color: #64748b; }
  table { width: 100%; border-collapse: collapse; margin-top: 8px; }
  th, td { border-bottom: 1px solid #e2e8f0; padding: 4px 6px; text-align: left; }
  th { background: #f1f5f9; }
  .dot { display: inline-block; width: 9px; height: 9px; border-radius: 5px; margin-right: 4px; }
  .legend span { margin-right: 14px; }
</style>
</head>
<body>
  <h1>Territorio {{ $territory->number }} · {{ $territory->name }}</h1>
  <div class="muted">
    @if($territory->neighborhood) Barrio: {{ $territory->neighborhood->name }} · @endif
    Último trabajo: {{ $territory->last_worked_at?->format('d/m/Y') ?? 'nunca' }} ·
    Avance del ciclo: {{ $stats['progress'] }}% ({{ $stats['complete_blocks'] }} de {{ $stats['total_blocks'] }} manzanas)
  </div>
  <div class="legend" style="margin:8px 0">
    <span><i class="dot" style="background:#86efac"></i>Trabajada recientemente</span>
    <span><i class="dot" style="background:#fde68a"></i>Hace tiempo / parcial</span>
    <span><i class="dot" style="background:#fca5a5"></i>Pendiente</span>
  </div>
  @if($svg) {!! $svg !!} @else <p class="muted">Este territorio aún no tiene manzanas dibujadas.</p> @endif

  <h3>Manzanas</h3>
  <table>
    <tr><th>Código</th><th>Barrio</th><th>Último trabajo</th><th>Ciclo actual</th><th>Notas</th></tr>
    @foreach($blocks as $b)
      <tr>
        <td>{{ $b->code }}</td><td>{{ $b->neighborhood?->name }}</td>
        <td>{{ $b->last_worked_at?->format('d/m/Y') ?? '—' }}</td>
        <td>{{ ['complete' => 'Completa', 'partial' => 'Parcial', 'pending' => 'Pendiente'][$b->cycle_status] }}</td>
        <td>{{ $b->notes }}</td>
      </tr>
    @endforeach
  </table>

  @if($doNotVisit->count())
    <h3>No visitar</h3>
    <table>
      <tr><th>Dirección</th><th>Motivo</th></tr>
      @foreach($doNotVisit as $d)<tr><td>{{ $d->address }}</td><td>{{ $d->reason }}</td></tr>@endforeach
    </table>
  @endif
</body>
</html>
