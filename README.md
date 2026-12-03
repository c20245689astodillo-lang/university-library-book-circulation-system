

# University Library Book Circulation System

**Student:** Raijen C. Astodillo | **Section:** BSIS 3B

A Laravel 12 and Inertia React application for a librarian to manage a university library catalogue and book circulation.

## What the librarian uses

The assignment asks for five normalized library tables and names **Book** and **Loan** as the two focus models. That means five database tables, two main work areas, and a dashboard summary screen:

- **Dashboard** gives the librarian a quick circulation summary.
- **Books** is where the librarian adds and maintains book records.
- **Loans** is where the librarian records checkouts, returns, and fines. A loan form connects one seeded student to one seeded book.

Students, publishers, and fines support those two work areas. They do not need separate dashboard pages for this project. The `users` table is Laravel's login/account table; it is separate from the five library domain tables.

For a fresh local database, `php artisan migrate --seed` loads sample publishers, 8 fictional students, and 10 books. Create an account through **Sign up** to start using the system; every new account is a librarian, and any valid existing account becomes a librarian when it logs in.

## Architecture

```mermaid
flowchart LR
    User[Librarian] --> Pages

    subgraph UI[Inertia React interface]
        Pages[Library pages]
        BookPages[Books: index, form, show]
        LoanPages[Loans: index, form, show]
        AuthPages[Login, librarian sign-up, verification, settings]
        Pages --> BookPages
        Pages --> LoanPages
        Pages --> AuthPages
    end

    Pages --> Routes[Authenticated web routes]
    Routes --> BookController[BookController]
    Routes --> LoanController[LoanController]
    Routes --> AuthController[Laravel auth controllers]

    BookRequests[Store and Update Book Requests] -. validates .-> BookController
    LoanRequests[Store and Update Loan Requests] -. validates .-> LoanController
    BookController --> BookService[BookService]
    LoanController --> LoanService[LoanService]
    AuthController --> AccountService[AccountService]

    BookService --> BookModel[Book model]
    BookService --> PublisherModel[Publisher model]
    LoanService --> LoanModel[Loan model]
    LoanService --> StudentModel[Student model]
    LoanService --> FineModel[Fine model]
    AccountService --> UserModel[User model]
    AuthController --> UserModel

    BookModel --> Database[(Relational database)]
    LoanModel --> Database
    StudentModel --> Database
    PublisherModel --> Database
    FineModel --> Database
    UserModel --> Database
```

- **Controllers** handle web requests and render pages.
- **Form Requests** check authorization and validate submitted data.
- **Services** contain circulation rules and coordinate database changes.
- **Eloquent models** represent the library records and their relationships.
- **Inertia React pages** under `resources/js/pages` provide index, form, and show interfaces for the two focus resources, plus librarian login and account settings.

## Library modules

| Course reference concept | Library system equivalent |
| --- | --- |
| University library circulation | Loans, returns, and `LoanService` |
| Late return tracking | Fines |
| Catalog metadata and borrowers | Publishers and students |
| User access and account records | Laravel authentication and user accounts |
| Interface pages | Inertia pages for books, loans, and authentication |

The Eloquent models define fillable domain attributes and relationships matching the schema:

| Model | Fillable attributes | Relationships |
| --- | --- | --- |
| `Student` | `student_number`, `student_name`, `student_email` | `loans hasMany`; `fines hasManyThrough` |
| `Publisher` | `publisher_name` | `books hasMany` |
| `Book` | `publisher_id`, `book_isbn`, `book_title`, `author_name` | `publisher belongsTo`; `loans hasMany` |
| `Loan` | `student_id`, `book_id`, issue/due/return dates, `fine_per_day` | `student belongsTo`; `book belongsTo`; `fine hasOne` |
| `Fine` | `loan_id`, `calculated_fine`, `payment_status` | `loan belongsTo` |

The authentication `User` model has fillable `name`, `email`, and `password` attributes. It signs in the librarian and is separate from borrower records in `students`. `Loan` is the explicit association model for student-book circulation, so its dates and fine behavior stay on the loan rather than being hidden in a many-to-many pivot. Date, decimal, and archive timestamp casts are defined on the models where needed.

## 3NF normalization

The assigned flat relation is represented as `library_raw_loans(loan_id, student_number, student_name, student_email, book_isbn, book_title, author_name, publisher_name, issue_date, due_date, return_date, fine_per_day, calculated_fine, payment_status)`, with one book circulation per row. If the source spreadsheet stores several books in numbered column groups, each populated group must first be unpivoted into its own single-book circulation row and loan identifier; those repeated column groups are the 1NF violation. In the row-based relation, values are atomic, but student, book, and publisher facts repeat across rows, while fine fields are empty for loans without a fine.

Assume `loan_id` identifies one loan. The main functional dependencies are:

- `loan_id -> student_number, book_isbn, issue_date, due_date, return_date, fine_per_day`
- `student_number -> student_name, student_email`
- `book_isbn -> book_title, author_name, publisher_name`
- `publisher_name -> publisher identity`
- For a loan with a fine, `loan_id -> calculated_fine, payment_status`

