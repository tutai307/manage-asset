<?php

namespace Tests\Feature\Classrooms;

use App\Models\Classroom;
use App\Models\CurriculumUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A homeroom teacher who does not teach English is offered no link that leads to a page they may
 * not open: what they cannot use is not shown.
 */
class HomeroomLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_link_on_a_homeroom_teachers_pages_is_forbidden(): void
    {
        $teacher = User::factory()->teacher()->create();
        $classroom = Classroom::factory()->taughtBy()->homeroom($teacher)->create(['grade' => 6]);
        $student = User::factory()->student()->create();
        $classroom->students()->attach($student);
        CurriculumUnit::factory()->create(['grade' => 6]);

        $this->actingAs($teacher);
        $host = url('/');
        $queue = [route('home')];
        $seen = [];

        while ($queue !== [] && count($seen) < 60) {
            $url = array_shift($queue);
            if (isset($seen[$url])) {
                continue;
            }
            $seen[$url] = true;

            $response = $this->get($url);
            $this->assertNotSame(403, $response->status(), "Forbidden link: {$url}");

            if ($response->status() !== 200) {
                continue;
            }

            preg_match_all('/<a[^>]+href="([^"#]+)"/', $response->getContent(), $links);
            foreach ($links[1] as $link) {
                $link = html_entity_decode($link);
                if (str_starts_with($link, $host) && ! str_contains($link, '/speech/') && ! str_contains($link, '/source/')) {
                    $queue[] = $link;
                }
            }
        }

        $this->assertGreaterThan(5, count($seen));
    }
}
