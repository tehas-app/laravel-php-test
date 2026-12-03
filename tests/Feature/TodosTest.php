<?php

namespace Tests\Feature;

use App\Models\Todo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TodosTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_database_starts_with_the_starter_list(): void
    {
        $this->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Todos')
                ->where('todos.0.title', 'Have fun together')
                ->where('todos.4.title', 'Realize the moment has arrived')
                ->missing('todos.5.title')
            )
            ->assertSee('"requestId":', false);
    }

    public function test_unfinished_todos_come_first_then_newest(): void
    {
        Todo::query()->delete();

        Todo::create(['title' => 'Old and done', 'done' => true]);
        Todo::create(['title' => 'Older']);
        Todo::create(['title' => 'Newer']);

        $this->withoutVite()
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Todos')
                ->where('todos.0.title', 'Newer')
                ->where('todos.1.title', 'Older')
                ->where('todos.2.title', 'Old and done')
            );
    }

    public function test_the_form_adds_a_todo_and_redirects_home(): void
    {
        $this->withoutVite()
            ->post('/', ['title' => '  Buy milk  '])
            ->assertStatus(303)
            ->assertRedirect('/');

        $this->assertDatabaseHas('todos', ['title' => 'Buy milk', 'done' => false]);
    }

    public function test_the_form_rejects_a_blank_title(): void
    {
        $this->from('/')
            ->withoutVite()
            ->post('/', ['title' => '   '])
            ->assertRedirect('/')
            ->assertSessionHasErrors('title');

        $this->assertDatabaseCount('todos', 5);
    }

    public function test_pages_carry_the_security_headers(): void
    {
        $response = $this->withoutVite()->get('/')->assertOk();

        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString(
            "script-src 'self'",
            $response->headers->get('Content-Security-Policy'),
        );
        $this->assertNotSame('', $response->headers->get('X-Request-Id'));
    }

    public function test_unknown_pages_are_not_found_and_not_cached(): void
    {
        $this->assertNoStore($this->withoutVite()->get('/nope')->assertNotFound());
    }

    public function test_the_health_check_answers(): void
    {
        $this->get('/healthz')->assertOk();
    }
}