After any numbered repeating groups are unpivoted, the raw row has atomic values and one loan identifier, so there are no partial dependencies on part of a composite key. It is still redundant: student and book details repeat each time the same student or book appears in another loan. There are also transitive dependencies through `student_number` and `book_isbn`. Moving those facts into their own tables removes the transitive dependencies and produces the 3NF schema below.

The decomposition keeps those facts with their own key and links them with foreign keys:

| Table | Flat-row attributes moved here | Keys and constraints | Relationship |
| --- | --- | --- | --- |
| `students` | `student_number`, `student_name`, `student_email` | `id` primary key; `student_number` and `student_email` unique | Has many loans |
| `publishers` | `publisher_name` | `id` primary key; `publisher_name` unique | Has many books |
| `books` | `book_isbn`, `book_title`, `author_name`, publisher reference | `id` primary key; unique `book_isbn`; `publisher_id` foreign key with delete restricted; index on `book_title` | Belongs to a publisher; has many loans |
| `loans` | Loan identifier (stored as `id`), student/book references, issue/due/return dates, `fine_per_day` | `id` primary key; `student_id` foreign key with cascade delete; `book_id` foreign key with delete restricted; index on (`student_id`, `return_date`) | Belongs to a student and a book; has one fine |
| `fines` | `calculated_fine`, `payment_status` | `id` primary key; unique `loan_id` foreign key with cascade delete; index on `payment_status` | Belongs to one loan |

The five domain tables are created by the Laravel migrations in `database/migrations`. Their primary keys, unique constraints, foreign keys, delete behavior, and lookup indexes enforce the normalized relationships. Student, book, and publisher descriptions no longer repeat in loan rows, and fine details are stored separately. Laravel's user, cache, and queue tables support the application framework and are outside the five-table domain schema count.

```mermaid
erDiagram
    PUBLISHERS ||--o{ BOOKS : publishes
    BOOKS ||--o{ LOANS : circulated_in
    STUDENTS ||--o{ LOANS : borrows
    LOANS ||--o| FINES : may_have
```

## Required focus models

`Book` and `Loan` are the only primary resource controllers and the only domain Form Request pairs. Student, publisher, and fine tables remain normalized support records: seeders supply the initial student, publisher, and book options, while loan updates create and manage fine records. A librarian flag on Laravel's `users` table protects the staff screens; sign-up and successful login both set that flag.

`BookController` and `LoanController` provide the required `index`, `create`, `store`, and `update` resource actions. Their indexes paginate ten records and eager-load publisher details for books and student, book, and fine details for loans. A signed-in librarian can see and manage all library loans. Create/edit dependencies are assembled by the services, and the Form Requests delegate validated store/update data to those services. `StoreBookRequest` and `UpdateBookRequest` validate book codes, titles, authors, publishers, and duplicate catalog entries with field-specific messages; `StoreLoanRequest` and `UpdateLoanRequest` validate student/book references, issue/due/return dates, and fine payment status with custom messages. The registered `BookPolicy` and `LoanPolicy` allow the signed-in librarian to manage library records. `BookService` handles book sanitization and title-casing; `LoanService` handles circulation transactions, dashboard statistics, fine calculation and payment status, and the unpaid-fine borrowing limit. `AccountService` creates librarian accounts and handles profile/password updates and email verification. Student emails are normalized to lowercase by the `Student` model.


## Main application flow

1. A user visits an Inertia React page. Authenticated resource routes send the request to the matching controller.
2. Store and update actions use their Form Requests for authorization and validation, then pass validated data to the matching service.
3. Services sanitize data, apply business rules, run transactions, and persist through Eloquent models. Controllers and routes handle request/response flow without domain calculations or direct resource writes.
4. Loan creation checks the student's unpaid fine total and is rejected when that total exceeds PHP 500. Returning or updating a loan recalculates `calculated_fine = max(0, return_date - due_date in days) * fine_per_day`, rounded to two decimals, in the same transaction.
5. The controller renders the resulting page or redirects back to the resource list.

There is no student account type: signing up creates a librarian account, and any valid login is treated as a librarian. The librarian records loans using students and books already in the library tables. Emails are stored in lowercase. Returning a late book creates or updates its fine using `overdue_days * fine_per_day`; a student with more than PHP 500 in unpaid fines cannot receive another loan.

## Run locally

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
```

For local development, `composer run dev` starts Laravel, the queue listener, and Vite; open `http://127.0.0.1:8000`. `npm run dev` starts Vite only, so Laravel and MySQL must also be running.

After the local database is seeded, open the login page and use the librarian credentials above. The sample student and book records appear in the loan form dropdowns.

In EnvKit, the `.test` hostname resolves to port 80. Start Laravel with `php artisan serve --host=127.0.0.1 --port=80` and keep MySQL running to use `http://university-library-book-circulation-system.test`.
