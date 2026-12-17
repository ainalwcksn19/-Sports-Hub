<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    // Menguji apakah halaman beranda dapat diakses
    public function test_home_page_can_be_accessed(): void
    {
        $this->withoutVite();

        $response = $this->get('/');

        $response->assertStatus(200);

        $response->assertViewIs('home');
    }
}
