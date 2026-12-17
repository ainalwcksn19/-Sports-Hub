<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    // Menguji pengalihan halaman utama ke katalog lapangan
    public function test_home_redirects_to_fields(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('fields.index'));
    }
}
