<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomeLanguageTest extends TestCase
{
    public function test_switching_to_bangla_translates_the_home_page(): void
    {
        $response = $this->post('/language/bn');

        $response->assertRedirect('/')->assertSessionHas('locale', 'bn');

        $this->get('/')
            ->assertOk()
            ->assertSee('lang="bn"', false)
            ->assertSee('<title>বাংলাদেশ শিশু একাডেমি</title>', false)
            ->assertSeeText('প্রচ্ছদ')
            ->assertSeeText('বাংলাদেশ শিশু একাডেমির অনলাইন পেমেন্ট পোর্টালে স্বাগতম।')
            ->assertSeeText('English');
    }

    public function test_switching_back_to_english_translates_the_home_page(): void
    {
        $response = $this->withSession(['locale' => 'bn'])->post('/language/en');

        $response->assertRedirect('/')->assertSessionHas('locale', 'en');

        $this->get('/')
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('<title>Bangladesh Shishu Academy</title>', false)
            ->assertSeeText('Home')
            ->assertSeeText('Welcome to the Bangladesh Shishu Academy online payment portal.')
            ->assertSeeText('বাংলা');
    }

    public function test_unsupported_language_keeps_the_current_preference(): void
    {
        $response = $this->withSession(['locale' => 'bn'])->post('/language/fr');

        $response->assertNotFound()->assertSessionHas('locale', 'bn');
    }
}
