-- إنشاء قاعدة البيانات (نفذها يدوياً أو باستخدام phpMyAdmin)
CREATE DATABASE IF NOT EXISTS clinic_booking;
USE clinic_booking;

-- جدول المستخدمين (مرضى + أطباء + إداريون)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    birth_date DATE NULL,  -- تاريخ الميلاد لحساب العمر
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('patient', 'doctor', 'admin') DEFAULT 'patient',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- جدول الأطباء (معلومات إضافية)
CREATE TABLE doctors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NOT NULL,
    specialization VARCHAR(100) NOT NULL,
    bio TEXT,
    profile_image VARCHAR(255),
    consultation_fee DECIMAL(10,2) DEFAULT 0,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    slot_duration_minutes INT DEFAULT 30,
    days_of_week VARCHAR(20) DEFAULT '1,2,3,4,5',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- جدول المواعيد (الحجوزات)
CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id INT NOT NULL,
    patient_id INT NOT NULL,
    appointment_time DATETIME NOT NULL,
    status ENUM('booked', 'completed', 'cancelled', 'no_show') DEFAULT 'booked',
    cancellation_reason TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_booking (doctor_id, appointment_time, status)
);

-- جدول التقييمات (Reviews)
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id INT NOT NULL,
    patient_id INT NOT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_review (doctor_id, patient_id)  -- مريض واحد يقيم كل طبيب مرة واحدة
);

-- جدول طلبات إعادة تعيين كلمة المرور
CREATE TABLE password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL,
    token VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- إضافة فهارس لتسريع الاستعلامات
CREATE INDEX idx_appointments_doctor_time ON appointments(doctor_id, appointment_time);
CREATE INDEX idx_appointments_patient ON appointments(patient_id);
CREATE INDEX idx_appointments_status ON appointments(status);
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_reviews_doctor ON reviews(doctor_id);
CREATE INDEX idx_password_resets_token ON password_resets(token);

-- إدخال بيانات تجريبية (طبيب واحد على الأقل)
INSERT INTO users (full_name, email, phone, password_hash, role) VALUES
('د. أحمد محمد', 'ahmed@clinic.com', '0501111111', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor');

INSERT INTO doctors (user_id, specialization, bio, start_time, end_time, slot_duration_minutes) VALUES
(1, 'أمراض القلب', 'استشاري أمراض القلب - خبرة 15 سنة', '09:00:00', '17:00:00', 30);

-- إضافة مريض تجريبي مع تاريخ ميلاد
INSERT INTO users (full_name, email, phone, birth_date, password_hash, role) VALUES
('سارة علي', 'sara@example.com', '0522222222', '1990-05-15', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'patient');

-- إضافة مسؤول (admin) للميزات الجديدة
INSERT INTO users (full_name, email, phone, password_hash, role) VALUES
('مدير النظام', 'admin@clinic.com', '0500000000', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
-- كلمة المرور للجميع: "password"