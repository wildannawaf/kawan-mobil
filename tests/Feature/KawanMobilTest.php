<?php

namespace Tests\Feature;

use Tests\TestCase;

class KawanMobilTest extends TestCase
{
    public function test_all_main_pages_return_ok(): void
    {
        $routes = [
            '/',
            '/mobil',
            '/mobil?q=avanza&maks=200',
            '/mobil?q=mobil-tidak-ada',
            '/mobil?min=250&maks=150',
            '/mobil/toyota-avanza-2015-2021',
            '/mobil/honda-jazz-gk5-2014-2021',
            '/bandingkan',
            '/checklist',
            '/checklist/umum',
            '/checklist/toyota-avanza-2015-2021',
            '/tanya',
            '/tersimpan',
            '/metodologi',
        ];

        foreach ($routes as $uri) {
            $response = $this->get($uri);
            $response->assertStatus(200);
        }
    }

    public function test_unknown_car_slug_returns_404(): void
    {
        $this->get('/mobil/tidak-ada')->assertStatus(404);
        $this->get('/checklist/tidak-ada')->assertStatus(404);
    }

    public function test_api_tanya_status_and_demo_answer(): void
    {
        $this->getJson('/api/tanya')
            ->assertStatus(200)
            ->assertJsonStructure(['mode', 'provider']);

        $this->postJson('/api/tanya', ['question' => 'Saya punya budget 150 juta, mobil apa yang cocok?'])
            ->assertStatus(200)
            ->assertJsonStructure(['mode', 'answer' => ['short']]);

        $this->postJson('/api/tanya', ['question' => 'Apa itu CVT?'])
            ->assertStatus(200)
            ->assertJsonPath('mode', 'demo');

        $this->postJson('/api/tanya', ['question' => ''])
            ->assertStatus(400);
    }
}
