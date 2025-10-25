# 🚚 TNVS Logistics Management System

A comprehensive Transportation Network Vehicle Service (TNVS) management system built with PHP, MySQL, and Tailwind CSS.

## ✨ Features

### 👨‍💼 Admin Module
- **Dashboard** - Overview of system statistics
- **User Management** - Create and manage users (Admin, Employee, User roles)
- **Fleet Management** - Manage vehicles and their maintenance
- **Trip Management** - Create, edit, and monitor trips
- **Transportation** - Real-time vehicle tracking with maps
- **Trip Automation** - Automated trip scheduling and management
- **Reservations** - View and manage all user reservations

### 👔 Employee Module
- **Dashboard** - View assigned reservations
- **My Reservations** - Manage reservations assigned to employee
- **Trip Automation** - Automated trip management (coming soon)
- Beautiful modern UI with gradient cards and animations

### 👤 User Module
- **Dashboard** - Personal reservation overview
- **Reserve Transportation** - Book vehicles for trips
- **My Reservations** - View and manage personal bookings
- Cancel pending reservations

## 🛠️ Technologies Used

- **Backend:** PHP 7.4+
- **Database:** MySQL
- **Frontend:** HTML5, CSS3, JavaScript
- **CSS Framework:** Tailwind CSS
- **Icons:** Font Awesome 6
- **Maps:** Leaflet.js with OpenStreetMap
- **Routing:** Leaflet Routing Machine
- **UI Components:** Alpine.js

## 📋 Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- XAMPP/WAMP/LAMP (recommended for local development)

## 🚀 Installation

### 1. Clone the Repository
```bash
git clone https://github.com/YOUR-USERNAME/TNVS-Logistics-System.git
cd TNVS-Logistics-System
```

### 2. Database Setup
```sql
-- Create database
CREATE DATABASE logistics2;

-- Import the database schema
-- (Use phpMyAdmin or command line to import your SQL file)
```

### 3. Configure Database Connection
```bash
# Copy the example config file
cp config.example.php config.php

# Edit config.php with your database credentials
```

### 4. Set Up Web Server
- Place the project in your web server directory
  - XAMPP: `C:\xampp\htdocs\newTNVS`
  - WAMP: `C:\wamp64\www\newTNVS`
  - Linux: `/var/www/html/newTNVS`

### 5. Access the Application
```
http://localhost/newTNVS/login.php
```

## 👥 Default User Roles

The system supports three user roles:

1. **Admin** - Full system access
2. **Employee** - Manage assigned reservations and trips
3. **User** - Reserve transportation and view bookings

## 📸 Screenshots

### Login Page
Beautiful animated login with moving trucks

### Admin Dashboard
Comprehensive overview with statistics and charts

### Employee Dashboard
Modern UI showing assigned reservations

### User Dashboard
Clean interface for booking transportation

## 🔐 Security Features

- Password hashing with PHP's `password_hash()`
- Session-based authentication
- Role-based access control
- SQL injection prevention with prepared statements
- XSS protection with `htmlspecialchars()`

## 📝 Database Tables

- `users` - User accounts and authentication
- `vehicles` - Fleet management
- `trips` - Trip records
- `reservations` - User transportation bookings
- `automation_rules` - Trip automation settings

## 🎨 UI/UX Features

- Responsive design for all devices
- Gradient backgrounds and modern cards
- Smooth animations and transitions
- Interactive maps with route visualization
- Real-time updates
- Beautiful color-coded status indicators

## 🗺️ Map Features

- Interactive route mapping
- Accurate geocoding with Nominatim
- Turn-by-turn directions
- Distance and time calculations
- Custom markers for start/end points
- Accuracy circles showing precision

## 📄 License

This project is open source and available under the [MIT License](LICENSE).

## 👨‍💻 Author

Your Name - [GitHub Profile](https://github.com/YOUR-USERNAME)

## 🤝 Contributing

Contributions, issues, and feature requests are welcome!

1. Fork the project
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## 📞 Support

For support, email your.email@example.com or open an issue on GitHub.

## 🙏 Acknowledgments

- Tailwind CSS for the amazing utility-first CSS framework
- Font Awesome for the beautiful icons
- Leaflet.js for interactive maps
- OpenStreetMap for map data
- All contributors and supporters

---

⭐ Star this repo if you find it helpful!
