---
title: A complete example
description: A Charts 6.x dashboard with a Chart.js chart built from Eloquent data and a second chart loaded over AJAX with a reload button.
sidebar:
  order: 7
---

Two Chart.js charts on one page: one with inline data and one loaded from an endpoint and reloadable.

```php
// routes/web.php
Route::get('/dashboard', [DashboardController::class, 'index']);
Route::get('/dashboard/signups', [DashboardController::class, 'signups'])->name('dashboard.signups');
```

```php
// app/Http/Controllers/DashboardController.php
class DashboardController
{
    public function index()
    {
        $weekly = User::query()
            ->where('created_at', '>=', today()->subDays(6))
            ->get()
            ->groupBy(fn (User $user) => $user->created_at->format('D'))
            ->map->count();

        $inline = new \App\Charts\SignupsChart;
        $inline->labels($weekly->keys());
        $inline->dataset('Sign-ups', 'line', $weekly->values())->color('#4f46e5')->fill(false);

        $remote = (new \App\Charts\SignupsChart)->load(route('dashboard.signups'));

        return view('dashboard', ['inline' => $inline, 'remote' => $remote]);
    }

    public function signups()
    {
        $chart = new \App\Charts\SignupsChart;
        $chart->labels(['Jan', 'Feb', 'Mar']);
        $chart->dataset('Sign-ups', 'bar', [3, 5, 4])->backgroundColor('#a5b4fc');

        return response($chart->apiWithLabels(), 200, ['Content-Type' => 'application/json']);
    }
}
```

```blade
<script src="https://cdn.jsdelivr.net/npm/chart.js@2.9.4/dist/Chart.min.js"></script>

{!! $inline->container() !!}
{!! $inline->script() !!}

{!! $remote->container() !!}
{!! $remote->script() !!}
<button onclick="{{ $remote->id }}_refresh()">Reload</button>
```

Create `SignupsChart` with `php artisan make:chart SignupsChart chartjs`.
