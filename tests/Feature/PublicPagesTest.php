<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Department;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_shows_branding_departments_and_recent_published_announcements(): void
    {
        $department = Department::factory()->create(['name' => 'Computer Science']);
        Announcement::factory()->for($department)->create(['title' => 'Visible Published Notice']);
        Announcement::factory()->draft()->create(['title' => 'Hidden Draft Notice']);

        $this->get('/')
            ->assertOk()
            ->assertSee('DJAM University')
            ->assertSee('Computer Science')
            ->assertSee('Visible Published Notice')
            ->assertDontSee('Hidden Draft Notice')
            ->assertSee(route('departments.index'))
            ->assertSee(route('announcements.index'))
            ->assertSee(route('admin.login'));
    }

    public function test_homepage_shows_the_real_department_count(): void
    {
        Department::factory()->count(3)->create();

        $this->get('/')->assertOk()->assertSeeInOrder(['Academic Excellence', '3', 'Academic departments']);
    }

    public function test_homepage_empty_states(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('No announcements yet')
            ->assertSee('Departments coming soon');
    }

    public function test_departments_page_lists_departments_with_published_announcement_counts(): void
    {
        $department = Department::factory()->create([
            'name' => 'Physics',
            'description' => 'Matter, energy and the laws of nature.',
        ]);
        Announcement::factory()->count(2)->for($department)->create();
        Announcement::factory()->draft()->for($department)->create();

        $this->get('/departments')
            ->assertOk()
            ->assertSee('Physics')
            ->assertSee('Matter, energy and the laws of nature.')
            ->assertSee('2 announcements');
    }

    public function test_departments_page_empty_state(): void
    {
        $this->get('/departments')->assertOk()->assertSee('No departments available');
    }

    public function test_department_detail_page_shows_information_and_published_announcements(): void
    {
        $department = Department::factory()->create(['name' => 'Linguistics', 'description' => 'Languages and their structure.']);
        Announcement::factory()->for($department)->create(['title' => 'Linguistics Seminar']);
        Announcement::factory()->draft()->for($department)->create(['title' => 'Linguistics Draft']);
        Announcement::factory()->create(['title' => 'Other Department Notice']);

        $this->get('/departments')->assertSee(route('departments.show', $department));

        $this->get(route('departments.show', $department))
            ->assertOk()
            ->assertSee('Linguistics')
            ->assertSee('Languages and their structure.')
            ->assertSee('Linguistics Seminar')
            ->assertDontSee('Linguistics Draft')
            ->assertDontSee('Other Department Notice')
            ->assertSee(route('departments.index'));
    }

    public function test_department_detail_page_empty_state(): void
    {
        $department = Department::factory()->create();

        $this->get(route('departments.show', $department))->assertOk()->assertSee('No announcements yet');
    }

    public function test_announcement_detail_links_to_its_department(): void
    {
        $department = Department::factory()->create();
        $announcement = Announcement::factory()->for($department)->create();

        $this->get(route('announcements.show', $announcement))->assertSee(route('departments.show', $department));
    }

    public function test_announcements_index_lists_only_published_newest_first(): void
    {
        Announcement::factory()->create(['title' => 'Older Notice', 'published_at' => now()->subDays(5)]);
        Announcement::factory()->create(['title' => 'Newer Notice', 'published_at' => now()->subDay()]);
        Announcement::factory()->draft()->create(['title' => 'Draft Notice']);
        Announcement::factory()->scheduled()->create(['title' => 'Future Notice']);

        $this->get('/announcements')
            ->assertOk()
            ->assertSeeInOrder(['Newer Notice', 'Older Notice'])
            ->assertDontSee('Draft Notice')
            ->assertDontSee('Future Notice');
    }

    public function test_announcements_index_paginates_nine_per_page(): void
    {
        foreach (range(1, 10) as $i) {
            Announcement::factory()->create([
                'title' => sprintf('Paged Notice %02d', $i),
                'published_at' => now()->subDays($i),
            ]);
        }

        $this->get('/announcements')
            ->assertOk()
            ->assertSee('Paged Notice 01')
            ->assertDontSee('Paged Notice 10')
            ->assertSee('announcements?page=2', false);

        $this->get('/announcements?page=2')
            ->assertOk()
            ->assertSee('Paged Notice 10')
            ->assertDontSee('Paged Notice 01');
    }

    public function test_announcements_index_empty_state(): void
    {
        $this->get('/announcements')->assertOk()->assertSee('No announcements published');
    }

    public function test_published_announcement_detail_page(): void
    {
        $department = Department::factory()->create(['name' => 'Economics']);
        $announcement = Announcement::factory()->for($department)->create([
            'title' => 'Guest Lecture',
            'content' => 'Lecture body text.',
            'published_at' => now()->setDate(2026, 3, 14)->setTime(10, 0),
        ]);

        $this->get(route('announcements.show', $announcement))
            ->assertOk()
            ->assertSee('Guest Lecture')
            ->assertSee('Lecture body text.')
            ->assertSee('Economics')
            ->assertSee('March 14, 2026')
            ->assertSee(route('announcements.index'));
    }

    public function test_announcement_without_department_is_labelled_general(): void
    {
        $announcement = Announcement::factory()->create();

        $this->get(route('announcements.show', $announcement))->assertOk()->assertSee('General');
    }

    public function test_draft_and_scheduled_announcements_are_not_publicly_accessible(): void
    {
        $draft = Announcement::factory()->draft()->create();
        $scheduled = Announcement::factory()->scheduled()->create();

        $this->get(route('announcements.show', $draft))->assertNotFound();
        $this->get(route('announcements.show', $scheduled))->assertNotFound();
    }

    public function test_invalid_announcement_ids_return_404(): void
    {
        $this->get('/announcements/999999')->assertNotFound()->assertSee('Page not found');
        $this->get('/announcements/not-a-number')->assertNotFound();
    }

    public function test_announcement_content_is_html_escaped(): void
    {
        $announcement = Announcement::factory()->create([
            'title' => '<script>alert("t")</script>',
            'content' => '<img src=x onerror=alert(1)>',
        ]);

        $this->get(route('announcements.show', $announcement))
            ->assertOk()
            ->assertDontSee('<script>alert("t")</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false);
    }

    public function test_health_endpoints(): void
    {
        $this->getJson('/health')->assertOk()->assertExactJson(['status' => 'ok']);
        $this->get('/up')->assertOk();
    }
}
