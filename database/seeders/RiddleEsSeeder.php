<?php

namespace Database\Seeders;

use App\Models\Riddle;
use App\Models\RiddlesCategory;
use Illuminate\Database\Seeder;

class RiddleEsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $category = RiddlesCategory::where('name', 'Fáciles')->where('locale', 'es')->first();

        if (! $category) {
            $this->command->error("Category 'Fáciles' (es) not found. Run RiddlesCategorySeeder first.");

            return;
        }

        $riddles = json_decode(file_get_contents(__DIR__.'/data/riddles_es.json'), true);

        foreach ($riddles as $riddleData) {
            Riddle::firstOrCreate([
                'riddle' => $riddleData['riddle'],
                'answer' => $riddleData['answer'],
                'category_id' => $category->id,
            ]);
        }

        $this->command->info(count($riddles).' Spanish riddles seeded successfully!');
    }
}
