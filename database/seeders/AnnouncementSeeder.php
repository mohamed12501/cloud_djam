<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Department;
use Illuminate\Database\Seeder;

class AnnouncementSeeder extends Seeder
{
    /**
     * Initial sample data only. Runs only while the announcements table is empty, so it never
     * overwrites administrator edits or re-creates announcements an administrator deleted.
     */
    public function run(): void
    {
        if (Announcement::query()->exists()) {
            $this->command?->info('Announcements already exist. Skipping sample announcements.');

            return;
        }

        $departments = Department::all()->keyBy('slug');

        $announcements = [
            [
                'title' => 'Spring Semester Orientation Week Schedule',
                'slug' => 'spring-semester-orientation-week-schedule',
                'department_slug' => null,
                'content' => "DJAM University welcomes all new and returning students to the Spring Semester Orientation Week.\n\nOrientation sessions will take place from Monday to Friday, 9:00 AM to 4:00 PM, in the Main Auditorium. Students will receive campus guides, meet faculty representatives, and learn about academic resources, student services, and extracurricular activities.\n\nAll first-year students are encouraged to attend the opening session on Monday morning.",
                'status' => Announcement::STATUS_PUBLISHED,
                'published_at' => now()->subDays(2),
            ],
            [
                'title' => 'Computer Science Department Hosts AI Research Seminar',
                'slug' => 'computer-science-department-hosts-ai-research-seminar',
                'department_slug' => 'computer-science',
                'content' => "The Department of Computer Science invites students and faculty to an AI Research Seminar focused on practical applications of machine learning in education and healthcare.\n\nThe seminar will feature guest speakers from academia and industry, followed by a Q&A session. Participants will gain insights into current research trends, ethical considerations, and career opportunities in artificial intelligence.\n\nDate: Next Wednesday\nTime: 2:00 PM\nLocation: Computer Science Building, Room 204",
                'status' => Announcement::STATUS_PUBLISHED,
                'published_at' => now()->subDays(5),
            ],
            [
                'title' => 'Mathematics Tutoring Center Extends Weekly Hours',
                'slug' => 'mathematics-tutoring-center-extends-weekly-hours',
                'department_slug' => 'mathematics',
                'content' => "The Mathematics Tutoring Center will extend its weekly operating hours to better support students during the midterm period.\n\nStarting this week, the center will be open Monday through Thursday from 10:00 AM to 6:00 PM and Friday from 10:00 AM to 3:00 PM. Tutoring services are available for calculus, linear algebra, statistics, and introductory mathematics courses.\n\nStudents are encouraged to bring course materials and specific questions to make the most of each session.",
                'status' => Announcement::STATUS_PUBLISHED,
                'published_at' => now()->subDays(7),
            ],
            [
                'title' => 'Physics Laboratory Safety Workshop',
                'slug' => 'physics-laboratory-safety-workshop',
                'department_slug' => 'physics',
                'content' => "The Department of Physics will hold a mandatory Laboratory Safety Workshop for all students enrolled in laboratory courses this semester.\n\nThe workshop will cover proper equipment handling, emergency procedures, protective equipment requirements, and reporting protocols. Attendance is required before students can participate in scheduled lab sessions.\n\nPlease check your departmental email for your assigned workshop time.",
                'status' => Announcement::STATUS_PUBLISHED,
                'published_at' => now()->subDays(10),
            ],
            [
                'title' => 'Economics Guest Lecture on Sustainable Development',
                'slug' => 'economics-guest-lecture-on-sustainable-development',
                'department_slug' => 'economics',
                'content' => "The Department of Economics is pleased to host a guest lecture on Sustainable Development and Economic Policy.\n\nThe lecture will examine how governments and organizations can balance economic growth with environmental responsibility. Students from all departments are welcome to attend.\n\nDate: Friday\nTime: 11:00 AM\nLocation: Economics Hall, Conference Room B",
                'status' => Announcement::STATUS_PUBLISHED,
                'published_at' => now()->subDays(12),
            ],
            [
                'title' => 'Civil Engineering Field Visit to City Infrastructure Project',
                'slug' => 'civil-engineering-field-visit-to-city-infrastructure-project',
                'department_slug' => 'civil-engineering',
                'content' => "Civil Engineering students will participate in a supervised field visit to a local city infrastructure project.\n\nThe visit will provide practical exposure to construction planning, structural design, materials management, and on-site safety practices. Participating students must complete the required safety form and wear appropriate protective equipment.\n\nTransportation details will be shared by the department office.",
                'status' => Announcement::STATUS_PUBLISHED,
                'published_at' => now()->subDays(15),
            ],
            [
                'title' => 'Electrical Engineering Capstone Project Guidelines Released',
                'slug' => 'electrical-engineering-capstone-project-guidelines-released',
                'department_slug' => 'electrical-engineering',
                'content' => "The Department of Electrical Engineering has released the updated Capstone Project Guidelines for final-year students.\n\nThe guidelines include project proposal requirements, evaluation criteria, milestone deadlines, and documentation standards. Students should review the document carefully and consult their academic advisors before submitting project proposals.\n\nThe proposal submission deadline is at the end of this month.",
                'status' => Announcement::STATUS_PUBLISHED,
                'published_at' => now()->subDays(18),
            ],
            [
                'title' => 'Library Digital Resources Maintenance Notice',
                'slug' => 'library-digital-resources-maintenance-notice',
                'department_slug' => null,
                'content' => "The university library will perform scheduled maintenance on its digital resources platform.\n\nDuring the maintenance window, access to online journals, e-books, and research databases may be temporarily unavailable. Physical library services will remain open as usual.\n\nWe apologize for the inconvenience and appreciate your patience while we improve the digital learning experience.",
                'status' => Announcement::STATUS_DRAFT,
                'published_at' => null,
            ],
        ];

        foreach ($announcements as $data) {
            $department = $data['department_slug'] ? $departments->get($data['department_slug']) : null;

            Announcement::firstOrCreate(
                ['slug' => $data['slug']],
                [
                    'department_id' => $department?->id,
                    'title' => $data['title'],
                    'content' => $data['content'],
                    'status' => $data['status'],
                    'published_at' => $data['published_at'],
                ]
            );
        }
    }
}
