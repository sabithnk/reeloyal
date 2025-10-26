@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-8">
        <h1 class="text-3xl font-bold">Chapter Members</h1>
        <button id="createMemberBtn" class="btn btn-primary">
            <i class="fas fa-plus mr-2"></i> Add Member
        </button>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-8">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label for="memberStatusFilter" class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                <select id="memberStatusFilter" class="form-select w-full">
                    <option value="">All Statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                    <option value="pending">Pending</option>
                </select>
            </div>
            <div>
                <label for="memberTypeFilter" class="block text-sm font-medium text-gray-700 mb-2">Type</label>
                <select id="memberTypeFilter" class="form-select w-full">
                    <option value="">All Types</option>
                    <option value="regular">Regular</option>
                    <option value="associate">Associate</option>
                    <option value="honorary">Honorary</option>
                </select>
            </div>
            <div>
                <label for="memberSearch" class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                <input type="text" id="memberSearch" class="form-input w-full" placeholder="Search members...">
            </div>
        </div>
    </div>

    <!-- Members Grid -->
    <div id="membersContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        <!-- Members will be dynamically inserted here -->
    </div>

    <!-- Pagination -->
    <div id="pagination" class="flex justify-center">
        <!-- Pagination will be dynamically inserted here -->
    </div>
</div>

<!-- Member Modal -->
<div id="memberModal" class="modal hidden">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Create Member</h2>
            <button class="close-modal">&times;</button>
        </div>
        <form id="memberForm" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="first_name" class="block text-sm font-medium text-gray-700">First Name</label>
                    <input type="text" id="first_name" name="first_name" class="form-input" required>
                </div>
                <div>
                    <label for="last_name" class="block text-sm font-medium text-gray-700">Last Name</label>
                    <input type="text" id="last_name" name="last_name" class="form-input" required>
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                    <input type="email" id="email" name="email" class="form-input" required>
                </div>
                <div>
                    <label for="phone" class="block text-sm font-medium text-gray-700">Phone</label>
                    <input type="tel" id="phone" name="phone" class="form-input">
                </div>
                <div>
                    <label for="date_of_birth" class="block text-sm font-medium text-gray-700">Date of Birth</label>
                    <input type="date" id="date_of_birth" name="date_of_birth" class="form-input">
                </div>
                <div>
                    <label for="gender" class="block text-sm font-medium text-gray-700">Gender</label>
                    <select id="gender" name="gender" class="form-select">
                        <option value="">Select Gender</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div>
                    <label for="occupation" class="block text-sm font-medium text-gray-700">Occupation</label>
                    <input type="text" id="occupation" name="occupation" class="form-input">
                </div>
                <div>
                    <label for="company" class="block text-sm font-medium text-gray-700">Company</label>
                    <input type="text" id="company" name="company" class="form-input">
                </div>
                <div>
                    <label for="position" class="block text-sm font-medium text-gray-700">Position</label>
                    <input type="text" id="position" name="position" class="form-input">
                </div>
                <div>
                    <label for="membership_type" class="block text-sm font-medium text-gray-700">Membership Type</label>
                    <select id="membership_type" name="membership_type" class="form-select" required>
                        <option value="regular">Regular</option>
                        <option value="associate">Associate</option>
                        <option value="honorary">Honorary</option>
                    </select>
                </div>
                <div>
                    <label for="membership_start_date" class="block text-sm font-medium text-gray-700">Start Date</label>
                    <input type="date" id="membership_start_date" name="membership_start_date" class="form-input" required>
                </div>
            </div>
            <div>
                <label for="address" class="block text-sm font-medium text-gray-700">Address</label>
                <input type="text" id="address" name="address" class="form-input">
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="city" class="block text-sm font-medium text-gray-700">City</label>
                    <input type="text" id="city" name="city" class="form-input">
                </div>
                <div>
                    <label for="state" class="block text-sm font-medium text-gray-700">State</label>
                    <input type="text" id="state" name="state" class="form-input">
                </div>
                <div>
                    <label for="country" class="block text-sm font-medium text-gray-700">Country</label>
                    <input type="text" id="country" name="country" class="form-input">
                </div>
                <div>
                    <label for="postal_code" class="block text-sm font-medium text-gray-700">Postal Code</label>
                    <input type="text" id="postal_code" name="postal_code" class="form-input">
                </div>
            </div>
            <div>
                <label for="bio" class="block text-sm font-medium text-gray-700">Bio</label>
                <textarea id="bio" name="bio" class="form-textarea" rows="3"></textarea>
            </div>
            <div>
                <label for="profile_photo" class="block text-sm font-medium text-gray-700">Profile Photo</label>
                <input type="file" id="profile_photo" name="profile_photo" class="form-input" accept="image/*">
            </div>
            <div class="flex justify-end space-x-4">
                <button type="button" class="btn btn-secondary close-modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Member</button>
            </div>
        </form>
    </div>
