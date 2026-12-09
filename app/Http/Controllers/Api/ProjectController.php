<?php

namespace App\Http\Controllers\Api;

use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ProjectController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $projects = $this->scopedQuery($request)
            ->with(['client:id,client_id,full_name', 'investment', 'measurement'])
            ->latest()
            ->get();

        return response()->json($projects);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $project = $this->scopedQuery($request)
            ->with([
                'client',
                'measurement',
                'materials',
                'investment.repaymentSchedules',
                'payments',
                'updates' => fn ($query) => $query->where('client_visible', true),
                'legalDocuments',
            ])
            ->findOrFail($id);

        return response()->json(array_merge($project->toArray(), [
            'total_paid' => $project->totalPaid(),
            'outstanding_balance' => $project->outstandingBalance(),
        ]));
    }

    protected function scopedQuery(Request $request)
    {
        $user = $request->user();
        $query = Project::query();

        if (! $user->isStaff()) {
            $query->where('client_id', $user->client_id ?? 0)
                ->where('client_portal_visible', true);
        }

        return $query;
    }
}
