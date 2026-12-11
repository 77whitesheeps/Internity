<?php

namespace Database\Seeders;

use App\Models\EvaluationCriterion;
use Illuminate\Database\Seeder;

class EvaluationCriterionSeeder extends Seeder
{
    public function run(): void
    {
        $criteria = [
            [
                'name' => 'Technical Skills',
                'description' => 'Application of computer science and software engineering fundamentals.',
                'weight' => 30,
            ],
            [
                'name' => 'Work Quality',
                'description' => 'Accuracy, reliability, and thoroughness of completed deliverables.',
                'weight' => 25,
            ],
            [
                'name' => 'Communication',
                'description' => 'Clarity in written logs, weekly reports, and team collaboration.',
                'weight' => 20,
            ],
            [
                'name' => 'Professionalism',
                'description' => 'Punctuality, workplace ethics, and adherence to company standards.',
                'weight' => 15,
            ],
            [
                'name' => 'Initiative',
                'description' => 'Proactive problem-solving and willingness to learn independently.',
                'weight' => 10,
            ],
        ];

        foreach ($criteria as $item) {
            EvaluationCriterion::updateOrCreate(
                ['name' => $item['name']],
                [
                    'description' => $item['description'],
                    'weight' => $item['weight'],
                    'is_active' => true,
                ]
            );
        }
    }
}
