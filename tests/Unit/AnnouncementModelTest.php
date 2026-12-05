<?php

namespace Tests\Unit;

use App\Models\Announcement;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AnnouncementModelTest extends TestCase
{
    private function make(string $status, ?Carbon $publishedAt): Announcement
    {
        $announcement = new Announcement;
        $announcement->status = $status;
        $announcement->published_at = $publishedAt;

        return $announcement;
    }

    public function test_is_published_requires_status_and_past_date(): void
    {
        $this->assertTrue($this->make('published', Carbon::now()->subMinute())->isPublished());
        $this->assertFalse($this->make('published', Carbon::now()->addDay())->isPublished());
        $this->assertFalse($this->make('published', null)->isPublished());
        $this->assertFalse($this->make('draft', Carbon::now()->subDay())->isPublished());
    }

    public function test_is_scheduled_only_for_future_published_announcements(): void
    {
        $this->assertTrue($this->make('published', Carbon::now()->addDay())->isScheduled());
        $this->assertFalse($this->make('published', Carbon::now()->subDay())->isScheduled());
        $this->assertFalse($this->make('draft', Carbon::now()->addDay())->isScheduled());
    }
}
