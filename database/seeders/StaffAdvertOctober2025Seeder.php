<?php

namespace Database\Seeders;

use App\Enums\DepartmentType;
use App\Enums\EmploymentType;
use App\Enums\JobCategory;
use App\Enums\VacancyStatus;
use App\Models\Department;
use App\Models\Vacancy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class StaffAdvertOctober2025Seeder extends Seeder
{
    private const MEDICAL_NOTE = 'The candidate applying for the position of %s in the medical related field must possess MBBS plus the final of the fellowship of the National Postgraduate Medical College Nigeria and its equivalent.';

    public function run(): void
    {
        $opens = Carbon::parse('2026-12-06');
        $closes = Carbon::parse('2027-01-17');

        $teaching = Department::firstOrCreate(['name' => 'Colleges, Faculties and Departments (Teaching)'], ['type' => DepartmentType::Academic]);
        $nonTeaching = Department::firstOrCreate(['name' => 'University Establishment (Non-Teaching)'], ['type' => DepartmentType::Administrative]);

        $choices = collect($this->teachingStructure())
            ->flatMap(fn (array $faculties, string $college) => collect($faculties)->flatMap(
                fn (array $departments, string $faculty) => $departments === []
                    ? [$faculty.' ('.$college.')']
                    : array_map(fn ($department) => $department.' ('.$faculty.', '.$college.')', $departments),
            ))
            ->values()
            ->all();

        foreach ($this->teachingRanks() as $rank => $qualification) {
            $this->publish([
                'title' => $rank,
                'department_id' => $teaching->id,
                'department_choices' => $choices,
                'category' => JobCategory::Academic,
                'employment_type' => EmploymentType::Permanent,
                'grade_level' => null,
                'positions' => null,
                'summary' => "Applications are invited from suitably qualified candidates for appointment as {$rank} in the Colleges, Faculties and Departments of the University.",
                'description' => "Applications are invited from suitably qualified candidates for appointment as {$rank} in any of the following Colleges, Faculties and Departments of the Federal University of Health Sciences, Otukpo.\n\n".$this->structureText(),
                'requirements' => $qualification,
                'how_to_apply' => $this->howToApply(true),
                'opens_at' => $opens,
                'closes_at' => $closes,
            ]);
        }

        foreach ($this->nonTeachingPositions() as [$title, $grade, $category, $qualification]) {
            $this->publish([
                'title' => $title,
                'department_id' => $nonTeaching->id,
                'department_choices' => null,
                'category' => $category,
                'employment_type' => EmploymentType::Permanent,
                'grade_level' => $grade,
                'positions' => null,
                'summary' => "Applications are invited from suitably qualified candidates for appointment as {$title} ({$grade}).",
                'description' => "Applications are invited from suitably qualified candidates for appointment into the non-teaching position of {$title} on {$grade} in the Federal University of Health Sciences, Otukpo.",
                'requirements' => $qualification,
                'how_to_apply' => $this->howToApply(false),
                'opens_at' => $opens,
                'closes_at' => $closes,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function publish(array $attributes): void
    {
        $vacancy = Vacancy::firstOrNew(['title' => $attributes['title'], 'department_id' => $attributes['department_id']]);
        $vacancy->fill($attributes);
        $vacancy->forceFill(['status' => VacancyStatus::Published, 'published_at' => $vacancy->published_at ?? now()])->save();
    }

    private function howToApply(bool $teaching): string
    {
        return 'Complete the online application form on this portal'.($teaching ? ', select the department you are applying to,' : '')
            .' and upload your curriculum vitae, your credentials (in one PDF) and a recent passport photograph.'
            ."\n\nApplicants are expected to request their referees to forward their reports under confidential cover directly to the Registrar, Federal University of Health Sciences, Otukpo, P.M.B. 145, Otukpo, Benue State.";
    }

    private function structureText(): string
    {
        return collect($this->teachingStructure())->map(function (array $faculties, string $college) {
            $lines = [mb_strtoupper($college)];

            foreach ($faculties as $faculty => $departments) {
                $lines[] = $faculty.($departments === [] ? '' : ': '.implode('; ', $departments).'.');
            }

            return implode("\n", $lines);
        })->implode("\n\n");
    }

    /**
     * @return array<string, array<string, list<string>>>
     */
    private function teachingStructure(): array
    {
        return [
            'College of Medicine' => [
                'Faculty of Basic Medical Sciences' => ['Human Anatomy', 'Human Physiology', 'Medical Biochemistry'],
                'Faculty of Basic Clinical Sciences' => [
                    'Medical Microbiology (including Immunology) & Parasitology',
                    'Haematology & Blood Transfusion',
                    'Anatomic Pathology (Morbid Anatomy)',
                    'Chemical Pathology',
                    'Pharmacology & Therapeutics',
                ],
                'Faculty of Clinical Sciences' => [
                    'Paediatrics',
                    'Obstetrics & Gynaecology',
                    'Internal Medicine & Subspecialties (including Dermatology & Psychiatry)',
                    'Surgery & Subspecialties (including Oto-rhino-laryngology - ENT, Anaesthesia, Urology, Paediatric Surgery, Radiology, Ophthalmology, Orthopaedics and Trauma)',
                    'Community Medicine',
                    'Family Medicine',
                ],
            ],
            'College of Allied Health Sciences & Technology' => [
                'Faculty of Nursing Sciences' => [
                    'Nursing Sciences',
                    'Midwifery',
                    'Public/Community Health Nursing',
                    'Mental Health/Psychiatric Nursing',
                    'Maternal and Child Health Nursing',
                    'Nursing Administration and Education',
                    'Behavioural and Social Sciences',
                ],
                'Faculty of Medical Rehabilitation' => ['Physiotherapy', 'Speech Therapy/Speech-Language Pathology', 'Occupational Therapy', 'Audiology'],
                'Faculty of Allied Health Sciences' => ['Public Health and Epidemiology', 'Biomedical Engineering and Mechatronics', 'Human Nutrition and Dietetics', 'Complementary and Alternative Medicine'],
                'Medical Laboratory Sciences (including Science Laboratory Technology)' => [],
                'Faculty of Agriculture' => [],
            ],
            'College of Pharmacy and Pharmaceutics' => [
                'Faculty of Pharmacy' => [
                    'Pharmacognosy and Traditional Medicine',
                    'Pharmaceutical and Medical Chemistry',
                    'Pharmaceutics and Industrial Pharmacy',
                    'Pharmaceutical Microbiology and Biotechnology',
                    'Pharmacology and Toxicology',
                    'Clinical Pharmacy and Pharmacy Practice',
                    'Pharmaceutical and Cosmetic Science',
                ],
                'Faculty of Pharmaceutical Science' => ['Traditional/Phytomedicinal Science', 'Cosmetic Science', 'Pharmacological Science'],
            ],
            'College of Basic & Applied Sciences' => [
                'Faculty of Physical Sciences' => ['Mathematics', 'Chemistry', 'Industrial/Petroleum Chemistry', 'Medicinal Chemistry', 'Medical Physics', 'Statistics'],
                'Faculty of Life Sciences' => ['Biological Sciences', 'Plant Science & Biotechnology', 'Animal/Environmental Biology', 'Biostatistics'],
                'Faculty of Computing' => ['Computer Sciences & Computer Engineering', 'Bioinformatics & Data Science', 'Information & Communication Technology'],
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function teachingRanks(): array
    {
        return [
            'Professor' => 'The candidate must be a Professor with a minimum of twenty (20) publications, five (5) of which must be offshore while fifteen (15) should be journal articles, OR a Reader with a Ph.D. degree or its equivalent in relevant field and evidence of outstanding and continuing achievement/teaching experience in a University. Evidence of supervision to completion of at least one (1) Ph.D. or three (3) Masters students. Registration with the relevant professional body is mandatory requirement.'
                ."\n\n".sprintf(self::MEDICAL_NOTE, 'Professor'),
            'Associate Professor' => 'The candidate must be a Reader or Senior Lecturer with a Ph.D. degree or its equivalence in relevant field and evidence of outstanding and continuing achievement/teaching experience in a University. Fifteen (15) publications in reputable international and national journals. Ability to supervise a minimum of one Masters or Ph.D. student. Registration with the relevant professional body is mandatory requirement.'
                ."\n\n".sprintf(self::MEDICAL_NOTE, 'Associate Professor/Reader'),
            'Senior Lecturer' => 'The candidate must possess a Ph.D. degree or its equivalent in the relevant field from a recognized institution plus nine (9) years post qualification teaching and research experience. The candidate must also have a minimum of eight (8) publications in reputable journals with evidence of continuous research and ability to supervise graduate students. Registration with the relevant professional body is mandatory requirement.'
                ."\n\n".sprintf(self::MEDICAL_NOTE, 'Senior Lecturer'),
            'Lecturer I' => 'The candidate must possess a Ph.D. degree or its equivalent in the relevant field from a recognized institution plus six (6) years post qualification teaching and research experience. The candidate must also have a minimum of four (4) publications in reputable journals with evidence of continuous research and ability to supervise graduate students. Registration with the relevant professional body is mandatory requirement.'
                ."\n\n".'The candidate applying for the position of Lecturer I in the medical related field must possess MBBS plus the final of the fellowship of the National Postgraduate Medical College Nigeria or its equivalent.',
            'Lecturer II' => 'A fresh Ph.D. holder from a recognized University or Master\'s degree plus three (3) years post qualification teaching and research experience and, at least, two (2) journal publications with evidence of Ph.D. registration. Registration with the relevant professional body is mandatory requirement.'
                ."\n\n".'The candidate applying for the position of Lecturer II in the medical related field must possess MBBS. The part II of the fellowship of the National Postgraduate Medical College Nigeria and its equivalent is an added advantage.',
            'Assistant Lecturer' => 'A good second class honours degree (not less than 2nd Class Upper) and/or a Master\'s Degree including NYSC discharge or exemption certificate plus professional registration.',
        ];
    }

    /**
     * @return list<array{0: string, 1: string, 2: JobCategory, 3: string}>
     */
    private function nonTeachingPositions(): array
    {
        return [
            ['Principal Confidential Secretary II', 'CONTISS 9', JobCategory::SeniorNonTeaching, 'Candidate should possess a Bachelor degree/HND in Secretarial Studies/Office Technology and Management and evidence of proficiency in Computer and Shorthand with six (6) years cognate experience plus NYSC discharge or exemption certificate.'],
            ['Senior Confidential Secretary', 'CONTISS 8', JobCategory::SeniorNonTeaching, 'Candidate should possess a Bachelor degree/HND in Secretarial Studies/Office Technology and Management and evidence of proficiency in Computer and Shorthand with three (3) years cognate experience plus NYSC discharge or exemption certificate.'],
            ['Medical Laboratory Scientist I', 'CONHESS 8', JobCategory::Clinical, 'Candidate should possess a minimum of Second-Class Lower Degree in Medical Laboratory Science (MLS), and has completed internship and registered with the Medical Laboratory Science Council of Nigeria (MLSCN) plus NYSC or exemption certificate.'],
            ['Quantity Surveyor I', 'CONTISS 8', JobCategory::SeniorNonTeaching, 'Candidate should possess a minimum of Second-Class Lower degree in Quantity Survey from a recognized University plus NYSC discharge or exemption certificate. In addition, registered with the Quantity Surveying Regulation Board of Nigeria (QSRBN).'],
            ['Laboratory Scientist II', 'CONTISS 7', JobCategory::SeniorNonTeaching, 'Candidate should possess a degree (not below Second Class Lower division) in Science Laboratory Technology (SLT) or relevant field registered with the NISLT plus NYSC or exemption certificate.'],
            ['Technologist II', 'CONTISS 7', JobCategory::SeniorNonTeaching, 'Candidate with HND in relevant Science courses from a recognized Institution and registered with NISLT or other relevant institute plus NYSC discharge or exemption certificate.'],
            ['Medical Record Officer', 'CONHESS 7', JobCategory::Clinical, "Candidate should possess a Bachelor degree/HND in Medical Records or in a relevant health courses with NYSC or exemption certificate.\n\nOR\n\nCandidate with National Certificate of the Nigerian Health Records Association or ND in Medical Records with six (6) years cognate experience."],
        ];
    }
}
