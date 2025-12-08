# Smart Attendance System - Setup Guide

## Smart Attendance System with Hikvision Integration

### Requirements
- PHP 8.2+
- MySQL
- Composer
- Node.js & NPM

### Setup Steps

#### 1. Install Dependencies
```bash
composer install
npm install
```

#### 2. Database Configuration
- Create a MySQL database
- Update `.env` file:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database_name
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

#### 3. Run Migrations
```bash
php artisan migrate
```

#### 4. Configure Hikvision iVMS-4200
- Open iVMS-4200
- Go to: Attendance Settings → Third-Party Database
- Enable "Apply to Database"
- Enter database information:
  - Database Type: MySQL
  - Server IP Address: Server IP
  - Port: 3306
  - Database Name: Database name
  - User Name: Username
  - User Password: Password
- In Table Name: Enter `hik_logs`
- Map fields:
  - ID → person_id
  - Authentication Date and Time → authentication_datetime
  - Authentication Date → authentication_date
  - Authentication Time → authentication_time
  - Direction → direction
  - Device Name → device_name
  - Device Serial No. → device_serial_no

#### 5. Add Employees
- Login to admin panel: `/admin`
- Go to "Employees"
- Add new employee with:
  - Name
  - Hikvision Person ID (hikvision_person_id) - Must match person_id from device

#### 6. Setup Scheduled Jobs
Add to Crontab:
```bash
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

Or use Supervisor (recommended for production)

### Available Commands

#### Process Attendance Manually
```bash
# Process specific date
php artisan attendance:process-daily --date=2024-12-01

# Process yesterday (default)
php artisan attendance:process-daily
```

#### Generate Monthly Report
```bash
# Report for specific month
php artisan attendance:generate-monthly-report --month=11 --year=2024

# Report for last month (default)
php artisan attendance:generate-monthly-report
```

### Flexible Rules

- **Official Work Window**: 8:00 AM - 4:00 PM
- **Required Working Hours**: 7 hours
- **Flexibility Rules**:
  - If arrives at 8:00 → leaves at 3:00 PM
  - If arrives at 8:15 → leaves at 3:15 PM
  - If arrives at 9:00 → leaves at 4:00 PM
  - If arrives after 9:00 → counts as late
  - If leaves before completing 7 hours → early leave

### Features

✅ Automatic daily attendance processing  
✅ Automatic working hours calculation  
✅ Late arrival and early leave detection  
✅ Complete Filament admin panel  
✅ Advanced filters (employee, date, month)  
✅ Automatic monthly reports  
✅ Flexible rules support  

### Notes

- System processes attendance automatically every day at 1:00 AM
- Monthly reports are generated automatically on the 1st of each month at 2:00 AM
- Attendance can be processed manually at any time using commands

