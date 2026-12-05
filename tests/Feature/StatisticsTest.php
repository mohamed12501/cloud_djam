<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatisticsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
    }

    /** @return array<string, int> */
    private function dashboard(): array
    {
        $response = $this->actingAs($this->admin)->get('/admin')->assertOk();

        return [
            'departments' => $response->viewData('totalDepartments'),
            'total' => $response->viewData('totalAnnouncements'),
            'published' => $response->viewData('publishedAnnouncements'),
            'scheduled' => $response->viewData('scheduledAnnouncements'),
            'drafts' => $response->viewData('draftAnnouncements'),
        ];
    }

    /** @return array<string, int> */
    private function database(): array
    {
        return [
            'departments' => Department::count(),
            'total' => Announcement::count(),
            'published' => Announcement::where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now())->count(),
            'scheduled' => Announcement::where('status', 'published')->where('published_at', '>', now())->count(),
            'drafts' => Announcement::where('status', 'draft')->count(),
        ];
    }

    public function test_dashboard_statistics_match_database_records(): void
    {
        $departments = Department::factory()->count(3)->create();
        Announcement::factory()->count(4)->for($departments[0])->create();
        Announcement::factory()->count(2)->scheduled()->create();
        Announcement::factory()->count(3)->draft()->for($departments[1])->create();

        $stats = $this->dashboard();

        $this->assertSame($this->database(), $stats);
        $this->assertSame(['departments' => 3, 'total' => 9, 'published' => 4, 'scheduled' => 2, 'drafts' => 3], $stats);
        $this->assertSame($stats['total'], $stats['published'] + $stats['scheduled'] + $stats['drafts']);
    }

    public function test_dashboard_renders_the_numbers(): void
    {
        Department::factory()->count(2)->create();
        Announcement::factory()->count(5)->create();
        Announcement::factory()->scheduled()->create();
        Announcement::factory()->draft()->create();

        $this->actingAs($this->admin)->get('/admin')
            ->assertSeeInOrder(['Total Departments', '2', 'Total Announcements', '7', 'Published', '5', '1 scheduled', 'Drafts', '1']);
    }

    public function test_dashboard_statistics_update_after_creating_editing_and_deleting(): void
    {
        $this->assertSame(['departments' => 0, 'total' => 0, 'published' => 0, 'scheduled' => 0, 'drafts' => 0], $this->dashboard());

        $this->actingAs($this->admin)->post('/admin/departments', ['name' => 'Geology', 'description' => 'Rocks.']);
        $department = Department::sole();
        $this->assertSame(1, $this->dashboard()['departments']);

        $this->actingAs($this->admin)->post('/admin/announcements', [
            'title' => 'Draft One', 'content' => 'Body', 'department_id' => $department->id, 'status' => 'draft', 'published_at' => '',
        ]);
        $this->assertSame(['departments' => 1, 'total' => 1, 'published' => 0, 'scheduled' => 0, 'drafts' => 1], $this->dashboard());

        $announcement = Announcement::sole();
        $this->actingAs($this->admin)->put(route('admin.announcements.update', $announcement), [
            'title' => 'Draft One', 'content' => 'Body', 'department_id' => $department->id, 'status' => 'published', 'published_at' => '',
        ]);
        $this->assertSame(['departments' => 1, 'total' => 1, 'published' => 1, 'scheduled' => 0, 'drafts' => 0], $this->dashboard());

        $this->actingAs($this->admin)->delete(route('admin.announcements.destroy', $announcement));
        $this->actingAs($this->admin)->delete(route('admin.departments.destroy', $department));
        $this->assertSame(['departments' => 0, 'total' => 0, 'published' => 0, 'scheduled' => 0, 'drafts' => 0], $this->dashboard());
        $this->assertSame($this->database(), $this->dashboard());
    }

    public function test_homepage_statistics_are_counted_from_the_database(): void
    {
        Department::factory()->count(4)->create();
        Announcement::factory()->count(3)->create();
        Announcement::factory()->scheduled()->create();
        Announcement::factory()->draft()->create();

        $this->get('/')
            ->assertSeeInOrder(['Academic Excellence', '4', 'Academic departments'])
            ->assertSeeInOrder(['Official Updates', '3', 'Published announcements'])
            ->assertDontSee('>Open<', false);
    }

    public function test_homepage_statistics_update_when_records_change(): void
    {
        $department = Department::factory()->create();
        $this->get('/')->assertSeeInOrder(['Academic Excellence', '1', 'Academic department ']);

        $department->delete();
        Announcement::factory()->count(2)->create();

        $this->get('/')
            ->assertSeeInOrder(['Academic Excellence', '0', 'Academic departments'])
            ->assertSeeInOrder(['Official Updates', '2', 'Published announcements']);
    }

    public function test_public_department_counts_only_include_published_announcements(): void
    {
        $department = Department::factory()->create(['name' => 'Counted']);
        Announcement::factory()->count(3)->for($department)->create();
        Announcement::factory()->scheduled()->for($department)->create();
        Announcement::factory()->draft()->for($department)->create();

        $this->get('/departments')->assertSee('3 announcements');
        $this->get(route('departments.show', $department))->assertSee('3 published announcements');
    }
}
