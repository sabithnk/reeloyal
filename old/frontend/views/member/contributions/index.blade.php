@extends('layouts.member')

@section('content')
<div class="container-fluid">
    <!-- Page Title -->
    <div class="row">
        <div class="col-12">
            <div class="page-title-box d-flex align-items-center justify-content-between">
                <h4 class="mb-0">My Contributions</h4>
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('member.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">Contributions</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Contribution Summary -->
    <div class="row">
        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-muted mb-3">Total Contributions</h6>
                            <h2 class="mb-0">${{ number_format($memberStats['total_amount'], 2) }}</h2>
                            <p class="text-muted mb-0">
                                {{ $memberStats['total_contributions'] }} contributions
                            </p>
                        </div>
                        <div class="flex-shrink-0">
                            <div class="avatar-sm">
                                <span class="avatar-title bg-primary rounded-circle">
                                    <i class="fas fa-dollar-sign"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-muted mb-3">Pending Contributions</h6>
                            <h2 class="mb-0">{{ $memberStats['pending_contributions'] }}</h2>
                            <p class="text-muted mb-0">
                                ${{ number_format($memberStats['pending_amount'], 2) }} total
                            </p>
                        </div>
                        <div class="flex-shrink-0">
                            <div class="avatar-sm">
                                <span class="avatar-title bg-warning rounded-circle">
                                    <i class="fas fa-clock"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-muted mb-3">Completed Contributions</h6>
                            <h2 class="mb-0">{{ $memberStats['completed_contributions'] }}</h2>
                            <p class="text-muted mb-0">
                                ${{ number_format($memberStats['completed_amount'], 2) }} total
                            </p>
                        </div>
                        <div class="flex-shrink-0">
                            <div class="avatar-sm">
                                <span class="avatar-title bg-success rounded-circle">
                                    <i class="fas fa-check"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-muted mb-3">Tax Deductible</h6>
                            <h2 class="mb-0">${{ number_format($memberStats['tax_deductible_amount'], 2) }}</h2>
                            <p class="text-muted mb-0">
                                {{ $memberStats['tax_deductible_contributions'] }} contributions
                            </p>
                        </div>
                        <div class="flex-shrink-0">
                            <div class="avatar-sm">
                                <span class="avatar-title bg-info rounded-circle">
                                    <i class="fas fa-file-invoice-dollar"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Contribution History -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title mb-4">Contribution History</h4>

                    <!-- Filters -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <form id="filterForm" class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">Type</label>
                                    <select class="form-select" name="type">
                                        <option value="">All Types</option>
                                        @foreach($contributionTypes as $type)
                                        <option value="{{ $type->id }}">{{ $type->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Status</label>
                                    <select class="form-select" name="status">
                                        <option value="">All Statuses</option>
                                        <option value="pending">Pending</option>
                                        <option value="completed">Completed</option>
                                        <option value="failed">Failed</option>
                                        <option value="refunded">Refunded</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Date Range</label>
                                    <input type="text" class="form-control daterange" name="date_range">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">&nbsp;</label>
                                    <button type="submit" class="btn btn-primary d-block w-100">Apply Filters</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Contributions Table -->
                    <div class="table-responsive">
                        <table class="table table-centered table-nowrap mb-0">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Type</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Payment Method</th>
                                    <th>Receipt</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($contributions as $contribution)
                                <tr>
                                    <td>{{ $contribution->formatted_payment_date }}</td>
                                    <td>{{ $contribution->type_label }}</td>
                                    <td>${{ number_format($contribution->amount, 2) }}</td>
                                    <td>
                                        <span class="badge bg-{{ $contribution->status_color }}">
                                            {{ $contribution->status_label }}
                                        </span>
                                    </td>
                                    <td>{{ $contribution->payment_method_label }}</td>
                                    <td>
                                        @if($contribution->hasReceipt())
                                        <a href="{{ $contribution->receipt_url }}" 
                                           class="btn btn-sm btn-info" 
                                           target="_blank">
                                            <i class="fas fa-download"></i> Download
                                        </a>
                                        @else
                                        <span class="text-muted">No Receipt</span>
                                        @endif
                                    </td>
                                    <td>
                                        <button type="button" 
                                                class="btn btn-sm btn-primary" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#viewContributionModal" 
                                                data-contribution="{{ $contribution->id }}">
                                            View Details
                                        </button>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="row mt-4">
                        <div class="col-md-12">
                            {{ $contributions->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- View Contribution Modal -->
<div class="modal fade" id="viewContributionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Contribution Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="contributionDetails">
                    <!-- Content will be loaded dynamically -->
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize date range picker
    $('.daterange').daterangepicker({
        autoUpdateInput: false,
        locale: {
            cancelLabel: 'Clear'
        }
    });

    $('.daterange').on('apply.daterangepicker', function(ev, picker) {
        $(this).val(picker.startDate.format('MM/DD/YYYY') + ' - ' + picker.endDate.format('MM/DD/YYYY'));
    });

    $('.daterange').on('cancel.daterangepicker', function(ev, picker) {
        $(this).val('');
    });

    // Handle filter form submission
    $('#filterForm').on('submit', function(e) {
        e.preventDefault();
        var formData = $(this).serialize();
        window.location.href = '{{ route("member.contributions.index") }}?' + formData;
    });

    // Handle view contribution modal
    $('#viewContributionModal').on('show.bs.modal', function(e) {
        var button = $(e.relatedTarget);
        var contributionId = button.data('contribution');
        
        // Load contribution details
        $.get('{{ route("member.contributions.show", "") }}/' + contributionId, function(data) {
            $('#contributionDetails').html(data);
        });
    });
});
</script>
@endpush
@endsection 