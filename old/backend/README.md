# Reeloyal API Documentation

## Overview
This is the backend API for the Reeloyal platform, built with Laravel and MySQL. The API provides endpoints for user authentication, business management, wallet operations, chapter management, and referral tracking.

## Requirements
- PHP 8.1 or higher
- MySQL 8.0 or higher
- Composer
- Node.js and NPM (for frontend assets)

## Installation

1. Clone the repository:
```bash
git clone [repository-url]
cd backend
```

2. Install PHP dependencies:
```bash
composer install
```

3. Copy the environment file:
```bash
cp .env.example .env
```

4. Generate application key:
```bash
php artisan key:generate
```

5. Configure your database in the `.env` file:
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=reeloyal
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

6. Run migrations and seeders:
```bash
php artisan migrate --seed
```

7. Generate API documentation:
```bash
php artisan api:docs
```

## API Documentation
The API documentation is available at `/api/documentation` after running the `api:docs` command.

### Authentication
The API uses Laravel Sanctum for authentication. To access protected endpoints, include the token in the Authorization header:
```
Authorization: Bearer your-token-here
```

### Rate Limiting
The API implements rate limiting of 60 requests per minute per IP address.

### Available Endpoints

#### Authentication
- POST /api/register - Register a new user
- POST /api/login - Login and get token
- POST /api/logout - Logout and invalidate token
- GET /api/user - Get authenticated user details
- POST /api/refresh - Refresh authentication token
- POST /api/toggle-2fa - Toggle two-factor authentication

#### Businesses
- GET /api/businesses - List businesses
- POST /api/businesses - Create a new business
- GET /api/businesses/{id} - Get business details
- PUT /api/businesses/{id} - Update business
- DELETE /api/businesses/{id} - Delete business
- GET /api/businesses/{id}/hierarchy - Get business hierarchy
- GET /api/businesses/{id}/members - Get business members

#### Wallets
- GET /api/wallets - List wallets
- POST /api/wallets - Create a new wallet
- GET /api/wallets/{id} - Get wallet details
- PUT /api/wallets/{id} - Update wallet
- DELETE /api/wallets/{id} - Delete wallet
- POST /api/wallets/{id}/credit - Credit wallet
- POST /api/wallets/{id}/debit - Debit wallet
- GET /api/wallets/{id}/transactions - Get wallet transactions

#### Transactions
- GET /api/transactions - List transactions
- GET /api/transactions/{id} - Get transaction details
- POST /api/transactions/{id}/reverse - Reverse transaction

#### Chapters
- GET /api/chapters - List chapters
- POST /api/chapters - Create a new chapter
- GET /api/chapters/{id} - Get chapter details
- PUT /api/chapters/{id} - Update chapter
- DELETE /api/chapters/{id} - Delete chapter
- GET /api/chapters/{id}/members - Get chapter members
- POST /api/chapters/{id}/members - Add member to chapter
- DELETE /api/chapters/{id}/members/{user} - Remove member from chapter
- POST /api/chapters/{id}/members/{user}/promote - Promote chapter member

#### Referrals
- GET /api/referrals/tree - Get referral tree
- GET /api/referrals/ancestors - Get referral ancestors
- GET /api/referrals/descendants - Get referral descendants
- GET /api/referrals/commissions - Get referral commissions

## Development

### Running Tests
```bash
php artisan test
```

### Code Style
The project follows PSR-12 coding standards. To check code style:
```bash
composer run-script phpcs
```

To automatically fix code style issues:
```bash
composer run-script phpcbf
```

## Deployment
1. Set up your production environment variables
2. Run database migrations
3. Generate API documentation
4. Configure your web server (Apache/Nginx)
5. Set up SSL certificates
6. Configure rate limiting and security measures

## Security
- All endpoints are protected by rate limiting
- Authentication is required for protected endpoints
- Two-factor authentication is available
- API tokens are automatically invalidated on logout
- All sensitive data is encrypted

## Support
For support, please contact the development team or create an issue in the repository.
