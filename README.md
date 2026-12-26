# Forsati | فرصتي

A bilingual (Arabic/English) Palestinian platform to discover scholarships, free courses, training and job opportunities, and volunteering opportunities in one place.

The platform was developed with a visual identity inspired by Madar Tech foundation, aiming to connect youth with real opportunities and facilitate access to them.

---

## Key Features

### Main Website
- Modern Responsive Design: Works on all screens (mobile, tablet, desktop).
- Bilingual Support: Instant toggle between Arabic (RTL) and English (LTR).
- Dark/Light Mode: With user preference saved.
- Search & Filtering: Browse opportunities by category (scholarships, courses, training, volunteering).
- Advanced Opportunity Cards: Uniform images, category badges, deadline countdown timer, and details button.
- Favorites System: Save important opportunities with a heart icon.
- Visual Animations: Fade-in-up on scroll, hover effects, and modern animated backgrounds.

### User System
- Account registration and login (with password hashing).
- Multiple roles: Admin, Editor, User.
- Personal user dashboard (bookings/applications).

### Dashboard
- Comprehensive statistics (number of opportunities, users, applications).
- Full management of opportunities (add/edit/delete) by category.
- Custom fields for each category:
  - Free Courses: title, description, image, and at least 5 video links.
  - Scholarships: country, university, application link.
  - Volunteering: description, organization, date, location, contact link.
- User and permissions management.

### Design & Visual Identity
- Madar Tech Colors: Dark Blue (#03213D) and Lime (#D5E159).
- Cairo Arabic font.
- Fully responsive design with Bootstrap 5 RTL.
- Glassmorphism effects and modern cards.

---

## Tech Stack

| Area | Technology |
|------|------------|
| Frontend | HTML5, CSS3, JavaScript, Bootstrap 5 RTL, Font Awesome |
| Backend | PHP (PDO) |
| Database | MySQL |
| Fonts | Google Fonts (Cairo) |
| Local Server | XAMPP (Apache + MySQL) |
| Hosting | InfinityFree |
| Version Control | Git + GitHub |
| AI Tools | GitHub Copilot |

---

## Database Structure

- users — Users and their roles.
- categories — Opportunity categories (bilingual).
- opportunities — Opportunities (scholarships, courses, training, volunteering).
- favorites — User's favorite opportunities.
- applications — Applications to opportunities.

---

## How to Run Locally

1. Install XAMPP and start Apache and MySQL.
2. Copy the project to the htdocs folder (e.g., C:\xampp\htdocs\forsati).
3. Open phpMyAdmin and create a database named forsati_db.
4. Import the attached .sql file.
5. Adjust connection details in config/db.php if needed.
6. Open the browser at: http://localhost/forsati/.
