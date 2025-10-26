<!DOCTYPE html>
<html>
<head>
    <title>Chapter Analytics WebSocket</title>
    <script src="https://js.pusher.com/7.0/pusher.min.js"></script>
    <script>
        // Initialize Pusher
        const pusher = new Pusher('{{ config('broadcasting.connections.pusher.key') }}', {
            cluster: '{{ config('broadcasting.connections.pusher.options.cluster') }}'
        });

        // Subscribe to the chapter analytics channel
        const channel = pusher.subscribe('chapter-analytics.{{ $chapter->id }}');

        // Listen for real-time updates
        channel.bind('analytics-update', function(data) {
            // Handle real-time updates
            if (window.chapterAnalytics) {
                window.chapterAnalytics.handleRealtimeUpdate(data);
            }
        });

        // Handle connection events
        pusher.connection.bind('connected', function() {
            console.log('Connected to Pusher');
        });

        pusher.connection.bind('disconnected', function() {
            console.log('Disconnected from Pusher');
        });

        pusher.connection.bind('error', function(err) {
            console.error('Pusher error:', err);
        });
    </script>
</head>
<body>
    <!-- WebSocket connection status -->
    <div id="connection-status"></div>
</body>
</html> 