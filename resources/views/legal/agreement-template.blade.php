<h2 style="text-align:center;">CONSTRUCTION FINANCE AND DEVELOPMENT AGREEMENT</h2>

<p style="text-align:center;">
    Between<br>
    <strong>NURUSSALAM DYNAMIC SERVICES LIMITED</strong> (“the Company”)<br>
    and<br>
    <strong>{{ strtoupper($client?->full_name ?? 'THE CLIENT') }}</strong> (“the Client”)
</p>

<p><strong>Date generated:</strong> {{ $generatedOn->format('jS F, Y') }}<br>
<strong>Project Reference:</strong> {{ $project->project_id }}<br>
<strong>Client Reference:</strong> {{ $client?->client_id }}</p>

<h3>1. The Project</h3>
<p>
    The Company agrees to carry out construction works described as
    <strong>{{ $project->service_type }}</strong> of a <strong>{{ $project->building_type }}</strong>
    at <strong>{{ $project->project_address }}</strong>{{ $project->lga ? ', ' . $project->lga . ' LGA' : '' }}{{ $project->state ? ', ' . $project->state . ' State' : '' }},
    with an approved built area of <strong>{{ $project->approved_area_sqm ?? 'TBC' }} m²</strong>.
</p>

<h3>2. Investment and Contributions</h3>
<p>
    Estimated project cost: <strong>{{ $naira($investment?->estimated_cost ?? 0) }}</strong>.<br>
    Client initial contribution: <strong>{{ $naira($investment?->client_initial_contribution ?? 0) }}</strong>.<br>
    Contractor investment financed by the Company: <strong>{{ $naira($investment?->contractor_investment ?? 0) }}</strong>.
</p>

<h3>3. Profit Margin and Repayment</h3>
<p>
    The agreed profit margin on the contractor investment is <strong>{{ $margin }}%</strong>,
    giving a profit amount of <strong>{{ $naira($investment?->profit_amount ?? 0) }}</strong>
    and a total amount payable of <strong>{{ $naira($investment?->total_amount_payable ?? 0) }}</strong>.
</p>
<p>
    The Client shall repay in <strong>{{ $investment?->repayment_duration_months ?? 0 }} monthly installments</strong>
    of approximately <strong>{{ $naira($investment?->monthly_contribution ?? 0) }}</strong> each,
    commencing after project activation.
</p>

<h3>4. Materials Responsibility</h3>
<p>
    Materials designated as client-supplied are excluded from the contractor investment.
    Materials designated as contractor-supplied are procured by the Company and form part of the financed cost.
    Any change to cost after approval shall be processed only through an approved Variation Order.
</p>

<h3>5. Default</h3>
<p>
    Where the Client fails to pay two (2) or more monthly installments, the Company may issue a
    Notice of Default, followed by a Final Demand, and thereafter pursue any remedy available at law.
</p>

<h3>6. Handover and Defects Liability</h3>
<p>
    On completion and final inspection, the project shall be handed over to the Client. The Company
    shall remain responsible for construction defects notified within the defects liability period.
</p>

<h3>7. Execution</h3>
<p>
    This agreement takes effect only after legal review, approval by the Company's management,
    and digital signature by both parties through the BuildVest 360 platform, which records
    the signatory name, IP address and timestamp as evidence of execution.
</p>
