<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('user can register, view profile, login, and logout with sanctum', function () {
    $registerResponse = $this->postJson('/api/register', [
        'name' => 'Amr Ali',
        'email' => 'amr@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $registerResponse->assertCreated()
        ->assertJsonStructure(['message', 'user', 'token']);

    $token = $registerResponse->json('token');

    $this->withToken($token)
        ->getJson('/api/profile')
        ->assertOk()
        ->assertJsonPath('user.email', 'amr@example.com');

    $this->withToken($token)
        ->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('user.email', 'amr@example.com');

    $this->withToken($token)
        ->postJson('/api/logout')
        ->assertOk()
        ->assertJson(['message' => 'Logged out successfully.']);

    $this->app['auth']->forgetGuards();

    $this->withToken($token)
        ->getJson('/api/profile')
        ->assertUnauthorized();

    $loginResponse = $this->postJson('/api/login', [
        'email' => 'amr@example.com',
        'password' => 'password123',
    ]);

    $loginResponse->assertOk()
        ->assertJsonStructure(['message', 'user', 'token']);
});

test('categories and books routes require authentication', function () {
    $this->getJson('/api/categories')->assertUnauthorized();
    $this->postJson('/api/categories', ['name' => 'Fiction'])->assertUnauthorized();
    $this->getJson('/api/books')->assertUnauthorized();
    $this->postJson('/api/books', ['title' => 'Test'])->assertUnauthorized();
});

test('authenticated user can perform full categories crud', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;

    $createResponse = $this->withToken($token)->postJson('/api/categories', [
        'name' => 'Programming',
        'description' => 'Software engineering books',
    ]);

    $createResponse->assertCreated()
        ->assertJsonPath('data.name', 'Programming')
        ->assertJsonPath('data.description', 'Software engineering books');

    $categoryId = $createResponse->json('data.id');

    $this->withToken($token)
        ->getJson('/api/categories')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->withToken($token)
        ->getJson("/api/categories/{$categoryId}")
        ->assertOk()
        ->assertJsonPath('data.name', 'Programming');

    $this->withToken($token)
        ->putJson("/api/categories/{$categoryId}", [
            'name' => 'Backend Engineering',
            'description' => 'APIs and databases',
        ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Backend Engineering')
        ->assertJsonPath('data.description', 'APIs and databases');

    $this->withToken($token)
        ->deleteJson("/api/categories/{$categoryId}")
        ->assertOk();

    $this->assertDatabaseMissing('categories', ['id' => $categoryId]);
});

test('authenticated user can perform full books crud with price and category relationship', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;

    $category = Category::create([
        'name' => 'Science',
        'description' => 'Science books',
    ]);

    $createResponse = $this->withToken($token)->postJson('/api/books', [
        'title' => 'Clean Code',
        'author' => 'Robert C. Martin',
        'price' => 45.50,
        'description' => 'Handbook of agile software craftsmanship',
        'category_id' => $category->id,
    ]);

    $createResponse->assertCreated()
        ->assertJsonPath('data.title', 'Clean Code')
        ->assertJsonPath('data.author', 'Robert C. Martin')
        ->assertJsonPath('data.price', '45.50')
        ->assertJsonPath('data.category.id', $category->id);

    $bookId = $createResponse->json('data.id');

    $this->withToken($token)
        ->getJson("/api/books/{$bookId}")
        ->assertOk()
        ->assertJsonPath('data.category.name', 'Science');

    $this->withToken($token)
        ->putJson("/api/books/{$bookId}", [
            'price' => 39.99,
        ])
        ->assertOk()
        ->assertJsonPath('data.price', '39.99');

    $this->withToken($token)
        ->deleteJson("/api/books/{$bookId}")
        ->assertOk();

    $this->assertDatabaseMissing('books', ['id' => $bookId]);
});

test('books api supports pagination, title search, and category filter', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;

    $fiction = Category::create(['name' => 'Fiction']);
    $tech = Category::create(['name' => 'Technology']);

    Book::create([
        'title' => 'Laravel Up and Running',
        'author' => 'Matt Stauffer',
        'price' => 50,
        'category_id' => $tech->id,
    ]);

    Book::create([
        'title' => 'The Great Gatsby',
        'author' => 'F. Scott Fitzgerald',
        'price' => 20,
        'category_id' => $fiction->id,
    ]);

    $this->withToken($token)
        ->getJson('/api/books?title=Laravel')
        ->assertOk()
        ->assertJsonCount(1, 'data.data')
        ->assertJsonPath('data.data.0.title', 'Laravel Up and Running');

    $this->withToken($token)
        ->getJson("/api/books?category_id={$fiction->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data.data')
        ->assertJsonPath('data.data.0.title', 'The Great Gatsby');

    $this->withToken($token)
        ->getJson('/api/books')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                'current_page',
                'data',
                'per_page',
                'total',
            ],
        ]);
});
