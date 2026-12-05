<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_tests_run_against_isolated_mysql_database(): void
    {
        $this->assertSame('mysql', config('database.default'));
        $this->assertSame('djam_test', config('database.connections.mysql.database'));
    }

    public function test_department_announcement_relationships(): void
    {
        $department = Department::factory()->create();
        $announcement = Announcement::factory()->for($department)->create();

        $this->assertTrue($announcement->department->is($department));
        $this->assertTrue($department->announcements->first()->is($announcement));
    }

    public function test_deleting_a_department_nulls_announcement_department_instead_of_deleting(): void
    {
        $department = Department::factory()->create();
        $announcement = Announcement::factory()->for($department)->create();

        $department->delete();

        $this->assertDatabaseHas('announcements', ['id' => $announcement->id, 'department_id' => null]);
        $this->get(route('announcements.show', $announcement))->assertOk()->assertSee('General');
    }

    public function test_published_scope_excludes_drafts_and_future_dates(): void
    {
        $live = Announcement::factory()->create();
        Announcement::factory()->draft()->create();
        Announcement::factory()->scheduled()->create();
        Announcement::factory()->create(['status' => 'published', 'published_at' => null]);

        $this->assertSame([$live->id], Announcement::published()->pluck('id')->all());
    }

    public function test_seeders_are_idempotent_and_hash_admin_password(): void
    {
        config(['djam.admin.password' => 'seed-password-123', 'djam.admin.email' => 'seed-admin@example.test']);

        $this->seed(DatabaseSeeder::class);
        $counts = [User::count(), Department::count(), Announcement::count()];

        $this->seed(DatabaseSeeder::class);
        $this->assertSame($counts, [User::count(), Department::count(), Announcement::count()]);
        $this->assertSame([1, 6, 8], $counts);

        $admin = User::where('email', 'seed-admin@example.test')->sole();
        $this->assertNotSame('seed-password-123', $admin->password);
        $this->assertTrue(Hash::check('seed-password-123', $admin->password));
    }

    public function test_seeders_do_not_overwrite_existing_records(): void
    {
        Department::create(['name' => 'Computer Science', 'slug' => 'computer-science', 'description' => 'Custom description']);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame('Custom description', Department::where('slug', 'computer-science')->value('description'));
        $this->assertSame(1, Department::count());
    }

    public function test_seeders_do_not_recreate_deleted_departments_or_announcements(): void
    {
        config(['djam.admin.password' => 'seed-password-123']);
        $this->seed(DatabaseSeeder::class);

        Department::where('slug', 'physics')->sole()->announcements()->delete();
        Department::where('slug', 'physics')->delete();
        Announcement::where('slug', 'library-digital-resources-maintenance-notice')->delete();

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseMissing('departments', ['slug' => 'physics']);
        $this->assertDatabaseMissing('announcements', ['slug' => 'library-digital-resources-maintenance-notice']);
        $this->assertSame(5, Department::count());
        $this->assertSame(6, Announcement::count());
    }

    public function test_department_names_are_unique_in_the_database(): void
    {
        Department::factory()->create(['name' => 'Unique Name']);

        $this->expectException(UniqueConstraintViolationException::class);
        Department::factory()->create(['name' => 'Unique Name', 'slug' => 'a-different-slug']);
    }

    public function test_admin_seeder_skips_without_password(): void
    {
        config(['djam.admin.password' => null]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, User::count());
    }
}
