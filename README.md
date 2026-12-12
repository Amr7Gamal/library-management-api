# Library Management API

RESTful API built with Laravel, Laravel Sanctum, Eloquent ORM, and MySQL for managing library books and categories with token-based authentication.

## Tech Stack

- PHP 8.3+
- Laravel 13
- Laravel Sanctum 4
- MySQL
- Pest (Feature Tests)

## Setup

1. Clone the repository:

```bash
git clone https://github.com/Amr7Gamal/library-management-api.git
cd library-management-api
```

2. Install PHP dependencies:

```bash
composer install
```

3. Create your environment file and generate an application key:

```bash
cp .env.example .env
php artisan key:generate
```

4. Configure your MySQL connection in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=library_api
DB_USERNAME=root
DB_PASSWORD=
```

5. Run database migrations:

```bash
php artisan migrate
```

6. Start the local development server:

```bash
php artisan serve
```

## Database Schema

### `users`
| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | Primary key |
| `name` | string | |
| `email` | string | Unique |
| `password` | string | Hashed |
| `created_at` / `updated_at` | timestamp | |

### `categories`
| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | Primary key |
| `name` | string | Unique |
| `description` | text | Nullable |
| `created_at` / `updated_at` | timestamp | |

### `books`
| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | Primary key |
| `title` | string | |
| `author` | string | |
| `price` | decimal(8,2) | Default `0.00` |
| `description` | text | Nullable |
| `category_id` | foreignId | References `categories.id` (`cascade` on delete) |
| `created_at` / `updated_at` | timestamp | |

### `personal_access_tokens`
Stores Laravel Sanctum API tokens for authenticated users.

### Relationships
- `Category` has many `Book` records (`hasMany`).
- `Book` belongs to one `Category` (`belongsTo`).

## API Endpoints

Include `Accept: application/json` on all requests. Protected endpoints require `Authorization: Bearer <token>`.

### Authentication

| Method | Endpoint | Auth | Body / Notes |
| --- | --- | --- | --- |
| `POST` | `/api/register` | Public | `name`, `email`, `password`, `password_confirmation` |
| `POST` | `/api/login` | Public | `email`, `password` |
| `GET` | `/api/profile` | Sanctum | Returns the authenticated user |
| `GET` | `/api/user` | Sanctum | Alias for the authenticated user |
| `POST` | `/api/logout` | Sanctum | Revokes the current access token |

### Categories

| Method | Endpoint | Auth | Body / Notes |
| --- | --- | --- | --- |
| `GET` | `/api/categories` | Sanctum | Lists all categories with `books_count` |
| `POST` | `/api/categories` | Sanctum | `name` (required, unique), `description` (nullable) |
| `GET` | `/api/categories/{id}` | Sanctum | Returns category details with its `books` |
| `PUT` / `PATCH` | `/api/categories/{id}` | Sanctum | `name`, `description` |
| `DELETE` | `/api/categories/{id}` | Sanctum | Deletes the category |

### Books

| Method | Endpoint | Auth | Body / Notes |
| --- | --- | --- | --- |
| `GET` | `/api/books` | Sanctum | Paginated (`10` per page) with `category`; supports `?title=`, `?search=`, `?category_id=` |
| `POST` | `/api/books` | Sanctum | `title`, `author`, `price`, `category_id`, `description` (nullable) |
| `GET` | `/api/books/{id}` | Sanctum | Returns book details with its `category` |
| `PUT` / `PATCH` | `/api/books/{id}` | Sanctum | `title`, `author`, `price`, `category_id`, `description` |
| `DELETE` | `/api/books/{id}` | Sanctum | Deletes the book |

## Running Tests

```bash
php artisan test
```
