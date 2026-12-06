<?php

namespace Database\Seeders;

use App\Enums\DepartmentType;
use App\Models\Application;
use App\Models\Department;
use App\Models\Exam;
use App\Models\Question;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->superAdmin()->create(['name' => 'Demo Administrator', 'email' => 'admin@example.com']);

        $nursing = Department::create(['name' => 'Department of Nursing Science', 'type' => DepartmentType::Academic]);
        $registry = Department::create(['name' => 'Registry', 'type' => DepartmentType::Administrative]);
        $clinic = Department::create(['name' => 'University Health Services', 'type' => DepartmentType::Clinical]);

        $lecturer = Vacancy::factory()->published()->create(['title' => 'Lecturer II', 'department_id' => $nursing->id, 'category' => 'academic', 'grade_level' => 'CONUASS 3']);
        Vacancy::factory()->published()->create(['title' => 'Assistant Registrar', 'department_id' => $registry->id, 'category' => 'senior_non_teaching', 'grade_level' => 'CONTISS 8', 'closes_at' => today()->addDays(5)]);
        Vacancy::factory()->published()->create(['title' => 'Medical Laboratory Scientist', 'department_id' => $clinic->id, 'category' => 'clinical', 'grade_level' => 'CONHESS 7']);
        Vacancy::factory()->create(['title' => 'Senior Lecturer (draft)', 'department_id' => $nursing->id, 'category' => 'academic']);

        Application::factory()->count(6)->create(['vacancy_id' => $lecturer->id]);

        $exam = Exam::factory()->create(['vacancy_id' => $lecturer->id, 'title' => 'Lecturer II Screening Test']);
        foreach (range(1, 5) as $number) {
            $question = Question::factory()->create(['exam_id' => $exam->id]);
            $question->options()->createMany([
                ['body' => 'Correct answer '.$number, 'is_correct' => true, 'position' => 0],
                ['body' => 'Option two', 'position' => 1],
                ['body' => 'Option three', 'position' => 2],
                ['body' => 'Option four', 'position' => 3],
            ]);
        }
    }
}
