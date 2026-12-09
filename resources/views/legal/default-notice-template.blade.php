<h2 style="text-align:center;">NOTICE OF DEFAULT</h2>

<p><strong>Date:</strong> {{ $generatedOn->format('jS F, Y') }}</p>

<p>
    To: <strong>{{ $client?->full_name }}</strong><br>
    {{ $client?->residential_address }}
</p>

<p>
    Re: <strong>Project {{ $project->project_id }} — {{ $project->building_type }},
    {{ $project->project_address }}</strong>
</p>

<p>
    Our records show that <strong>{{ $missedInstallments }}</strong> monthly installment(s)
    under your Construction Finance Agreement are overdue, and the outstanding balance on
    your account currently stands at <strong>₦{{ number_format($outstanding, 2) }}</strong>.
</p>

<p>
    You are required to regularise your account within <strong>14 days</strong> of the date
    of this notice. Failure to do so may result in a Final Demand and further action as
    provided in your agreement.
</p>

<p>
    If you have already made payment, kindly disregard this notice and forward your evidence
    of payment to the Finance Department.
</p>

<p>
    For: <strong>Nurussalam Dynamic Services Limited</strong><br>
    Legal Department
</p>
