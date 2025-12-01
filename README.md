# Face Recognition Scan System

A web-based face recognition system built with PHP, JavaScript, HTML, CSS, and MySQL database. The system allows users to register their faces and then scan to retrieve their details including Name, Age, and Role (Worker/Boss).

## Features

- **Face Registration**: Register users with personal details and face capture
- **Face Recognition**: Scan and identify registered faces
- **Real-time Camera Access**: Live camera feed for face capture and scanning
- **User Details Display**: Shows Name, Age, and Role upon successful recognition
- **Database Integration**: MySQL database for storing user information
- **Responsive Design**: Clean, user-friendly interface

## Project Structure

```
scanscanface/
├── db.sql                 # Database schema
├── register.php          # User registration page
├── register.js           # JavaScript for registration camera
├── scan.php              # Face scanning page
├── scan.js               # JavaScript for scanning camera
├── style.css             # CSS styling
└── README.md             # This file
```

## Setup Instructions

### 1. Prerequisites
- PHP 7.0 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx) or PHP built-in server
- Modern web browser with camera support

### 2. Database Setup
1. Create a MySQL database named `face_recognition`
2. Import the `db.sql` file:
   ```sql
   mysql -u root -p face_recognition < db.sql
   ```
   Or use phpMyAdmin to import the file.

### 3. Web Server Setup
For development, you can use PHP's built-in server:
```bash
cd /path/to/scanscanface
php -S localhost:8000
```

For production, place the files in your web server's document root.

### 4. Access the Application
- **Registration Page**: `http://localhost:8000/register.php`
- **Scanning Page**: `http://localhost:8000/scan.php`

## How to Use

### Registration Process
1. Open `register.php` in your browser
2. Fill in the form:
   - Name: Enter the person's full name
   - Age: Enter the person's age
   - Role: Select either "Worker" or "Boss"
3. Click "Capture Face" to take a photo using your camera
4. Click "Register" to save the information
5. You'll see a success message if registration is complete

### Scanning Process
1. Open `scan.php` in your browser
2. Click "Scan Face" to capture an image
3. The system will attempt to recognize the face
4. If recognized, it will display:
   - Name
   - Age
   - Role (Worker/Boss)

## Technical Details

### Database Schema
```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    age INT NOT NULL,
    role ENUM('Worker', 'Boss') NOT NULL,
    face_id VARCHAR(255) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Face Recognition Implementation
Currently uses a placeholder/mock implementation:
- **Registration**: Generates a unique face_id for each registered user
- **Recognition**: Returns the most recently registered user's face_id for demonstration

### API Integration
The system is designed to be easily integrated with real face recognition APIs:
- Replace `call_face_api()` in `register.php` for actual face processing during registration
- Replace `identify_face_api()` in `scan.php` for actual face identification during scanning

### Camera Access
- Uses `getUserMedia()` API for camera access
- Captures images as base64-encoded data URLs
- Works in modern browsers (Chrome, Firefox, Safari, Edge)

## Browser Compatibility

- Chrome 60+
- Firefox 55+
- Safari 11+
- Edge 79+

### Camera Permissions
The application requires camera permissions. Make sure to:
1. Allow camera access when prompted
2. Use HTTPS in production (required for camera access in some browsers)

## Security Considerations

- This is a demonstration system with mock face recognition
- For production use, implement proper authentication and authorization
- Use HTTPS for secure data transmission
- Store sensitive data securely
- Implement rate limiting and input validation

## Customization

### Styling
Modify `style.css` to change the appearance:
- Colors, fonts, and layout
- Responsive design breakpoints
- Button styles and form elements

### Functionality
- Add more user fields to the database and forms
- Implement multiple face recognition per user
- Add user management features (edit, delete)
- Integrate with real face recognition APIs

## Troubleshooting

### Common Issues

1. **Camera not working**
   - Ensure camera permissions are granted
   - Check if another application is using the camera
   - Try refreshing the page

2. **Database connection errors**
   - Verify MySQL credentials in PHP files
   - Ensure database exists and is accessible
   - Check PHP MySQL extension is installed

3. **Face not recognized**
   - Currently uses mock recognition (always returns last registered user)
   - For real recognition, integrate with face API services

4. **Blank page or PHP errors**
   - Check PHP error logs
   - Ensure all required PHP extensions are installed
   - Verify file permissions

### Debug Mode
Enable PHP error reporting by adding to the top of PHP files:
```php
ini_set('display_errors', 1);
error_reporting(E_ALL);
```

## Future Enhancements

- Real face recognition API integration (Azure Face API, AWS Rekognition, etc.)
- Multiple face registration per user
- Face recognition confidence scoring
- User management dashboard
- Mobile app version
- Batch processing capabilities

## License

This project is for educational and demonstration purposes. Modify and use as needed for your requirements.

## Support

For issues or questions:
1. Check the troubleshooting section
2. Verify all setup steps are completed
3. Ensure browser and server compatibility
4. Review PHP and MySQL error logs