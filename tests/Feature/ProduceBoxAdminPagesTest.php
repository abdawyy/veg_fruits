<?php

namespace Tests\Feature;

use App\Filament\Resources\ProduceBoxes\Pages\EditProduceBox;
use App\Filament\Resources\ProduceBoxes\Pages\ListProduceBoxes;
use App\Filament\Resources\ProduceBoxes\ProduceBoxResource;
use App\Models\ProduceBox;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class ProduceBoxAdminPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_box_pages_keep_the_record_key_used_by_the_edit_url(): void
    {
        $box = ProduceBox::query()->create([
            'name' => ['en' => 'Weekly Box', 'ar' => 'صندوق أسبوعي'],
            'slug' => ['en' => 'weekly-box', 'ar' => 'weekly-box'],
            'price' => 100,
            'is_active' => true,
        ]);

        $loaded = ProduceBoxResource::getEloquentQuery()->whereKey($box->id)->first();

        $this->assertNotNull($loaded);
        $this->assertSame($box->id, $loaded->getKey());
        $this->assertStringContainsString(
            (string) $box->id,
            ProduceBoxResource::getUrl('edit', ['record' => $loaded]),
        );

        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(ListProduceBoxes::class)
            ->assertCanSeeTableRecords([$box]);

        Livewire::actingAs($admin)
            ->test(EditProduceBox::class, ['record' => $box->getRouteKey()])
            ->assertSuccessful();
    }

    private function admin(): User
    {
        $role = Role::findOrCreate('super_admin', 'web');

        foreach (['ViewAny', 'View', 'Update'] as $ability) {
            $role->givePermissionTo(Permission::findOrCreate("{$ability}:ProduceBox", 'web'));
        }

        $admin = User::factory()->admin()->create();
        $admin->assignRole($role);

        return $admin;
    }
}
