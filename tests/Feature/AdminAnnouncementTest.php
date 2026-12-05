<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminAnnouncementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['name' => 'Test Admin']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Exam Timetable Released',
            'content' => 'The final exam timetable is now available.',
            'department_id' => '',
            'status' => Announcement::STATUS_PUBLISHED,
            'published_at' => '',
        ], $overrides);
    }

    public function test_dashboard_counts_match_database_records(): void
    {
        Department::factory()->count(4)->create();
        Announcement::factory()->count(3)->create();
        Announcement::factory()->scheduled()->create(['title' => 'Scheduled One']);
        Announcement::factory()->count(2)->draft()->create();

        $response = $this->actingAs($this->admin)->get('/admin')->assertOk();

        $data = $response->viewData('totalDepartments');
        $this->assertSame(Department::count(), $data);
        $this->assertSame(4, $data);
        $this->assertSame(6, $response->viewData('totalAnnouncements'));
        $this->assertSame(3, $response->viewData('publishedAnnouncements'));
        $this->assertSame(1, $response->viewData('scheduledAnnouncements'));
        $this->assertSame(2, $response->viewData('draftAnnouncements'));
        $this->assertCount(5, $response->viewData('recentAnnouncements'));
        $response->assertSee('Test Admin')->assertSee('Scheduled');
    }

    public function test_admin_index_lists_all_announcements_including_drafts(): void
    {
        Announcement::factory()->create(['title' => 'Live Item']);
        Announcement::factory()->draft()->create(['title' => 'Draft Item']);

        $this->actingAs($this->admin)->get('/admin/announcements')
            ->assertOk()
            ->assertSee('Live Item')
            ->assertSee('Draft Item')
            ->assertSee('Create Announcement');
    }

    public function test_create_form_loads_with_departments_and_statuses(): void
    {
        Department::factory()->create(['name' => 'Mathematics']);

        $this->actingAs($this->admin)->get('/admin/announcements/create')
            ->assertOk()
            ->assertSee('Mathematics')
            ->assertSee('value="draft"', false)
            ->assertSee('value="published"', false);
    }

    public function test_valid_published_announcement_is_created_and_visible_publicly(): void
    {
        $department = Department::factory()->create();

        $this->actingAs($this->admin)
            ->post('/admin/announcements', $this->validPayload(['department_id' => $department->id]))
            ->assertRedirect(route('admin.announcements.index'))
            ->assertSessionHas('status', 'Announcement created successfully.');

        $announcement = Announcement::sole();
        $this->assertSame('Exam Timetable Released', $announcement->title);
        $this->assertSame('exam-timetable-released', $announcement->slug);
        $this->assertSame($department->id, $announcement->department_id);
        $this->assertNotNull($announcement->published_at);

        $this->actingAs($this->admin)->get('/admin/announcements')->assertSee('Exam Timetable Released');
        $this->get('/announcements')->assertSee('Exam Timetable Released');
        $this->get(route('announcements.show', $announcement))->assertOk();
    }

    public function test_draft_announcement_is_created_but_not_public(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/announcements', $this->validPayload(['status' => 'draft']))
            ->assertRedirect(route('admin.announcements.index'));

        $announcement = Announcement::sole();
        $this->assertNull($announcement->published_at);
        $this->get('/announcements')->assertDontSee('Exam Timetable Released');
        $this->get(route('announcements.show', $announcement))->assertNotFound();
    }

    public function test_explicit_publication_date_is_stored(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/announcements', $this->validPayload(['published_at' => '2026-02-10T09:30']));

        $this->assertSame('2026-02-10 09:30:00', Announcement::sole()->published_at->format('Y-m-d H:i:s'));
    }

    public function test_duplicate_titles_get_unique_slugs(): void
    {
        $this->actingAs($this->admin)->post('/admin/announcements', $this->validPayload());
        $this->actingAs($this->admin)->post('/admin/announcements', $this->validPayload());

        $this->assertSame(
            ['exam-timetable-released', 'exam-timetable-released-2'],
            Announcement::orderBy('id')->pluck('slug')->all()
        );
    }

    public function test_very_long_title_produces_a_slug_that_fits_the_column(): void
    {
        $title = str_repeat('a', 255);

        $this->actingAs($this->admin)->post('/admin/announcements', $this->validPayload(['title' => $title]));
        $this->actingAs($this->admin)->post('/admin/announcements', $this->validPayload(['title' => $title]));

        $this->assertSame(2, Announcement::count());
        foreach (Announcement::pluck('slug') as $slug) {
            $this->assertLessThanOrEqual(255, strlen($slug));
        }
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidPayloads(): array
    {
        return [
            'missing title' => [['title' => ''], 'title'],
            'missing content' => [['content' => ''], 'content'],
            'title too long' => [['title' => str_repeat('x', 256)], 'title'],
            'content too long' => [['content' => str_repeat('x', 15001)], 'content'],
            'invalid date' => [['published_at' => 'not-a-date'], 'published_at'],
            'date beyond MySQL TIMESTAMP range' => [['published_at' => '2045-01-01T10:00'], 'published_at'],
            'unknown department' => [['department_id' => 999999], 'department_id'],
            'non-numeric department' => [['department_id' => 'abc'], 'department_id'],
            'invalid status' => [['status' => 'archived'], 'status'],
            'missing status' => [['status' => ''], 'status'],
        ];
    }

    #[DataProvider('invalidPayloads')]
    public function test_invalid_data_is_rejected_on_create(array $overrides, string $field): void
    {
        $this->actingAs($this->admin)
            ->from('/admin/announcements/create')
            ->post('/admin/announcements', $this->validPayload($overrides))
            ->assertRedirect('/admin/announcements/create')
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('announcements', 0);
    }

    #[DataProvider('invalidPayloads')]
    public function test_invalid_data_is_rejected_on_update(array $overrides, string $field): void
    {
        $announcement = Announcement::factory()->create(['title' => 'Original Title']);

        $this->actingAs($this->admin)
            ->put(route('admin.announcements.update', $announcement), $this->validPayload($overrides))
            ->assertSessionHasErrors($field);

        $this->assertSame('Original Title', $announcement->fresh()->title);
    }

    public function test_maximum_length_content_is_accepted(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/announcements', $this->validPayload(['content' => str_repeat('é', 15000)]))
            ->assertSessionHasNoErrors();

        $this->assertSame(15000, mb_strlen(Announcement::sole()->content));
    }

    public function test_edit_form_loads_with_current_values(): void
    {
        $announcement = Announcement::factory()->create(['title' => 'Editable Title']);

        $this->actingAs($this->admin)->get(route('admin.announcements.edit', $announcement))
            ->assertOk()
            ->assertSee('Editable Title')
            ->assertSee('name="_method" value="PUT"', false);
    }

    public function test_update_changes_existing_row_without_creating_duplicates(): void
    {
        $from = Department::factory()->create();
        $to = Department::factory()->create();
        $announcement = Announcement::factory()->for($from)->create(['title' => 'Old Title']);

        $this->actingAs($this->admin)
            ->put(route('admin.announcements.update', $announcement), $this->validPayload([
                'title' => 'New Title',
                'content' => 'New content.',
                'department_id' => $to->id,
                'status' => 'published',
            ]))
            ->assertRedirect(route('admin.announcements.index'))
            ->assertSessionHas('status', 'Announcement updated successfully.');

        $this->assertDatabaseCount('announcements', 1);
        $fresh = $announcement->fresh();
        $this->assertSame('New Title', $fresh->title);
        $this->assertSame('new-title', $fresh->slug);
        $this->assertSame('New content.', $fresh->content);
        $this->assertSame($to->id, $fresh->department_id);

        $this->get(route('announcements.show', $announcement))->assertSee('New Title')->assertDontSee('Old Title');
    }

    public function test_updating_without_title_change_keeps_slug(): void
    {
        $announcement = Announcement::factory()->create(['title' => 'Stable Title', 'slug' => 'stable-title']);

        $this->actingAs($this->admin)->put(
            route('admin.announcements.update', $announcement),
            $this->validPayload(['title' => 'Stable Title'])
        );

        $this->assertSame('stable-title', $announcement->fresh()->slug);
    }

    public function test_unpublishing_hides_announcement_from_public_site(): void
    {
        $announcement = Announcement::factory()->create(['title' => 'Soon Hidden']);
        $this->get(route('announcements.show', $announcement))->assertOk();

        $this->actingAs($this->admin)->put(
            route('admin.announcements.update', $announcement),
            $this->validPayload(['title' => 'Soon Hidden', 'status' => 'draft', 'published_at' => ''])
        );

        $this->assertSame('draft', $announcement->fresh()->status);
        $this->get(route('announcements.show', $announcement))->assertNotFound();
        $this->get('/announcements')->assertDontSee('Soon Hidden');
    }

    public function test_delete_removes_only_that_announcement_and_keeps_department(): void
    {
        $department = Department::factory()->create();
        $target = Announcement::factory()->for($department)->create(['title' => 'Delete Me']);
        $other = Announcement::factory()->for($department)->create(['title' => 'Keep Me']);

        $this->actingAs($this->admin)->get('/admin/announcements')
            ->assertSee('Are you sure you want to delete this announcement?');

        $this->actingAs($this->admin)
            ->delete(route('admin.announcements.destroy', $target))
            ->assertRedirect(route('admin.announcements.index'))
            ->assertSessionHas('status', 'Announcement deleted successfully.');

        $this->assertDatabaseMissing('announcements', ['id' => $target->id]);
        $this->assertDatabaseHas('announcements', ['id' => $other->id]);
        $this->assertDatabaseHas('departments', ['id' => $department->id]);

        $this->actingAs($this->admin)->get('/admin/announcements')->assertDontSee('Delete Me')->assertSee('Keep Me');
        $this->get('/announcements')->assertDontSee('Delete Me');
        $this->get(route('announcements.show', $target))->assertNotFound();
    }

    public function test_admin_routes_return_404_for_missing_announcements(): void
    {
        $this->actingAs($this->admin)->get('/admin/announcements/999999/edit')->assertNotFound();
        $this->actingAs($this->admin)->put('/admin/announcements/999999', $this->validPayload())->assertNotFound();
        $this->actingAs($this->admin)->delete('/admin/announcements/999999')->assertNotFound();
    }

    public function test_mass_assignment_of_unexpected_fields_is_ignored(): void
    {
        $this->actingAs($this->admin)->post('/admin/announcements', $this->validPayload([
            'id' => 4242,
            'slug' => 'attacker-chosen-slug',
            'created_at' => '2000-01-01 00:00:00',
        ]));

        $announcement = Announcement::sole();
        $this->assertNotSame(4242, $announcement->id);
        $this->assertSame(Str::slug('Exam Timetable Released'), $announcement->slug);
        $this->assertTrue($announcement->created_at->isToday());
    }
}
