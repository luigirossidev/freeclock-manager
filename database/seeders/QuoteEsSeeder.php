<?php

namespace Database\Seeders;

use App\Models\Quote;
use App\Models\QuotesCategory;
use Illuminate\Database\Seeder;

class QuoteEsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $category = QuotesCategory::where('name', 'Motivacional')->where('locale', 'es')->first();

        if (! $category) {
            $this->command->error("Category 'Motivacional' (es) not found. Run QuotesCategorySeeder first.");

            return;
        }

        $quotes = json_decode(file_get_contents(__DIR__.'/data/quotes_es.json'), true);

        foreach ($quotes as $quoteText) {
            Quote::firstOrCreate(
                ['quote' => $quoteText, 'category_id' => $category->id],
            );
        }

        $this->command->info(count($quotes).' Spanish quotes seeded successfully!');
    }
}
