<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminReplyTicketRequest;
use App\Models\PortalNotification;
use App\Models\SupportTicket;
use App\Services\AdminAuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SupportTicket::class);
        $query = SupportTicket::with('user');
        if ($request->filled('estado')) {
            $query->where('estado', $request->query('estado'));
        }
        if ($request->filled('q')) {
            $term = '%'.$request->query('q').'%';
            $query->where(fn ($builder) => $builder->where('numero_ticket', 'like', $term)
                ->orWhere('asunto', 'like', $term));
        }

        return view('admin.tickets', ['items' => $query->latest()->paginate(15)->withQueryString()]);
    }

    public function reply(
        AdminReplyTicketRequest $request,
        SupportTicket $ticket,
        AdminAuditLogger $auditLogger,
    ): RedirectResponse {
        Gate::authorize('reply', $ticket);
        $data = $request->validated();
        if (Schema::hasColumn('support_tickets', 'respuesta')) {
            $ticket->respuesta = $data['respuesta'];
        }
        $ticket->estado = $data['estado'];
        $ticket->save();
        PortalNotification::create([
            'user_id' => $ticket->user_id,
            'titulo' => 'Actualización de soporte',
            'mensaje' => 'Tu ticket '.$ticket->numero_ticket.' recibió una respuesta.',
            'tipo' => 'soporte',
            'url' => route('ciudadano.soporte'),
        ]);
        $auditLogger->record($request, 'ticket_respondido', $ticket->numero_ticket);

        return back()->with('status', 'Respuesta guardada y notificación enviada.');
    }
}
