<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CaseReport;
use App\Models\CitizenRequest;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        if (Schema::hasTable('admin_audits')) {
            $query = DB::table('admin_audits')
                ->leftJoin('users', 'users.id', '=', 'admin_audits.user_id')
                ->select('admin_audits.*', 'users.nombre', 'users.apellido');
            if ($request->filled('q')) {
                $term = '%'.$request->query('q').'%';
                $query->where(fn ($builder) => $builder->where('action', 'like', $term)
                    ->orWhere('detail', 'like', $term));
            }
            $items = $query->latest('admin_audits.created_at')->paginate(25)->withQueryString();
        } else {
            $items = new LengthAwarePaginator([], 0, 25, 1, [
                'path' => $request->url(),
                'query' => $request->query(),
            ]);
        }

        return view('admin.activity-audit', [
            'items' => $items,
            'recentUsers' => User::with('roles')->latest()->take(8)->get(),
            'recentRequests' => CitizenRequest::with(['requestType', 'requestStatus'])->latest()->take(8)->get(),
            'recentReports' => CaseReport::latest()->take(8)->get(),
            'recentTickets' => SupportTicket::latest()->take(8)->get(),
        ]);
    }
}
