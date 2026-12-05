<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminDepartmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Biology',
            'description' => 'Life sciences, genetics and ecology.',
        ], $overrides);
    }

    public function test_guests_cannot_access_or_modify_departments(): void
    {
        $department = Department::factory()->create(['name' => 'Original']);
        $login = route('admin.login');

        $this->get('/admin/departments')->assertRedirect($login);
        $this->get('/admin/departments/create')->assertRedirect($login);
        $this->get("/admin/departments/{$department->id}/edit")->assertRedirect($login);
        $this->post('/admin/departments', $this->payload())->assertRedirect($login);
        $this->put("/admin/departments/{$department->id}", $this->payload())->assertRedirect($login);
        $this->delete("/admin/departments/{$department->id}")->assertRedirect($login);

        $this->assertSame(1, Department::count());
        $this->assertSame('Original', $department->fresh()->name);
    }

    public function test_index_lists_departments_with_announcement_counts(): void
    {
        $department = Department::factory()->create(['name' => 'Chemistry']);
        Announcement::factory()->count(2)->for($department)->create();
        Announcement::factory()->draft()->for($department)->create();

        $this->actingAs($this->admin)->get('/admin/departments')
            ->assertOk()
            ->assertSee('Chemistry')
            ->assertSee('3 total')
            ->assertSee('2 public');
    }

    public function test_admin_navigation_links_to_departments(): void
    {
        $this->actingAs($this->admin)->get('/admin')->assertSee(route('admin.departments.index'));
    }

    public function test_create_department(): void
    {
        $this->actingAs($this->admin)->get('/admin/departments/create')->assertOk()->assertSee('Create Department');

        $this->actingAs($this->admin)
            ->post('/admin/departments', $this->payload(['name' => '  Biology   Sciences ']))
            ->assertRedirect(route('admin.departments.index'))
            ->assertSessionHas('status', 'Department created successfully.');

        $department = Department::sole();
        $this->assertSame('Biology Sciences', $department->name);
        $this->assertSame('biology-sciences', $department->slug);
    }

    public function test_created_department_appears_on_public_pages_and_announcement_form(): void
    {
        $this->actingAs($this->admin)->post('/admin/departments', $this->payload());
        $department = Department::sole();

        $this->get('/departments')->assertSee('Biology')->assertSee('Life sciences, genetics and ecology.');
        $this->get('/')->assertSee('Biology');
        $this->get(route('departments.show', $department))->assertOk()->assertSee('Biology');
        $this->actingAs($this->admin)->get('/admin/announcements/create')->assertSee('Biology');
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidPayloads(): array
    {
        return [
            'missing name' => [['name' => ''], 'name'],
            'whitespace-only name' => [['name' => '    '], 'name'],
            'one-character name' => [['name' => 'A'], 'name'],
            'name too long' => [['name' => str_repeat('n', 256)], 'name'],
            'name is array' => [['name' => ['x']], 'name'],
            'missing description' => [['description' => ''], 'description'],
            'description too long' => [['description' => str_repeat('d', 5001)], 'description'],
        ];
    }

    #[DataProvider('invalidPayloads')]
    public function test_invalid_department_data_is_rejected(array $overrides, string $field): void
    {
        $this->actingAs($this->admin)
            ->from('/admin/departments/create')
            ->post('/admin/departments', $this->payload($overrides))
            ->assertRedirect('/admin/departments/create')
            ->assertSessionHasErrors($field);

        $this->assertSame(0, Department::count());
    }

    public function test_duplicate_names_are_rejected_case_and_whitespace_insensitively(): void
    {
        Department::factory()->create(['name' => 'Biology']);

        $this->actingAs($this->admin)
            ->post('/admin/departments', $this->payload(['name' => ' Biology ']))
            ->assertSessionHasErrors(['name' => 'A department with this name already exists.']);

        $this->actingAs($this->admin)
            ->post('/admin/departments', $this->payload(['name' => 'BIOLOGY']))
            ->assertSessionHasErrors('name');

        $this->assertSame(1, Department::count());
    }

    public function test_edit_department_updates_row_and_public_pages(): void
    {
        $department = Department::factory()->create(['name' => 'Old Name', 'description' => 'Old description.']);
        $announcement = Announcement::factory()->for($department)->create();

        $this->actingAs($this->admin)->get(route('admin.departments.edit', $department))
            ->assertOk()->assertSee('Old Name')->assertSee('name="_method" value="PUT"', false);

        $this->actingAs($this->admin)
            ->put(route('admin.departments.update', $department), $this->payload(['name' => 'New Name', 'description' => 'New description.']))
            ->assertRedirect(route('admin.departments.index'))
            ->assertSessionHas('status', 'Department updated successfully.');

        $this->assertSame(1, Department::count());
        $fresh = $department->fresh();
        $this->assertSame('New Name', $fresh->name);
        $this->assertSame('new-name', $fresh->slug);
        $this->assertSame($department->id, $announcement->fresh()->department_id);

        $this->get('/departments')->assertSee('New Name')->assertSee('New description.')->assertDontSee('Old Name');
        $this->get(route('departments.show', $department))->assertSee('New Name');
        $this->get(route('announcements.show', $announcement))->assertSee('New Name')->assertDontSee('Old Name');
    }

    public function test_editing_without_renaming_keeps_name_and_slug_valid(): void
    {
        $department = Department::factory()->create(['name' => 'Physics', 'slug' => 'physics']);

        $this->actingAs($this->admin)
            ->put(route('admin.departments.update', $department), $this->payload(['name' => 'Physics', 'description' => 'Updated.']))
            ->assertSessionHasNoErrors();

        $this->assertSame('physics', $department->fresh()->slug);
        $this->assertSame('Updated.', $department->fresh()->description);
    }

    public function test_cannot_rename_to_another_departments_name(): void
    {
        Department::factory()->create(['name' => 'Physics']);
        $department = Department::factory()->create(['name' => 'Chemistry']);

        $this->actingAs($this->admin)
            ->put(route('admin.departments.update', $department), $this->payload(['name' => 'Physics']))
            ->assertSessionHasErrors('name');

        $this->assertSame('Chemistry', $department->fresh()->name);
    }

    public function test_delete_empty_department(): void
    {
        $department = Department::factory()->create(['name' => 'Disposable']);
        $other = Department::factory()->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.departments.destroy', $department))
            ->assertRedirect(route('admin.departments.index'))
            ->assertSessionHas('status', 'Department deleted successfully.');

        $this->assertDatabaseMissing('departments', ['id' => $department->id]);
        $this->assertDatabaseHas('departments', ['id' => $other->id]);
        $this->get('/departments')->assertDontSee('Disposable');
        $this->get(route('departments.show', $department))->assertNotFound();
    }

    public function test_department_with_announcements_cannot_be_deleted(): void
    {
        $department = Department::factory()->create(['name' => 'Busy Dept']);
        $announcements = Announcement::factory()->count(2)->for($department)->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.departments.destroy', $department))
            ->assertRedirect(route('admin.departments.index'))
            ->assertSessionHas('error', 'Cannot delete "Busy Dept": it still has 2 announcements. Reassign or delete them first.');

        $this->assertDatabaseHas('departments', ['id' => $department->id]);
        foreach ($announcements as $announcement) {
            $this->assertSame($department->id, $announcement->fresh()->department_id);
        }

        // The UI disables the button and the error flash is rendered.
        $this->actingAs($this->admin)->get('/admin/departments')
            ->assertSee('Reassign or delete its 2 announcements first')
            ->assertDontSee('action="'.route('admin.departments.destroy', $department).'"', false);
    }

    public function test_department_can_be_deleted_after_its_announcements_are_reassigned(): void
    {
        $from = Department::factory()->create();
        $to = Department::factory()->create();
        $announcement = Announcement::factory()->for($from)->create(['title' => 'Moving Notice']);

        $this->actingAs($this->admin)->put(route('admin.announcements.update', $announcement), [
            'title' => 'Moving Notice', 'content' => 'Body', 'department_id' => $to->id,
            'status' => 'published', 'published_at' => '',
        ]);
        $this->actingAs($this->admin)->delete(route('admin.departments.destroy', $from))
            ->assertSessionHas('status', 'Department deleted successfully.');

        $this->assertDatabaseMissing('departments', ['id' => $from->id]);
        $this->assertSame($to->id, $announcement->fresh()->department_id);
    }

    public function test_missing_or_non_numeric_departments_return_404(): void
    {
        $this->actingAs($this->admin)->get('/admin/departments/999999/edit')->assertNotFound();
        $this->actingAs($this->admin)->put('/admin/departments/999999', $this->payload())->assertNotFound();
        $this->actingAs($this->admin)->delete('/admin/departments/999999')->assertNotFound();
        $this->actingAs($this->admin)->get('/admin/departments/abc/edit')->assertNotFound();
        $this->get('/departments/999999')->assertNotFound();
        $this->get('/departments/abc')->assertNotFound();
    }

    public function test_slug_and_id_cannot_be_mass_assigned(): void
    {
        $this->actingAs($this->admin)->post('/admin/departments', $this->payload(['slug' => 'hacked', 'id' => 777]));

        $department = Department::sole();
        $this->assertSame('biology', $department->slug);
        $this->assertNotSame(777, $department->id);
    }

    public function test_department_content_is_escaped(): void
    {
        $department = Department::factory()->create(['name' => '<b>Bold</b> Dept', 'description' => '<script>alert(1)</script>']);

        $this->get(route('departments.show', $department))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;b&gt;Bold&lt;/b&gt; Dept', false);
    }
}
