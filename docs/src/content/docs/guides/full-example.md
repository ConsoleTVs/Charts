---
title: A complete example
description: A dashboard with a Chart.js line chart built from Eloquent data, a second chart loaded over AJAX with a reload button, and a tooltip callback.
sidebar:
  order: 9
---

This example puts the pieces together with Chart.js 4: two charts on one page, one with inline data and one loaded from
an endpoint and reloadable.

## The chart class

```bash
php artisan make:chart SignupsChart chartjs
```

```php
// app/Charts/SignupsChart.php
namespace App\Charts;

use ConsoleTVs\Charts\Classes\Chartjs\Chart;

class SignupsChart extends Chart
{
    public function __construct()
    {
        parent::__construct();

        $this->height(300);
        $this->title('Sign-ups')->legendPosition('bottom');
    }
}
```

## The controller and routes

```php
// routes/web.php
use App\Http\Controllers\DashboardController;

Route::get('/dashboard', [DashboardController::class, 'index']);
Route::get('/dashboard/signups', [DashboardController::class, 'signups'])->name('dashboard.signups');
```

```php
// app/Http/Controllers/DashboardController.php
namespace App\Http\Controllers;

use App\Charts\SignupsChart;
use App\Models\User;

class DashboardController
{
    public function index()
    {
        // Inline data: rendered with the page.
        $weekly = User::query()
            ->where('created_at', '>=', today()->subDays(6))
            ->get()
            ->groupBy(fn (User $user) => $user->created_at->format('D'))
            ->map->count();

        $inline = new SignupsChart;
        $inline->labels($weekly->keys());
        $inline->dataset('Sign-ups', 'line', $weekly->values())->color('#4f46e5')->fill(false);

        // AJAX data: the page renders at once, the chart is drawn when the request succeeds.
        $remote = (new SignupsChart)->load(route('dashboard.signups'));

        return view('dashboard', ['inline' => $inline, 'remote' => $remote]);
    }

    public function signups()
    {
        $months = User::query()
            ->selectRaw("strftime('%m', created_at) as month, count(*) as total")
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total', 'month');

        $chart = new SignupsChart;
        $chart->labels($months->keys());
        $chart->dataset('Sign-ups', 'bar', $months->values())->backgroundColor('#a5b4fc');

        return response($chart->apiWithLabels(), 200, ['Content-Type' => 'application/json']);
    }
}
```

The `strftime` call is SQLite; use `MONTH(created_at)` on MySQL.

## The view

```blade
{{-- resources/views/dashboard.blade.php --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>

<x-charts::chart :chart="$inline" />

<x-charts::chart :chart="$remote" />
<button onclick="{{ $remote->id }}_refresh()">Reload</button>
```

## A tooltip callback

Add JavaScript with `rawObject()`, only with constant strings (see the [security notes](/guides/raw-callbacks/)):

```php
$inline->options([
    'plugins' => [
        'tooltip' => [
            'callbacks' => [
                'label' => $inline->rawObject('(item) => item.formattedValue + " sign-ups"'),
            ],
        ],
    ],
]);
```

## Next

- Make the first chart update when a Livewire component changes: [Livewire](/integrations/livewire/).
- Use another library: only the class, the dataset types and the script tag change; see [Libraries](/libraries/overview/).
