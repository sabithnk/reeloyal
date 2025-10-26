# Reeloyal eMart API Documentation

## Authentication

All API endpoints require authentication using JWT tokens. Include the token in the Authorization header:

```
Authorization: Bearer <your_token>
```

### Authentication Endpoints

#### Login
- **POST** `/api/auth/login`
- **Body:**
  ```json
  {
    "email": "user@example.com",
    "password": "password"
  }
  ```
- **Response:**
  ```json
  {
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "token_type": "bearer",
    "expires_in": 3600
  }
  ```

#### Register
- **POST** `/api/auth/register`
- **Body:**
  ```json
  {
    "first_name": "John",
    "last_name": "Doe",
    "email": "user@example.com",
    "password": "password",
    "password_confirmation": "password"
  }
  ```
- **Response:**
  ```json
  {
    "message": "User registered successfully",
    "user": {
      "id": 1,
      "first_name": "John",
      "last_name": "Doe",
      "email": "user@example.com"
    }
  }
  ```

## User Management

### Get User Profile
- **GET** `/api/user/profile`
- **Response:**
  ```json
  {
    "id": 1,
    "first_name": "John",
    "last_name": "Doe",
    "email": "user@example.com",
    "created_at": "2024-01-01T00:00:00.000000Z",
    "updated_at": "2024-01-01T00:00:00.000000Z"
  }
  ```

### Update User Profile
- **PUT** `/api/user/profile`
- **Body:**
  ```json
  {
    "first_name": "John",
    "last_name": "Doe",
    "email": "newemail@example.com"
  }
  ```
- **Response:**
  ```json
  {
    "message": "Profile updated successfully",
    "user": {
      "id": 1,
      "first_name": "John",
      "last_name": "Doe",
      "email": "newemail@example.com"
    }
  }
  ```

## Business Management

### List Businesses
- **GET** `/api/businesses`
- **Response:**
  ```json
  {
    "data": [
      {
        "id": 1,
        "name": "Business Name",
        "description": "Business Description",
        "address": "Business Address",
        "phone": "1234567890",
        "email": "business@example.com",
        "status": "active",
        "created_at": "2024-01-01T00:00:00.000000Z"
      }
    ]
  }
  ```

### Create Business
- **POST** `/api/businesses`
- **Body:**
  ```json
  {
    "name": "New Business",
    "description": "Business Description",
    "address": "Business Address",
    "phone": "1234567890",
    "email": "business@example.com"
  }
  ```
- **Response:**
  ```json
  {
    "message": "Business created successfully",
    "business": {
      "id": 1,
      "name": "New Business",
      "description": "Business Description",
      "address": "Business Address",
      "phone": "1234567890",
      "email": "business@example.com",
      "status": "active",
      "created_at": "2024-01-01T00:00:00.000000Z"
    }
  }
  ```

### Get Business Details
- **GET** `/api/businesses/{id}`
- **Response:**
  ```json
  {
    "id": 1,
    "name": "Business Name",
    "description": "Business Description",
    "address": "Business Address",
    "phone": "1234567890",
    "email": "business@example.com",
    "status": "active",
    "created_at": "2024-01-01T00:00:00.000000Z"
  }
  ```

### Update Business
- **PUT** `/api/businesses/{id}`
- **Body:**
  ```json
  {
    "name": "Updated Business Name",
    "description": "Updated Description",
    "address": "Updated Address",
    "phone": "0987654321",
    "email": "updated@example.com"
  }
  ```
- **Response:**
  ```json
  {
    "message": "Business updated successfully",
    "business": {
      "id": 1,
      "name": "Updated Business Name",
      "description": "Updated Description",
      "address": "Updated Address",
      "phone": "0987654321",
      "email": "updated@example.com",
      "status": "active",
      "updated_at": "2024-01-01T00:00:00.000000Z"
    }
  }
  ```

### Delete Business
- **DELETE** `/api/businesses/{id}`
- **Response:**
  ```json
  {
    "message": "Business deleted successfully"
  }
  ```

## Wallet Management

### Get Wallet Details
- **GET** `/api/wallets/{id}`
- **Response:**
  ```json
  {
    "id": 1,
    "user_id": 1,
    "balance": 1000.00,
    "currency": "USD",
    "status": "active",
    "created_at": "2024-01-01T00:00:00.000000Z"
  }
  ```

### Get Wallet Balance
- **GET** `/api/wallets/{id}/balance`
- **Response:**
  ```json
  {
    "balance": 1000.00,
    "currency": "USD"
  }
  ```

### Credit Wallet
- **POST** `/api/wallets/{id}/credit`
- **Body:**
  ```json
  {
    "amount": 100.00,
    "description": "Credit transaction"
  }
  ```
- **Response:**
  ```json
  {
    "message": "Wallet credited successfully",
    "transaction": {
      "id": 1,
      "wallet_id": 1,
      "type": "credit",
      "amount": 100.00,
      "description": "Credit transaction",
      "created_at": "2024-01-01T00:00:00.000000Z"
    }
  }
  ```

### Debit Wallet
- **POST** `/api/wallets/{id}/debit`
- **Body:**
  ```json
  {
    "amount": 50.00,
    "description": "Debit transaction"
  }
  ```
