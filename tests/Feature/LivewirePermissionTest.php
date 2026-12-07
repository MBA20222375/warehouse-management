<?php

namespace Tests\Feature;

use App\Livewire\Settings\Index as SettingsIndex;
use App\Livewire\Users\Index as UsersIndex;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * A component checks its permission on mount, but Livewire keeps the page
 * alive between actions, so the check has to run again on every request.
 * Otherwise a member of staff whose permission was taken away keeps working
 * the screen they already had open.
 */
class LivewirePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_stop_saving_once_the_permission_is_taken_away(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $component = Livewire::actingAs($admin)->test(SettingsIndex::class);
        $component->assertOk();

        $admin->forceFill(['role' => 'viewer'])->save();

        $component->call('saveCompany')->assertForbidden();
    }

    public function test_the_users_screen_stops_working_once_the_permission_is_taken_away(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $component = Livewire::actingAs($admin)->test(UsersIndex::class);
        $component->assertOk();

        $admin->forceFill(['role' => 'manager'])->save();

        $component->call('savePermissions')->assertForbidden();
    }
}
