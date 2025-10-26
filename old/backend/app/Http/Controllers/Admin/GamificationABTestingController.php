<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GamificationABTest;
use App\Models\GamificationABTestVariant;
use App\Models\GamificationABTestResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class GamificationABTestingController extends Controller
{
    public function index()
    {
        $activeTests = GamificationABTest::with('variants')
            ->where('status', 'active')
            ->get();

        $completedTests = GamificationABTest::with('variants')
            ->where('status', 'completed')
            ->get();

        return view('admin.gamification.ab-testing.index', compact('activeTests', 'completedTests'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'feature' => 'required|string|in:points_multiplier,badge_design,task_difficulty,lucky_draw_odds',
            'variants' => 'required|array|min:2',
            'variants.*' => 'required|string|max:255',
            'variant_weights' => 'required|array|min:2',
            'variant_weights.*' => 'required|integer|min:0|max:100',
            'start_date' => 'required|date|after:today',
            'end_date' => 'required|date|after:start_date',
            'success_metric' => 'required|string|in:engagement,retention,conversion,revenue'
        ]);

        // Validate total weight is 100%
        $totalWeight = array_sum($request->variant_weights);
        if ($totalWeight !== 100) {
            return back()->withErrors(['variant_weights' => 'Total weight must be 100%']);
        }

        DB::transaction(function () use ($request) {
            $test = GamificationABTest::create([
                'name' => $request->name,
                'feature' => $request->feature,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'success_metric' => $request->success_metric,
                'status' => 'active'
            ]);

            foreach ($request->variants as $index => $variant) {
                GamificationABTestVariant::create([
                    'test_id' => $test->id,
                    'name' => $variant,
                    'weight' => $request->variant_weights[$index]
                ]);
            }
        });

        return redirect()->route('admin.gamification.ab-testing.index')
            ->with('success', 'A/B test created successfully');
    }

    public function getResults($testId)
    {
        $test = GamificationABTest::with('variants.results')
            ->findOrFail($testId);

        $results = $this->calculateTestResults($test);
        
        return response()->json($results);
    }

    public function endTest($testId)
    {
        $test = GamificationABTest::findOrFail($testId);
        
        if ($test->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Test is not active'
            ]);
        }

        $results = $this->calculateTestResults($test);
        
        DB::transaction(function () use ($test, $results) {
            $test->update([
                'status' => 'completed',
                'winner_variant' => $results['winner'],
                'confidence' => $results['confidence'],
                'improvement' => $results['improvement']
            ]);

            // Update variant results
            foreach ($results['variants'] as $variantResult) {
                $variant = $test->variants()->where('name', $variantResult['name'])->first();
                $variant->update([
                    'success_rate' => $variantResult['success_rate'],
                    'users_count' => $variantResult['users']
                ]);
            }
        });

        return response()->json(['success' => true]);
    }

    public function applyWinner($testId)
    {
        $test = GamificationABTest::findOrFail($testId);
        
        if ($test->status !== 'completed') {
            return response()->json([
                'success' => false,
                'message' => 'Test must be completed first'
            ]);
        }

        // Apply the winning variant to all users
        $this->applyVariantToAllUsers($test->feature, $test->winner_variant);

        return response()->json(['success' => true]);
    }

    public function exportResults($testId)
    {
        $test = GamificationABTest::with('variants.results')
            ->findOrFail($testId);

        $results = $this->calculateTestResults($test);
        
        $filename = "ab-test-results-{$test->id}.csv";
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function() use ($test, $results) {
            $file = fopen('php://output', 'w');
            
            // Headers
            fputcsv($file, [
                'Test Name',
                'Feature',
                'Start Date',
                'End Date',
                'Status',
                'Winner',
                'Confidence',
                'Improvement'
            ]);

            // Test details
            fputcsv($file, [
                $test->name,
                $test->feature,
                $test->start_date,
                $test->end_date,
                $test->status,
                $results['winner'],
                $results['confidence'] . '%',
                $results['improvement'] . '%'
            ]);

            // Empty row
            fputcsv($file, []);

            // Variant results
            fputcsv($file, ['Variant', 'Users', 'Success Rate', 'Improvement']);
            foreach ($results['variants'] as $variant) {
                fputcsv($file, [
                    $variant['name'],
                    $variant['users'],
                    $variant['success_rate'] . '%',
                    $variant['improvement'] . '%'
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function calculateTestResults($test)
    {
        $variants = $test->variants;
        $totalUsers = 0;
        $variantResults = [];

        foreach ($variants as $variant) {
            $users = $variant->results()->count();
            $successfulUsers = $variant->results()
                ->where('successful', true)
                ->count();

            $successRate = $users > 0 ? ($successfulUsers / $users) * 100 : 0;
            $totalUsers += $users;

            $variantResults[] = [
                'name' => $variant->name,
                'users' => $users,
                'success_rate' => round($successRate, 2)
            ];
        }

        // Calculate improvement and confidence
        $controlVariant = $variantResults[0];
        $improvements = [];
        $confidence = 0;

        foreach ($variantResults as $variant) {
            if ($variant['name'] !== $controlVariant['name']) {
                $improvement = $controlVariant['success_rate'] > 0
                    ? (($variant['success_rate'] - $controlVariant['success_rate']) / $controlVariant['success_rate']) * 100
                    : 0;
                
                $improvements[] = [
                    'variant' => $variant['name'],
                    'improvement' => round($improvement, 2)
                ];
            }
        }

        // Find winner
        $winner = null;
        $maxImprovement = 0;

        foreach ($improvements as $improvement) {
            if ($improvement['improvement'] > $maxImprovement) {
                $maxImprovement = $improvement['improvement'];
                $winner = $improvement['variant'];
            }
        }

        // Calculate statistical confidence
        if ($totalUsers > 0) {
            $confidence = $this->calculateConfidence($variantResults);
        }

        return [
            'total_users' => $totalUsers,
            'variants' => $variantResults,
            'winner' => $winner,
            'confidence' => round($confidence, 2),
            'improvement' => round($maxImprovement, 2)
        ];
    }

    private function calculateConfidence($variantResults)
    {
        // Implement statistical significance calculation
        // This is a simplified version - in production, use proper statistical methods
        $totalUsers = array_sum(array_column($variantResults, 'users'));
        $minUsers = 100; // Minimum users for statistical significance
        
        if ($totalUsers < $minUsers) {
            return 0;
        }

        $maxSuccessRate = max(array_column($variantResults, 'success_rate'));
        $minSuccessRate = min(array_column($variantResults, 'success_rate'));
        
        $difference = $maxSuccessRate - $minSuccessRate;
        $confidence = min(($difference / 10) * 100, 100);
        
        return $confidence;
    }

    private function applyVariantToAllUsers($feature, $winnerVariant)
    {
        // Apply the winning variant to all users
        // This is a simplified version - implement according to your feature
        switch ($feature) {
            case 'points_multiplier':
                // Update points multiplier for all users
                break;
            case 'badge_design':
                // Update badge design for all users
                break;
            case 'task_difficulty':
                // Update task difficulty for all users
                break;
            case 'lucky_draw_odds':
                // Update lucky draw odds for all users
                break;
        }
    }
} 