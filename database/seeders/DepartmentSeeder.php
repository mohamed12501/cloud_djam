<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DepartmentSeeder extends Seeder
{
    /**
     * Initial sample data only. Runs only while the departments table is empty, so it never
     * overwrites administrator edits or re-creates departments an administrator deleted.
     */
    public function run(): void
    {
        if (Department::query()->exists()) {
            $this->command?->info('Departments already exist. Skipping sample departments.');

            return;
        }

        $departments = [
            [
                'name' => 'Computer Science',
                'description' => 'The Department of Computer Science focuses on software engineering, artificial intelligence, data systems, and computational theory, preparing students for careers in technology and research.',
            ],
            [
                'name' => 'Mathematics',
                'description' => 'The Department of Mathematics provides a strong foundation in pure and applied mathematics, statistics, and mathematical modeling for scientific and industrial applications.',
            ],
            [
                'name' => 'Physics',
                'description' => 'The Department of Physics explores matter, energy, and the fundamental laws of nature through theoretical study, laboratory research, and modern scientific instrumentation.',
            ],
            [
                'name' => 'Economics',
                'description' => 'The Department of Economics examines markets, public policy, finance, and economic development, equipping students with analytical tools for business and public service.',
            ],
            [
                'name' => 'Civil Engineering',
                'description' => 'The Department of Civil Engineering trains students to design, build, and maintain infrastructure such as buildings, roads, bridges, and water systems with sustainability in mind.',
            ],
            [
                'name' => 'Electrical Engineering',
                'description' => 'The Department of Electrical Engineering covers electronics, power systems, communications, and embedded systems, combining theoretical knowledge with practical engineering skills.',
            ],
        ];

        foreach ($departments as $department) {
            $slug = Str::slug($department['name']);

            Department::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $department['name'],
                    'description' => $department['description'],
                ]
            );
        }
    }
}