</div>

<!-- Member Details Modal -->
<div id="memberDetailsModal" class="modal hidden">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Member Details</h2>
            <button class="close-modal">&times;</button>
        </div>
        <div class="space-y-4">
            <div class="flex items-center space-x-4">
                <img src="" alt="" class="w-20 h-20 rounded-full member-avatar">
                <div>
                    <h3 class="text-xl font-bold member-name"></h3>
                    <p class="text-gray-600 member-email"></p>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <h4 class="font-medium">Contact Information</h4>
                    <p><span class="text-gray-600">Phone:</span> <span class="member-phone"></span></p>
                    <p><span class="text-gray-600">Address:</span> <span class="member-address"></span></p>
                </div>
                <div>
                    <h4 class="font-medium">Professional Information</h4>
                    <p><span class="text-gray-600">Occupation:</span> <span class="member-occupation"></span></p>
                    <p><span class="text-gray-600">Company:</span> <span class="member-company"></span></p>
                    <p><span class="text-gray-600">Position:</span> <span class="member-position"></span></p>
                </div>
            </div>
            <div>
                <h4 class="font-medium">Bio</h4>
                <p class="member-bio"></p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <h4 class="font-medium">Membership Information</h4>
                    <p><span class="text-gray-600">Status:</span> <span class="member-status"></span></p>
                    <p><span class="text-gray-600">Type:</span> <span class="member-type"></span></p>
                    <p><span class="text-gray-600">Start Date:</span> <span class="member-start-date"></span></p>
                    <p><span class="text-gray-600">End Date:</span> <span class="member-end-date"></span></p>
                </div>
                <div>
                    <h4 class="font-medium">Committees</h4>
                    <div class="committees-list space-y-2">
                        <!-- Committees will be dynamically inserted here -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 50;
}

.modal-content {
    background-color: white;
    border-radius: 0.5rem;
    width: 90%;
    max-width: 800px;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    padding: 1rem;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-title {
    font-size: 1.25rem;
    font-weight: 600;
}

.close-modal {
    font-size: 1.5rem;
    font-weight: 600;
    color: #6b7280;
    cursor: pointer;
}

.member-card {
    background-color: white;
    border-radius: 0.5rem;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    padding: 1rem;
}

.member-header {
    display: flex;
    align-items: center;
    margin-bottom: 1rem;
}

.member-avatar {
    width: 3rem;
    height: 3rem;
    border-radius: 9999px;
    margin-right: 1rem;
}

.member-info h3 {
    font-size: 1.125rem;
    font-weight: 600;
}

.member-email {
    color: #6b7280;
    font-size: 0.875rem;
}

.member-details {
    margin-bottom: 1rem;
}

.member-details p {
    display: flex;
    align-items: center;
    margin-bottom: 0.5rem;
    color: #4b5563;
}

.member-details i {
    width: 1.25rem;
    margin-right: 0.5rem;
    color: #6b7280;
}

.member-status {
    display: flex;
    gap: 0.5rem;
    margin-bottom: 1rem;
}

.status-badge,
.type-badge {
    padding: 0.25rem 0.5rem;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 500;
}

.status-badge.active {
    background-color: #dcfce7;
    color: #166534;
}

.status-badge.inactive {
    background-color: #fee2e2;
    color: #991b1b;
}

.status-badge.pending {
    background-color: #fef3c7;
    color: #92400e;
}

.type-badge.regular {
    background-color: #dbeafe;
    color: #1e40af;
}

.type-badge.associate {
    background-color: #f3e8ff;
    color: #6b21a8;
}

.type-badge.honorary {
    background-color: #fef9c3;
    color: #854d0e;
}

.member-actions {
    display: flex;
    gap: 0.5rem;
}

.toast {
    position: fixed;
    bottom: 1rem;
    right: 1rem;
    padding: 1rem;
    border-radius: 0.5rem;
    color: white;
    font-weight: 500;
    z-index: 50;
}

.toast-success {
    background-color: #059669;
}

.toast-error {
    background-color: #dc2626;
}

.pagination {
    display: flex;
    gap: 0.5rem;
    justify-content: center;
    margin-top: 2rem;
}

.pagination button {
    padding: 0.5rem 1rem;
    border-radius: 0.375rem;
    background-color: white;
    border: 1px solid #e5e7eb;
    color: #4b5563;
    font-weight: 500;
}

.pagination button.active {
    background-color: #3b82f6;
    border-color: #3b82f6;
    color: white;
}

.pagination button:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
</style>

@push('scripts')
<script src="{{ asset('js/member-management.js') }}"></script>
@endpush
@endsection 