@extends('layouts.admin')

@section('title', 'Edit Member')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">Edit Member</h1>
        <div>
            <a href="{{ route('admin.members.show', $member->id) }}" class="btn btn-info">
                <i class="fas fa-eye"></i> View Details
            </a>
            <a href="{{ route('admin.members.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Members
            </a>
        </div>
    </div>

    <!-- Member Form -->
    <div class="card">
        <div class="card-body">
            <form id="editMemberForm" action="{{ route('admin.members.update', $member->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="row">
                    <!-- Personal Information -->
                    <div class="col-md-6">
                        <h5 class="mb-3">Personal Information</h5>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="first_name" class="form-label">First Name *</label>
                                <input type="text" class="form-control" id="first_name" name="first_name" value="{{ $member->first_name }}" required>
                            </div>
                            <div class="col-md-6">
                                <label for="last_name" class="form-label">Last Name *</label>
                                <input type="text" class="form-control" id="last_name" name="last_name" value="{{ $member->last_name }}" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" class="form-control" id="email" name="email" value="{{ $member->email }}" required>
                        </div>

                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="phone" name="phone" value="{{ $member->phone }}">
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="date_of_birth" class="form-label">Date of Birth</label>
                                <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" value="{{ $member->date_of_birth?->format('Y-m-d') }}">
                            </div>
                            <div class="col-md-6">
                                <label for="gender" class="form-label">Gender</label>
                                <select class="form-select" id="gender" name="gender">
                                    <option value="">Select Gender</option>
                                    <option value="male" {{ $member->gender === 'male' ? 'selected' : '' }}>Male</option>
                                    <option value="female" {{ $member->gender === 'female' ? 'selected' : '' }}>Female</option>
                                    <option value="other" {{ $member->gender === 'other' ? 'selected' : '' }}>Other</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="profile_photo" class="form-label">Profile Photo</label>
                            @if($member->profile_photo)
                                <div class="mb-2">
                                    <img src="{{ $member->profile_photo_url }}" alt="Current Profile Photo" class="img-thumbnail" style="max-width: 150px;">
                                </div>
                            @endif
                            <input type="file" class="form-control" id="profile_photo" name="profile_photo" accept="image/*">
                            <small class="text-muted">Maximum file size: 2MB. Supported formats: JPG, PNG, GIF</small>
                        </div>
                    </div>

                    <!-- Address Information -->
                    <div class="col-md-6">
                        <h5 class="mb-3">Address Information</h5>
                        
                        <div class="mb-3">
                            <label for="address" class="form-label">Street Address</label>
                            <input type="text" class="form-control" id="address" name="address" value="{{ $member->address }}">
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="city" class="form-label">City</label>
                                <input type="text" class="form-control" id="city" name="city" value="{{ $member->city }}">
                            </div>
                            <div class="col-md-6">
                                <label for="state" class="form-label">State/Province</label>
                                <input type="text" class="form-control" id="state" name="state" value="{{ $member->state }}">
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="country" class="form-label">Country</label>
                                <input type="text" class="form-control" id="country" name="country" value="{{ $member->country }}">
                            </div>
                            <div class="col-md-6">
                                <label for="postal_code" class="form-label">Postal Code</label>
                                <input type="text" class="form-control" id="postal_code" name="postal_code" value="{{ $member->postal_code }}">
                            </div>
                        </div>
                    </div>

                    <!-- Professional Information -->
                    <div class="col-md-6 mt-4">
                        <h5 class="mb-3">Professional Information</h5>
                        
                        <div class="mb-3">
                            <label for="occupation" class="form-label">Occupation</label>
                            <input type="text" class="form-control" id="occupation" name="occupation" value="{{ $member->occupation }}">
                        </div>

                        <div class="mb-3">
                            <label for="employer" class="form-label">Employer</label>
                            <input type="text" class="form-control" id="employer" name="employer" value="{{ $member->employer }}">
                        </div>

                        <div class="mb-3">
                            <label for="bio" class="form-label">Bio</label>
                            <textarea class="form-control" id="bio" name="bio" rows="4">{{ $member->bio }}</textarea>
                        </div>
                    </div>

                    <!-- Membership Information -->
                    <div class="col-md-6 mt-4">
                        <h5 class="mb-3">Membership Information</h5>
                        
                        <div class="mb-3">
                            <label for="membership_type" class="form-label">Membership Type *</label>
                            <select class="form-select" id="membership_type" name="membership_type" required>
                                <option value="regular" {{ $member->membership_type === 'regular' ? 'selected' : '' }}>Regular</option>
                                <option value="premium" {{ $member->membership_type === 'premium' ? 'selected' : '' }}>Premium</option>
                                <option value="lifetime" {{ $member->membership_type === 'lifetime' ? 'selected' : '' }}>Lifetime</option>
                            </select>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="membership_start_date" class="form-label">Start Date *</label>
                                <input type="date" class="form-control" id="membership_start_date" name="membership_start_date" value="{{ $member->membership_start_date->format('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-6">
                                <label for="membership_end_date" class="form-label">End Date</label>
                                <input type="date" class="form-control" id="membership_end_date" name="membership_end_date" value="{{ $member->membership_end_date?->format('Y-m-d') }}">
                                <small class="text-muted">Leave empty for lifetime membership</small>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="status" class="form-label">Status *</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="pending" {{ $member->status === 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="active" {{ $member->status === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ $member->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password">
                            <small class="text-muted">Leave blank to keep current password</small>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="is_verified" name="is_verified" value="1" {{ $member->is_verified ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_verified">Verified Member</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Member
                        </button>
                        <a href="{{ route('admin.members.index') }}" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    // Form validation
    $('#editMemberForm').on('submit', function(e) {
        e.preventDefault();
        
        // Basic validation
        if (!this.checkValidity()) {
            e.stopPropagation();
            $(this).addClass('was-validated');
            return;
        }

        // Additional validation
        const password = $('#password').val();
        if (password && password.length < 8) {
            toastr.error('Password must be at least 8 characters long');
            return;
        }

        const startDate = new Date($('#membership_start_date').val());
        const endDate = $('#membership_end_date').val() ? new Date($('#membership_end_date').val()) : null;

        if (endDate && endDate <= startDate) {
            toastr.error('End date must be after start date');
            return;
        }

        // Submit form
        $.ajax({
            url: $(this).attr('action'),
            method: 'POST',
            data: new FormData(this),
            processData: false,
            contentType: false,
            success: function(response) {
                toastr.success('Member updated successfully');
                window.location.href = "{{ route('admin.members.index') }}";
            },
            error: function(xhr) {
                const errors = xhr.responseJSON.errors;
                Object.keys(errors).forEach(key => {
                    toastr.error(errors[key][0]);
                });
            }
        });
    });

    // Profile photo preview
    $('#profile_photo').on('change', function() {
        const file = this.files[0];
        if (file) {
            if (file.size > 2 * 1024 * 1024) {
                toastr.error('File size must be less than 2MB');
                this.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                // You can add a preview here if needed
            };
            reader.readAsDataURL(file);
        }
    });

    // Handle membership type change
    $('#membership_type').on('change', function() {
        if ($(this).val() === 'lifetime') {
            $('#membership_end_date').val('').prop('disabled', true);
        } else {
            $('#membership_end_date').prop('disabled', false);
        }
    }).trigger('change');
});
</script>
@endpush 