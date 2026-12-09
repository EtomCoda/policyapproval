# LBS Tickets Backend

This repository contains the backend application for the LBS Tickets system. It provides APIs and services to manage ticketing operations.

## Features

- User authentication and authorization
- Ticket creation, updating, and deletion
- Role-based access control
- API endpoints for ticket management
- Database integration for persistent storage

## Prerequisites

- PHP >= 7.4
- Composer
- MySQL
- XAMPP or any compatible server environment

## Installation

1. Clone the repository:
    ```bash
    git clone https://github.com/your-username/lbs_tickets_backend.git
    ```
2. Navigate to the project directory:
    ```bash
    cd lbs_tickets_backend
    ```
3. Install dependencies:
    ```bash
    composer install
    ```
4. Configure the `.env` file:
    - Copy `.env.example` to `.env`.
    - Update database credentials and other environment variables.

5. Run database migrations:
    ```bash
    php artisan migrate
    ```

6. Start the development server:
    ```bash
    php artisan serve
    ```

## API Documentation

Refer to the [API Documentation](docs/api.md) for detailed information about available endpoints.

## Policy lifecycle Postman collection

Import `postman/Policy Lifecycle.postman_collection.json` into Postman. Set `POLICY_DEMO_PASSWORD` in a local development `.env` file, then run `php artisan db:seed` to set the seeded policy demo accounts to that password. The collection's `policyDemoPassword` variable must match. These demo logins use `@example.test` addresses.

The collection creates a policy, submits it, exercises a revision and resubmission, obtains sponsor and assurance approval, records three management approvals (the third automatically publishes), then archives it. Run the login request matching the stage to switch the collection's `accessToken`; the lifecycle requests also log in as each required user in sequence.

## Contributing

Contributions are welcome! Please follow the [contribution guidelines](CONTRIBUTING.md).

## License

This project is licensed under the [MIT License](LICENSE).

## Contact

For any inquiries, please contact [somofola@gmail.com].
