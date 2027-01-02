<?php

namespace Tests\Feature;

use App\Filament\Widgets\GrafikKunjunganWidget;
use App\Filament\Widgets\GrafikMetodeWidget;
use App\Filament\Widgets\JadwalPerhatianWidget;
use App\Filament\Widgets\StatistikKbWidget;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_dan_widget_dapat_ditampilkan(): void
    {
        $bidan = User::create([
            'name' => 'Bidan', 'email' => 'bidan@uji.test',
            'password' => 'password', 'role' => 'bidan', 'is_active' => true,
        ]);
        $this->actingAs($bidan);

        $this->get('/admin')->assertOk();

        foreach ([StatistikKbWidget::class, GrafikKunjunganWidget::class,
            GrafikMetodeWidget::class, JadwalPerhatianWidget::class] as $widget) {
            Livewire::test($widget)->assertOk();
        }
    }
}
