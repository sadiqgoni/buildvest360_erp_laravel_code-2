<?php

namespace App\Http\Controllers\Api;

use App\Models\Payment;
use App\Models\Project;
use App\Models\RepaymentSchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class FinanceController extends Controller
{
    public function payments(Request $request, int $projectId): JsonResponse
    {
        $project = $this->findProject($request, $projectId);

        return response()->json([
            'payments' => $project->payments()->latest('payment_date')->get(),
            'total_paid' => $project->totalPaid(),
            'outstanding_balance' => $project->outstandingBalance(),
        ]);
    }

    public function schedule(Request $request, int $projectId): JsonResponse
    {
        $project = $this->findProject($request, $projectId);

        $schedule = RepaymentSchedule::query()
            ->whereHas('investment', fn ($query) => $query->where('project_id', $project->id))
            ->orderBy('installment_number')
            ->get();

        return response()->json($schedule);
    }

    public function storePayment(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless($user->isStaff(), 403, 'Only finance staff can record payments through this endpoint.');

        $data = $request->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'amount_paid' => ['required', 'numeric', 'min:1'],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', 'string'],
            'reference_number' => ['nullable', 'string'],
        ]);

        $payment = Payment::query()->create(array_merge($data, [
            'payment_type' => 'Monthly Contribution',
            'recorded_by' => $user->name,
            'status' => 'Confirmed',
        ]));

        return response()->json($payment->fresh(), 201);
    }

    protected function findProject(Request $request, int $projectId): Project
    {
        $user = $request->user();
        $query = Project::query();

        if (! $user->isStaff()) {
            $query->where('client_id', $user->client_id ?? 0);
        }

        return $query->findOrFail($projectId);
    }
}
