<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Destination;

class DestinationSeeder extends Seeder
{
    public function run(): void
    {
        $destinations = [
            [
                'name' => 'Goa',
                'slug' => 'goa',
                'country' => 'India',
                'state' => 'Goa',
                'city' => 'Panaji',
                'short_description' => 'Discover beautiful beaches, Portuguese heritage, vibrant markets and delicious coastal food in Goa.',
                'description' => <<<'TEXT'
Goa is one of India's most popular travel destinations, known for its beautiful beaches, Portuguese heritage, lively markets and relaxing coastal atmosphere.

TOP ATTRACTIONS

- Baga Beach: A popular beach known for its lively atmosphere and restaurants.
- Calangute Beach: Famous for its beautiful coastline and beach activities.
- Fort Aguada: A historic Portuguese fort offering scenic sea views.
- Basilica of Bom Jesus: A UNESCO World Heritage Site with historic architecture.
- Dudhsagar Waterfalls: A spectacular waterfall surrounded by greenery.

THINGS TO EXPERIENCE

Enjoy beach walks, local seafood, boat trips, water activities, shopping at local markets and exploring Portuguese-style streets.

FOOD AND CULTURE

Goa is famous for seafood, traditional Goan curry, bebinca and Portuguese-influenced cuisine.

BEST TIME TO VISIT

November to February is generally a pleasant period to explore Goa.

TRAVEL EXPERIENCE

Whether you are planning a family holiday, a trip with friends or a peaceful coastal escape, Goa offers something for every traveller.
TEXT,
                'best_time_to_visit' => 'November to February',
                'cover_image' => null,
                'status' => 'published',
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Manali',
                'slug' => 'manali',
                'country' => 'India',
                'state' => 'Himachal Pradesh',
                'city' => 'Manali',
                'short_description' => 'Experience mountain views, scenic valleys, peaceful nature and adventure activities in Manali.',
                'description' => <<<'TEXT'
Manali is a beautiful hill station in Himachal Pradesh, surrounded by the majestic Himalayas, green valleys, rivers and snow-covered mountains.

TOP ATTRACTIONS

- Solang Valley: Popular for mountain scenery and seasonal adventure activities.
- Hadimba Devi Temple: A historic wooden temple surrounded by cedar forests.
- Old Manali: Known for its cafes, traditional houses and relaxed atmosphere.
- Rohtang Pass: A scenic mountain destination subject to seasonal access and permits.
- Jogini Waterfall: A beautiful waterfall surrounded by natural landscapes.

THINGS TO EXPERIENCE

Explore mountain villages, enjoy scenic walks, visit local markets and experience the natural beauty of the Himalayas.

FOOD AND CULTURE

Manali offers Himachali dishes, traditional siddu, local thalis and popular mountain cafes.

BEST TIME TO VISIT

March to June is popular for pleasant weather and sightseeing. Winter months offer snow experiences depending on weather and road conditions.

TRAVEL EXPERIENCE

Manali is an excellent destination for families, nature lovers and travellers who want to experience the beauty of the mountains.
TEXT,
                'best_time_to_visit' => 'March to June',
                'cover_image' => null,
                'status' => 'published',
                'is_featured' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Jaipur',
                'slug' => 'jaipur',
                'country' => 'India',
                'state' => 'Rajasthan',
                'city' => 'Jaipur',
                'short_description' => 'Explore royal palaces, historic forts, colourful markets and traditional Rajasthani culture.',
                'description' => <<<'TEXT'
Jaipur, the capital of Rajasthan, is famous for its royal palaces, historic forts, colourful bazaars and beautiful architecture. Popularly known as the Pink City, Jaipur provides a wonderful opportunity to experience royal history and traditional culture.

TOP ATTRACTIONS

- Hawa Mahal: A famous palace known for its unique honeycomb-style windows.
- Amber Fort: A magnificent fort showcasing Rajput architecture.
- City Palace: A historic royal residence with museums and courtyards.
- Jantar Mantar: An astronomical observation site and UNESCO World Heritage Site.
- Jal Mahal: A beautiful palace situated in the middle of Man Sagar Lake.

THINGS TO EXPERIENCE

Explore traditional markets, visit historic monuments, enjoy cultural performances and discover the city's famous architecture.

FOOD AND CULTURE

Jaipur is famous for dal baati churma, ghewar, pyaaz kachori and traditional Rajasthani thalis.

BEST TIME TO VISIT

October to March is generally the most comfortable period for sightseeing.

TRAVEL EXPERIENCE

Jaipur is ideal for history enthusiasts, families, photographers and travellers interested in India's royal heritage.
TEXT,
                'best_time_to_visit' => 'October to March',
                'cover_image' => null,
                'status' => 'published',
                'is_featured' => false,
                'sort_order' => 3,
            ],
            [
                'name' => 'Kerala',
                'slug' => 'kerala',
                'country' => 'India',
                'state' => 'Kerala',
                'city' => 'Kochi',
                'short_description' => 'Enjoy peaceful backwaters, green landscapes, hill stations and beautiful coastal destinations.',
                'description' => <<<'TEXT'
Kerala is a beautiful state in southern India, famous for its green landscapes, peaceful backwaters, hill stations, beaches and rich cultural traditions.

TOP ATTRACTIONS

- Munnar: Famous for its tea plantations and mountain scenery.
- Alleppey: Known for its peaceful backwaters and houseboat experiences.
- Kochi: A historic coastal city with colonial architecture and cultural attractions.
- Wayanad: A beautiful region with forests, waterfalls and hills.
- Kovalam: A popular coastal destination with beautiful beaches.

THINGS TO EXPERIENCE

Enjoy houseboat journeys, explore tea gardens, visit waterfalls, discover wildlife and experience traditional Kerala village life.

FOOD AND CULTURE

Kerala is known for appam, puttu, Kerala sadya, seafood and coconut-based dishes.

BEST TIME TO VISIT

September to March is generally a pleasant period for sightseeing and exploring many parts of Kerala.

TRAVEL EXPERIENCE

Kerala is a wonderful destination for families, nature lovers and travellers looking for relaxation, culture and beautiful natural surroundings.
TEXT,
                'best_time_to_visit' => 'September to March',
                'cover_image' => null,
                'status' => 'published',
                'is_featured' => true,
                'sort_order' => 4,
            ],
            [
                'name' => 'Udaipur',
                'slug' => 'udaipur',
                'country' => 'India',
                'state' => 'Rajasthan',
                'city' => 'Udaipur',
                'short_description' => 'Discover beautiful lakes, royal palaces, heritage hotels and historic streets.',
                'description' => <<<'TEXT'
Udaipur is one of Rajasthan's most beautiful destinations, known for its magnificent palaces, peaceful lakes, historic streets and royal heritage.

TOP ATTRACTIONS

- City Palace: A magnificent palace complex overlooking Lake Pichola.
- Lake Pichola: Famous for its beautiful lake views and boat rides.
- Fateh Sagar Lake: A scenic lake surrounded by hills.
- Jag Mandir: A historic palace located on an island in Lake Pichola.
- Saheliyon Ki Bari: A beautiful historic garden with fountains and greenery.

THINGS TO EXPERIENCE

Enjoy boat rides, explore historic palaces, walk through traditional markets, discover local handicrafts and experience the city's cultural heritage.

FOOD AND CULTURE

Udaipur offers traditional Rajasthani cuisine, including dal baati churma, gatte ki sabzi, ker sangri and local sweets.

BEST TIME TO VISIT

October to March is generally a comfortable period for sightseeing and outdoor activities.

TRAVEL EXPERIENCE

Udaipur is a great destination for families, history lovers, photographers and travellers interested in royal architecture and lakeside experiences.
TEXT,
                'best_time_to_visit' => 'October to March',
                'cover_image' => null,
                'status' => 'published',
                'is_featured' => false,
                'sort_order' => 5,
            ],
        ];

        foreach ($destinations as $data) {
            Destination::updateOrCreate(
                ['slug' => $data['slug']],
                array_merge($data, [
                    'published_at' => now(),
                ])
            );
        }

        $this->command->info('Successfully added or updated 5 Explore destinations!');
    }
}
