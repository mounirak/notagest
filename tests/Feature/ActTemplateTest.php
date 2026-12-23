<?php

namespace Tests\Feature;

use App\Models\ActTemplate;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActTemplateTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Use SQLite :memory: for this test.');
        }
    }

    public function test_staff_can_manage_arabic_templates(): void
    {
        $this->seed(RoleSeeder::class);
        $this->actingAs(User::role('secretaire')->firstOrFail());
        $this->get('/modeles-actes/create')->assertOk();
        $data = ['title' => 'بيع', 'locale' => 'ar', 'body' => 'نص تجريبي'];
        $this->post('/modeles-actes', $data)->assertRedirect('/modeles-actes');
        $this->post('/modeles-actes', $data)->assertSessionHasErrors('title');
        $this->get('/modeles-actes')->assertOk()->assertSee('نص تجريبي')->assertSee('lang="ar" dir="rtl"', false);
        $this->actingAs(User::role('notaire')->firstOrFail());
        $id = ActTemplate::sole()->id;
        $this->get("/modeles-actes/$id/edit")->assertOk();
        $data['body'] = 'تعديل';
        $this->put("/modeles-actes/$id", $data)->assertRedirect('/modeles-actes');
        $this->assertDatabaseHas('act_templates', $data);
    }

    public function test_templates_are_private(): void
    {
        $this->get('/modeles-actes')->assertRedirect('/login');
        $this->seed(RoleSeeder::class);
        $this->actingAs(User::role('client')->firstOrFail());
        $this->get('/modeles-actes')->assertForbidden();
        $this->post('/modeles-actes')->assertForbidden();
    }
}
