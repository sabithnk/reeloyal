<!-- Gamification Navigation -->
@if(auth()->check())
    <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle" href="#" id="gamificationDropdown" role="button" data-bs-toggle="dropdown">
            <i class="fas fa-gamepad"></i> Gamification
        </a>
        <ul class="dropdown-menu">
            <li>
                <a class="dropdown-item" href="{{ route('gamification.dashboard') }}">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            <li>
                <a class="dropdown-item" href="{{ route('gamification.tasks') }}">
                    <i class="fas fa-tasks"></i> Tasks
                </a>
            </li>
            <li>
                <a class="dropdown-item" href="{{ route('gamification.badges') }}">
                    <i class="fas fa-award"></i> Badges
                </a>
            </li>
            <li>
                <a class="dropdown-item" href="{{ route('gamification.lucky-draws') }}">
                    <i class="fas fa-ticket-alt"></i> Lucky Draws
                </a>
            </li>
            <li>
                <a class="dropdown-item" href="{{ route('gamification.leaderboard') }}">
                    <i class="fas fa-trophy"></i> Leaderboard
                </a>
            </li>
        </ul>
    </li>
@endif 