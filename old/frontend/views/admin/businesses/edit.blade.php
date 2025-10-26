@extends('layouts.admin')

@section('title', 'Edit Business')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Edit Business</h1>
        <div>
            <a href="{{ route('admin.businesses.show', $business->id) }}" class="btn btn-info me-2">
                <i class="fas fa-eye"></i> View Details
            </a>
            <a href="{{ route('admin.businesses.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Businesses
            </a>
        </div>
    </div>

    <!-- Business Form -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <form id="businessForm" action="{{ route('admin.businesses.update', $business->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <!-- Basic Information -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h4 class="mb-3">Basic Information</h4>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="name" class="form-label">Business Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $business->name) }}" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="business_type" class="form-label">Business Type <span class="text-danger">*</span></label>
                            <select class="form-select @error('business_type') is-invalid @enderror" id="business_type" name="business_type" required>
                                <option value="">Select Type</option>
                                @foreach($businessTypes as $type)
                                    <option value="{{ $type }}" {{ old('business_type', $business->business_type) == $type ? 'selected' : '' }}>
                                        {{ ucfirst($type) }}
                                    </option>
                                @endforeach
                            </select>
                            @error('business_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="business_category" class="form-label">Business Category <span class="text-danger">*</span></label>
                            <select class="form-select @error('business_category') is-invalid @enderror" id="business_category" name="business_category" required>
                                <option value="">Select Category</option>
                                @foreach($businessCategories as $category)
                                    <option value="{{ $category }}" {{ old('business_category', $business->business_category) == $category ? 'selected' : '' }}>
                                        {{ ucfirst($category) }}
                                    </option>
                                @endforeach
                            </select>
                            @error('business_category')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="3">{{ old('description', $business->description) }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Contact Information -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h4 class="mb-3">Contact Information</h4>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $business->email) }}" required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone', $business->phone) }}" required>
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="website" class="form-label">Website</label>
                            <input type="url" class="form-control @error('website') is-invalid @enderror" id="website" name="website" value="{{ old('website', $business->website) }}">
                            @error('website')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Address Information -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h4 class="mb-3">Address Information</h4>
                    </div>
                    <div class="col-12">
                        <div class="mb-3">
                            <label for="address" class="form-label">Street Address <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('address') is-invalid @enderror" id="address" name="address" value="{{ old('address', $business->address) }}" required>
                            @error('address')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="city" class="form-label">City <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('city') is-invalid @enderror" id="city" name="city" value="{{ old('city', $business->city) }}" required>
                            @error('city')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="state" class="form-label">State/Province</label>
                            <input type="text" class="form-control @error('state') is-invalid @enderror" id="state" name="state" value="{{ old('state', $business->state) }}">
                            @error('state')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="country" class="form-label">Country <span class="text-danger">*</span></label>
                            <select class="form-select @error('country') is-invalid @enderror" id="country" name="country" required>
                                <option value="">Select Country</option>
                                @foreach($countries as $code => $name)
                                    <option value="{{ $code }}" {{ old('country', $business->country) == $code ? 'selected' : '' }}>
                                        {{ $name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('country')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="postal_code" class="form-label">Postal Code</label>
                            <input type="text" class="form-control @error('postal_code') is-invalid @enderror" id="postal_code" name="postal_code" value="{{ old('postal_code', $business->postal_code) }}">
                            @error('postal_code')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Media -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h4 class="mb-3">Media</h4>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="logo" class="form-label">Logo</label>
                            @if($business->logo)
                                <div class="mb-2">
                                    <img src="{{ asset('storage/' . $business->logo) }}" alt="Current Logo" class="img-thumbnail" style="max-width: 200px;">
                                </div>
                            @endif
                            <input type="file" class="form-control @error('logo') is-invalid @enderror" id="logo" name="logo" accept="image/*">
                            <div class="form-text">Recommended size: 200x200 pixels</div>
                            @error('logo')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="cover_image" class="form-label">Cover Image</label>
                            @if($business->cover_image)
                                <div class="mb-2">
                                    <img src="{{ asset('storage/' . $business->cover_image) }}" alt="Current Cover Image" class="img-thumbnail" style="max-width: 200px;">
                                </div>
                            @endif
                            <input type="file" class="form-control @error('cover_image') is-invalid @enderror" id="cover_image" name="cover_image" accept="image/*">
                            <div class="form-text">Recommended size: 1200x400 pixels</div>
                            @error('cover_image')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Operating Hours -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h4 class="mb-3">Operating Hours</h4>
                    </div>
                    @foreach($daysOfWeek as $day)
                        @php
                            $hours = $business->operatingHours->where('day_of_week', $day)->first();
                        @endphp
                        <div class="col-md-6">
                            <div class="card mb-3">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h5 class="card-title mb-0">{{ $day }}</h5>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="is_closed_{{ $day }}" name="operating_hours[{{ $day }}][is_closed]" value="1" {{ $hours && $hours->is_closed ? 'checked' : '' }}>
                                            <label class="form-check-label" for="is_closed_{{ $day }}">Closed</label>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-5">
                                            <div class="mb-3">
                                                <label class="form-label">Opening Time</label>
                                                <input type="time" class="form-control" name="operating_hours[{{ $day }}][opening_time]" value="{{ $hours ? $hours->opening_time : '09:00' }}" {{ $hours && $hours->is_closed ? 'disabled' : '' }}>
                                            </div>
                                        </div>
                                        <div class="col-md-5">
                                            <div class="mb-3">
                                                <label class="form-label">Closing Time</label>
                                                <input type="time" class="form-control" name="operating_hours[{{ $day }}][closing_time]" value="{{ $hours ? $hours->closing_time : '17:00' }}" {{ $hours && $hours->is_closed ? 'disabled' : '' }}>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="mb-3">
                                                <label class="form-label">24h</label>
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" id="is_24_hours_{{ $day }}" name="operating_hours[{{ $day }}][is_24_hours]" value="1" {{ $hours && $hours->is_24_hours ? 'checked' : '' }}>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Loyalty Rules -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h4 class="mb-3">Loyalty Rules</h4>
                    </div>
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                @php
                                    $loyaltyRule = $business->loyaltyRules->first();
                                @endphp
                                <div class="mb-3">
                                    <label for="earning_rate" class="form-label">Points Earning Rate (%)</label>
                                    <input type="number" class="form-control" id="earning_rate" name="loyalty_rules[earning_rate]" min="0" max="100" step="0.1" value="{{ $loyaltyRule ? $loyaltyRule->earning_rate : 1 }}">
                                    <div class="form-text">Percentage of purchase amount to be converted to points</div>
                                </div>
                                <div class="mb-3">
                                    <label for="minimum_purchase" class="form-label">Minimum Purchase Amount</label>
                                    <input type="number" class="form-control" id="minimum_purchase" name="loyalty_rules[minimum_purchase]" min="0" step="0.01" value="{{ $loyaltyRule ? $loyaltyRule->minimum_purchase : 0 }}">
                                    <div class="form-text">Minimum purchase amount required to earn points</div>
                                </div>
                                <div class="mb-3">
                                    <label for="maximum_points" class="form-label">Maximum Points per Transaction</label>
                                    <input type="number" class="form-control" id="maximum_points" name="loyalty_rules[maximum_points]" min="0" value="{{ $loyaltyRule ? $loyaltyRule->maximum_points : 0 }}">
                                    <div class="form-text">Maximum points that can be earned in a single transaction (0 for unlimited)</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Status -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h4 class="mb-3">Status</h4>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" {{ $business->is_active ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_active">Active</label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="is_verified" name="is_verified" value="1" {{ $business->is_verified ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_verified">Verified</label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="row">
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Business
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Handle operating hours visibility
    document.querySelectorAll('[id^="is_closed_"]').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const card = this.closest('.card');
            const inputs = card.querySelectorAll('input[type="time"]');
            inputs.forEach(input => {
                input.disabled = this.checked;
            });
        });
    });

    // Handle 24 hours toggle
    document.querySelectorAll('[id^="is_24_hours_"]').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const card = this.closest('.card');
            const inputs = card.querySelectorAll('input[type="time"]');
            inputs.forEach(input => {
                input.disabled = this.checked;
            });
        });
    });

    // Form validation and submission
    document.getElementById('businessForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Validate form
        if (!this.checkValidity()) {
            e.stopPropagation();
            this.classList.add('was-validated');
            return;
        }

        // Submit form
        const formData = new FormData(this);
        axios.post(this.action, formData)
            .then(response => {
                toastr.success('Business updated successfully');
                window.location.href = '{{ route('admin.businesses.show', $business->id) }}';
            })
            .catch(error => {
                if (error.response?.data?.errors) {
                    Object.values(error.response.data.errors).forEach(errors => {
                        errors.forEach(error => toastr.error(error));
                    });
                } else {
                    toastr.error(error.response?.data?.message || 'Failed to update business');
                }
            });
    });
</script>
@endpush 