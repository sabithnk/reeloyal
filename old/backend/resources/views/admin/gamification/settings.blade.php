@extends('admin.layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Gamification Settings</h1>
    </div>

    <div class="row">
        <!-- Points Settings -->
        <div class="col-md-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Points Settings</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.gamification.settings.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="section" value="points">

                        <div class="mb-3">
                            <label for="points_per_referral" class="form-label">Points per Referral</label>
                            <input type="number" 
                                   class="form-control @error('points_per_referral') is-invalid @enderror" 
                                   id="points_per_referral" 
                                   name="points_per_referral" 
                                   value="{{ old('points_per_referral', $settings['points_per_referral'] ?? 100) }}" 
                                   min="0" 
                                   required>
                            @error('points_per_referral')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="points_per_purchase" class="form-label">Points per Purchase (per $)</label>
                            <input type="number" 
                                   class="form-control @error('points_per_purchase') is-invalid @enderror" 
                                   id="points_per_purchase" 
                                   name="points_per_purchase" 
                                   value="{{ old('points_per_purchase', $settings['points_per_purchase'] ?? 10) }}" 
                                   min="0" 
                                   required>
                            @error('points_per_purchase')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="points_per_review" class="form-label">Points per Review</label>
                            <input type="number" 
                                   class="form-control @error('points_per_review') is-invalid @enderror" 
                                   id="points_per_review" 
                                   name="points_per_review" 
                                   value="{{ old('points_per_review', $settings['points_per_review'] ?? 50) }}" 
                                   min="0" 
                                   required>
                            @error('points_per_review')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Points Settings
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Badge Settings -->
        <div class="col-md-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Badge Settings</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.gamification.settings.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="section" value="badges">

                        <div class="mb-3">
                            <label for="badge_image_size" class="form-label">Badge Image Size (px)</label>
                            <input type="number" 
                                   class="form-control @error('badge_image_size') is-invalid @enderror" 
                                   id="badge_image_size" 
                                   name="badge_image_size" 
                                   value="{{ old('badge_image_size', $settings['badge_image_size'] ?? 128) }}" 
                                   min="64" 
                                   max="256" 
                                   required>
                            @error('badge_image_size')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">Recommended size: 128x128 pixels</small>
                        </div>

                        <div class="mb-3">
                            <label for="badge_image_types" class="form-label">Allowed Image Types</label>
                            <input type="text" 
                                   class="form-control @error('badge_image_types') is-invalid @enderror" 
                                   id="badge_image_types" 
                                   name="badge_image_types" 
                                   value="{{ old('badge_image_types', $settings['badge_image_types'] ?? 'png,jpg,jpeg') }}" 
                                   required>
                            @error('badge_image_types')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">Comma-separated list of allowed file extensions</small>
                        </div>

                        <div class="mb-3">
                            <label for="max_badge_size" class="form-label">Maximum Badge File Size (KB)</label>
                            <input type="number" 
                                   class="form-control @error('max_badge_size') is-invalid @enderror" 
                                   id="max_badge_size" 
                                   name="max_badge_size" 
                                   value="{{ old('max_badge_size', $settings['max_badge_size'] ?? 512) }}" 
                                   min="64" 
                                   max="2048" 
                                   required>
                            @error('max_badge_size')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Badge Settings
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Lucky Draw Settings -->
        <div class="col-md-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Lucky Draw Settings</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.gamification.settings.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="section" value="lucky_draws">

                        <div class="mb-3">
                            <label for="min_lucky_draw_duration" class="form-label">Minimum Lucky Draw Duration (days)</label>
                            <input type="number" 
                                   class="form-control @error('min_lucky_draw_duration') is-invalid @enderror" 
                                   id="min_lucky_draw_duration" 
                                   name="min_lucky_draw_duration" 
                                   value="{{ old('min_lucky_draw_duration', $settings['min_lucky_draw_duration'] ?? 7) }}" 
                                   min="1" 
                                   required>
                            @error('min_lucky_draw_duration')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="max_lucky_draw_duration" class="form-label">Maximum Lucky Draw Duration (days)</label>
                            <input type="number" 
                                   class="form-control @error('max_lucky_draw_duration') is-invalid @enderror" 
                                   id="max_lucky_draw_duration" 
                                   name="max_lucky_draw_duration" 
                                   value="{{ old('max_lucky_draw_duration', $settings['max_lucky_draw_duration'] ?? 30) }}" 
                                   min="1" 
                                   required>
                            @error('max_lucky_draw_duration')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="min_ticket_price" class="form-label">Minimum Ticket Price (points)</label>
                            <input type="number" 
                                   class="form-control @error('min_ticket_price') is-invalid @enderror" 
                                   id="min_ticket_price" 
                                   name="min_ticket_price" 
                                   value="{{ old('min_ticket_price', $settings['min_ticket_price'] ?? 100) }}" 
                                   min="1" 
                                   required>
                            @error('min_ticket_price')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="max_winners_per_draw" class="form-label">Maximum Winners per Draw</label>
                            <input type="number" 
                                   class="form-control @error('max_winners_per_draw') is-invalid @enderror" 
                                   id="max_winners_per_draw" 
                                   name="max_winners_per_draw" 
                                   value="{{ old('max_winners_per_draw', $settings['max_winners_per_draw'] ?? 10) }}" 
                                   min="1" 
                                   required>
                            @error('max_winners_per_draw')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Lucky Draw Settings
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Notification Settings -->
        <div class="col-md-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Notification Settings</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.gamification.settings.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="section" value="notifications">

                        <div class="mb-3">
                            <div class="form-check">
                                <input type="checkbox" 
                                       class="form-check-input @error('notify_badge_earned') is-invalid @enderror" 
                                       id="notify_badge_earned" 
                                       name="notify_badge_earned" 
                                       value="1" 
                                       {{ old('notify_badge_earned', $settings['notify_badge_earned'] ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label" for="notify_badge_earned">
                                    Notify users when they earn a badge
                                </label>
                                @error('notify_badge_earned')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input type="checkbox" 
                                       class="form-check-input @error('notify_lucky_draw_win') is-invalid @enderror" 
                                       id="notify_lucky_draw_win" 
                                       name="notify_lucky_draw_win" 
                                       value="1" 
                                       {{ old('notify_lucky_draw_win', $settings['notify_lucky_draw_win'] ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label" for="notify_lucky_draw_win">
                                    Notify users when they win a lucky draw
                                </label>
                                @error('notify_lucky_draw_win')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input type="checkbox" 
                                       class="form-check-input @error('notify_points_earned') is-invalid @enderror" 
                                       id="notify_points_earned" 
                                       name="notify_points_earned" 
                                       value="1" 
                                       {{ old('notify_points_earned', $settings['notify_points_earned'] ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label" for="notify_points_earned">
                                    Notify users when they earn points
                                </label>
                                @error('notify_points_earned')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Notification Settings
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Validate max lucky draw duration is greater than min duration
    $('#min_lucky_draw_duration, #max_lucky_draw_duration').change(function() {
        const minDuration = parseInt($('#min_lucky_draw_duration').val());
        const maxDuration = parseInt($('#max_lucky_draw_duration').val());
        
        if (maxDuration <= minDuration) {
            alert('Maximum duration must be greater than minimum duration');
            $('#max_lucky_draw_duration').val(minDuration + 1);
        }
    });
});
</script>
@endpush
@endsection 