- **Response:**
  ```json
  {
    "message": "Wallet debited successfully",
    "transaction": {
      "id": 2,
      "wallet_id": 1,
      "type": "debit",
      "amount": 50.00,
      "description": "Debit transaction",
      "created_at": "2024-01-01T00:00:00.000000Z"
    }
  }
  ```

### Transfer Between Wallets
- **POST** `/api/wallets/transfer`
- **Body:**
  ```json
  {
    "from_wallet_id": 1,
    "to_wallet_id": 2,
    "amount": 100.00,
    "description": "Transfer between wallets"
  }
  ```
- **Response:**
  ```json
  {
    "message": "Transfer completed successfully",
    "transactions": {
      "debit": {
        "id": 3,
        "wallet_id": 1,
        "type": "debit",
        "amount": 100.00,
        "description": "Transfer to wallet 2",
        "created_at": "2024-01-01T00:00:00.000000Z"
      },
      "credit": {
        "id": 4,
        "wallet_id": 2,
        "type": "credit",
        "amount": 100.00,
        "description": "Transfer from wallet 1",
        "created_at": "2024-01-01T00:00:00.000000Z"
      }
    }
  }
  ```

## Chapter Management

### List Chapters
- **GET** `/api/chapters`
- **Response:**
  ```json
  {
    "data": [
      {
        "id": 1,
        "name": "Chapter Name",
        "description": "Chapter Description",
        "location": "Chapter Location",
        "meeting_schedule": "Weekly on Monday",
        "status": "active",
        "created_at": "2024-01-01T00:00:00.000000Z"
      }
    ]
  }
  ```

### Create Chapter
- **POST** `/api/chapters`
- **Body:**
  ```json
  {
    "name": "New Chapter",
    "description": "Chapter Description",
    "location": "Chapter Location",
    "meeting_schedule": "Weekly on Monday"
  }
  ```
- **Response:**
  ```json
  {
    "message": "Chapter created successfully",
    "chapter": {
      "id": 1,
      "name": "New Chapter",
      "description": "Chapter Description",
      "location": "Chapter Location",
      "meeting_schedule": "Weekly on Monday",
      "status": "active",
      "created_at": "2024-01-01T00:00:00.000000Z"
    }
  }
  ```

### Get Chapter Details
- **GET** `/api/chapters/{id}`
- **Response:**
  ```json
  {
    "id": 1,
    "name": "Chapter Name",
    "description": "Chapter Description",
    "location": "Chapter Location",
    "meeting_schedule": "Weekly on Monday",
    "status": "active",
    "created_at": "2024-01-01T00:00:00.000000Z"
  }
  ```

### Update Chapter
- **PUT** `/api/chapters/{id}`
- **Body:**
  ```json
  {
    "name": "Updated Chapter Name",
    "description": "Updated Description",
    "location": "Updated Location",
    "meeting_schedule": "Weekly on Tuesday"
  }
  ```
- **Response:**
  ```json
  {
    "message": "Chapter updated successfully",
    "chapter": {
      "id": 1,
      "name": "Updated Chapter Name",
      "description": "Updated Description",
      "location": "Updated Location",
      "meeting_schedule": "Weekly on Tuesday",
      "status": "active",
      "updated_at": "2024-01-01T00:00:00.000000Z"
    }
  }
  ```

### Delete Chapter
- **DELETE** `/api/chapters/{id}`
- **Response:**
  ```json
  {
    "message": "Chapter deleted successfully"
  }
  ```

### Add Member to Chapter
- **POST** `/api/chapters/{id}/members`
- **Body:**
  ```json
  {
    "user_id": 1,
    "role": "member"
  }
  ```
- **Response:**
  ```json
  {
    "message": "Member added successfully",
    "member": {
      "id": 1,
      "chapter_id": 1,
      "user_id": 1,
      "role": "member",
      "status": "active",
      "created_at": "2024-01-01T00:00:00.000000Z"
    }
  }
  ```

### Remove Member from Chapter
- **DELETE** `/api/chapters/{id}/members/{member_id}`
- **Response:**
  ```json
  {
    "message": "Member removed successfully"
  }
  ```

### Update Member Role
- **PUT** `/api/chapters/{id}/members/{member_id}/role`
- **Body:**
  ```json
  {
    "role": "admin"
  }
  ```
- **Response:**
  ```json
  {
    "message": "Member role updated successfully",
    "member": {
      "id": 1,
      "chapter_id": 1,
      "user_id": 1,
      "role": "admin",
      "status": "active",
      "updated_at": "2024-01-01T00:00:00.000000Z"
    }
  }
  ```

## Error Responses

All endpoints may return the following error responses:

### 400 Bad Request
```json
{
  "error": "Bad Request",
  "message": "Invalid input data",
  "errors": {
    "field": ["Error message"]
  }
}
```

### 401 Unauthorized
```json
{
  "error": "Unauthorized",
  "message": "Invalid or expired token"
}
```

### 403 Forbidden
```json
{
  "error": "Forbidden",
  "message": "You do not have permission to perform this action"
}
```

### 404 Not Found
```json
{
  "error": "Not Found",
  "message": "Resource not found"
}
```

### 500 Internal Server Error
```json
{
  "error": "Internal Server Error",
  "message": "An unexpected error occurred"
}
``` 