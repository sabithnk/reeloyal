# eMart V6.3 - Unified E-commerce Platform

A comprehensive e-commerce platform built with PHP Laravel backend, HTML5/CSS3/JavaScript frontend, and Flutter mobile applications.

## 🏗️ Tech Stack

### Backend
- **PHP 8.1+** with **Laravel 10+** framework
- **MySQL** database
- **RESTful API** architecture
- **JWT Authentication**

### Frontend
- **HTML5** for structure
- **CSS3** for styling
- **JavaScript** for interactivity
- **Bootstrap** for responsive design

### Mobile Applications
- **Flutter** for cross-platform mobile development
- **Dart** programming language
- **Provider/Riverpod** for state management

## 📁 Project Structure

```
eMart_V6.3_Source_Code/
├── backend/                 # Laravel PHP Backend
│   ├── app/                # Application logic
│   ├── config/             # Configuration files
│   ├── database/           # Migrations and seeders
│   ├── routes/             # API routes
│   ├── resources/          # Views and assets
│   └── storage/            # File storage
├── frontend/               # HTML/CSS/JS Frontend
│   ├── templates/          # HTML templates
│   ├── css/               # Stylesheets
│   ├── js/                # JavaScript files
│   ├── views/             # Blade templates
│   └── assets/            # Static assets
├── reeloyal_app/          # Main Flutter Mobile App
│   ├── lib/               # Dart source code
│   ├── android/           # Android-specific files
│   ├── ios/               # iOS-specific files
│   └── assets/            # App assets
├── reeloyal_delivery_app/ # Delivery Partner Flutter App
│   ├── lib/               # Dart source code
│   ├── android/           # Android-specific files
│   ├── ios/               # iOS-specific files
│   └── assets/            # App assets
├── Documentation/         # Project documentation
├── scripts/              # Deployment and utility scripts
└── vendor/               # Composer dependencies
```

## 🚀 Quick Start

### Prerequisites
- PHP 8.1 or higher
- Composer
- MySQL 8.0 or higher
- Node.js (for asset compilation)
- Flutter SDK (for mobile development)

### Backend Setup (Laravel)

1. **Navigate to backend directory:**
   ```bash
   cd backend
   ```

2. **Install PHP dependencies:**
   ```bash
   composer install
   ```

3. **Copy environment file:**
   ```bash
   cp .env.example .env
   ```

4. **Configure database in .env:**
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=emart_db
   DB_USERNAME=your_username
   DB_PASSWORD=your_password
   ```

5. **Generate application key:**
   ```bash
   php artisan key:generate
   ```

6. **Run database migrations:**
   ```bash
   php artisan migrate
   ```

7. **Seed the database:**
   ```bash
   php artisan db:seed
   ```

8. **Start the development server:**
   ```bash
   php artisan serve
   ```

The Laravel backend will be available at `http://localhost:8000`

### Frontend Setup

1. **Navigate to frontend directory:**
   ```bash
   cd frontend
   ```

2. **Open templates in your web browser:**
   - Main templates are in `frontend/templates/`
   - CSS files are in `frontend/css/`
   - JavaScript files are in `frontend/js/`

3. **Configure API endpoints:**
   - Update API base URL in JavaScript files to point to your Laravel backend
   - Default: `http://localhost:8000/api`

### Mobile App Setup (Flutter)

#### Main App (reeloyal_app)

1. **Navigate to app directory:**
   ```bash
   cd reeloyal_app
   ```

2. **Install Flutter dependencies:**
   ```bash
   flutter pub get
   ```

3. **Configure API endpoints:**
   - Update API base URL in `lib/config/api_config.dart`
   - Default: `http://localhost:8000/api`

4. **Run the app:**
   ```bash
   flutter run
   ```

#### Delivery App (reeloyal_delivery_app)

1. **Navigate to delivery app directory:**
   ```bash
   cd reeloyal_delivery_app
   ```

2. **Install Flutter dependencies:**
   ```bash
   flutter pub get
   ```

3. **Configure API endpoints:**
   - Update API base URL in the app configuration
   - Default: `http://localhost:8000/api`

4. **Run the app:**
   ```bash
   flutter run
   ```

## 📚 API Documentation

The API documentation is available in the backend directory:
- **File:** `backend/API_DOCUMENTATION.md`
- **Swagger UI:** Available at `http://localhost:8000/api/documentation` (if configured)

## 🔧 Configuration

### Environment Variables

Key environment variables for the Laravel backend:

```env
APP_NAME=eMart
APP_ENV=local
APP_KEY=base64:your-key-here
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=emart_db
DB_USERNAME=root
DB_PASSWORD=

JWT_SECRET=your-jwt-secret
JWT_TTL=60
```

### Database Configuration

The application uses MySQL with the following main tables:
- `users` - User accounts
- `products` - Product catalog
- `orders` - Order management
- `categories` - Product categories
- `businesses` - Business/Store information

## 🚀 Deployment

### Production Deployment

1. **Backend Deployment:**
   ```bash
   cd backend
   composer install --optimize-autoloader --no-dev
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

2. **Frontend Deployment:**
   - Upload `frontend/` contents to your web server
   - Configure web server to serve static files

3. **Mobile App Deployment:**
   ```bash
   # Build Android APK
   flutter build apk --release
   
   # Build iOS (requires macOS)
   flutter build ios --release
   ```

## 📱 Mobile Apps

### Main App Features
- User authentication
- Product browsing and search
- Shopping cart management
- Order tracking
- Payment processing
- User profile management

### Delivery App Features
- Delivery partner authentication
- Order assignment
- Route optimization
- Real-time tracking
- Delivery confirmation

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## 📄 License

This project is proprietary software. All rights reserved.

## 🆘 Support

For support and questions:
- Check the `Documentation/` folder for detailed guides
- Review API documentation in `backend/API_DOCUMENTATION.md`
- Contact the development team

---

**Note:** This project has been cleaned up to focus on PHP Laravel + HTML/CSS/JS + Flutter + MySQL stack. All React, Firebase, and other unwanted technologies have been removed.
