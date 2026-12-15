<?php

namespace App\Livewire\Dashboard;

use App\Models\Category;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Dashboard')]
class Overview extends Component
{
    public function render(): View
    {
        return view('livewire.dashboard.overview', [
            'activeUsers' => User::where('is_active', true)->count(),
            'activeCategories' => Category::where('is_active', true)->count(),
        ]);
    }
}
