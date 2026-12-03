<?php

namespace Tests\Feature;

use App\Models\Todo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTodosTest extends TestCase
{
    use RefreshDatabase;

    public function test_todos_are_listed_without_caching(): void
    {
        $response = $this->getJson('/api/todos')->assertOk()->assertJsonCount(5, 'todos');

        $this->assertNoStore($response);
    }

    public function test_a_todo_can_be_added(): void
    {
        $this->postJson('/api/todos', ['title' => '  Buy milk '])
            ->assertCreated()
            ->assertJsonPath('todo.title', 'Buy milk')
            ->assertJsonPath('todo.done', false);

        $this->assertDatabaseHas('todos', ['title' => 'Buy milk']);
    }

    public function test_titles_are_capped_at_two_hundred_characters(): void
    {
        $this->postJson('/api/todos', ['title' => str_repeat('x', 300)])
            ->assertCreated()
            ->assertJsonPath('todo.title', str_repeat('x', 200));
    }

    public function test_a_title_is_required(): void
    {
        foreach ([[], ['title' => '   '], ['title' => "\0"], ['title' => 42]] as $body) {
            $this->postJson('/api/todos', $body)->assertStatus(422);
        }

        $this->assertDatabaseCount('todos', 5);
    }

    public function test_a_todo_can_be_toggled_back_and_forth(): void
    {
        $todo = Todo::create(['title' => 'Walk']);

        $this->post("/api/todos/{$todo->id}")
            ->assertOk()
            ->assertJsonPath('todo.done', true);

        $this->post("/api/todos/{$todo->id}")
            ->assertOk()
            ->assertJsonPath('todo.done', false);
    }

    public function test_a_todo_can_be_deleted(): void
    {
        $todo = Todo::create(['title' => 'Walk']);

        $this->deleteJson("/api/todos/{$todo->id}")
            ->assertOk()
            ->assertExactJson(['ok' => true]);

        $this->assertDatabaseMissing('todos', ['id' => $todo->id]);
    }

    public function test_missing_todos_are_json_404s(): void
    {
        $this->postJson('/api/todos/999999')
            ->assertNotFound()
            ->assertJsonPath('message', fn (string $message): bool => $message !== '');

        $this->deleteJson('/api/todos/999999')->assertNotFound();
        $this->deleteJson('/api/todos/abc')->assertNotFound();

        $this->assertNoStore($this->getJson('/api/nope')->assertNotFound());
    }

    public function test_clearing_removes_only_done_todos(): void
    {
        foreach (['Done one', 'Done two'] as $title) {
            Todo::create(['title' => $title, 'done' => true]);
        }

        $this->deleteJson('/api/todos')
            ->assertOk()
            ->assertExactJson(['cleared' => 2]);

        $this->assertDatabaseCount('todos', 5);
        $this->assertDatabaseMissing('todos', ['done' => true]);
    }

    public function test_cross_site_writes_are_refused(): void
    {
        $todo = Todo::create(['title' => 'Walk']);

        $this->postJson("/api/todos/{$todo->id}", [], ['Sec-Fetch-Site' => 'cross-site'])->assertForbidden();
        $this->postJson("/api/todos/{$todo->id}", [], ['Sec-Fetch-Site' => 'same-site'])->assertForbidden();

        $this->assertDatabaseHas('todos', ['id' => $todo->id, 'done' => false]);

        $this->postJson("/api/todos/{$todo->id}", [], ['Sec-Fetch-Site' => 'same-origin'])
            ->assertOk();
    }

    public function test_cross_site_reads_are_allowed(): void
    {
        $this->getJson('/api/todos', ['Sec-Fetch-Site' => 'cross-site'])->assertOk();
    }

    public function test_oversized_bodies_are_rejected(): void
    {
        $body = json_encode(['title' => str_repeat('x', 40 * 1024)]);

        // The header path refuses before the body is read...
        $this->call('POST', '/api/todos', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'CONTENT_LENGTH' => (string) strlen($body),
        ], $body)->assertStatus(413);

        // ...and the buffered length catches a request that declares nothing.
        $this->postJson('/api/todos', ['title' => str_repeat('x', 40 * 1024)])->assertStatus(413);
    }
}
