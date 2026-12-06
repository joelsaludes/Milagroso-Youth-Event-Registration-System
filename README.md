<div align="center">

<img src="public/MYER_Logo.png" alt="MYER Logo" width="110" />

# 🌟 Milagroso Youth Event Registration System

### 🧑‍🤝‍🧑 Empowering Barangay Youth Through Smart Event & Community Management

A database-driven web platform built for **Barangay Milagroso, Sogod, Southern Leyte** to streamline youth event registration, Sangguniang Kabataan (SK) approvals, team organization, attendance tracking, post-event evaluations, and Google Calendar scheduling.

<br>

![PHP](https://img.shields.io/badge/PHP-8%2B-112335?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-MariaDB-193653?style=for-the-badge&logo=mysql&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/UI-Tailwind_&_CSS3-e67e22?style=for-the-badge&logo=tailwindcss&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-AJAX_&_Lottie-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)

![Google Calendar API](https://img.shields.io/badge/Google_Calendar-API_Integrated-4285F4?style=for-the-badge&logo=googlecalendar&logoColor=white)
![PHPMailer](https://img.shields.io/badge/Mail-PHPMailer_SMTP-e67e22?style=for-the-badge&logo=gmail&logoColor=white)
![Status](https://img.shields.io/badge/Status-Active_2026-2ecc71?style=for-the-badge)

</div>

---

## 📖 Overview

Traditional barangay youth coordination relies on paper forms, scattered chats, and manual attendance sheets. **MYER (Milagroso Youth Event Registration System)** unifies the entire event lifecycle into a responsive, mobile-friendly web application with dedicated portals for **Youth Members** and **SK Administrators**.

| Portal | Core Capabilities |
| :--- | :--- |
| 👤 **Youth Member** | Account & residency verification, event discovery, 3-step application tracking, **Google Calendar** sync, team assignments, attendance-based badges, and post-event evaluations. |
| 🛡️ **Administrator** | Event lifecycle management, pending approval queues, manual team builder, printable/digital attendance, event-scoped evaluation analytics & PDF reports, filtered email broadcasts, and automated SQL backups. |

---

## ✨ Key Features

### 👤 Youth Member Experience (`Home` • `Events` • `Notifications` • `Profile`)
* **Smart Registration & Security:** Validates personal/purok details, enforces BCrypt password hashing, supports OTP verification, and tracks login activity.
* **Event Discovery & Application:** Filter upcoming or joined events, check live slot availability and age eligibility, and submit applications with UI submission locking and real-time status tracking (`Pending` → `Approved` / `Declined`).
* **📅 Google Calendar API Sync:** Add approved community events directly to a member's personal **Google Calendar** with automatic event dates, times, venue details, and reminders.
* **🏆 Attendance-Based Achievement Badges:** Automatically awards milestones (*First Step*, *Active Youth*, *Community Supporter*, *Youth Champion*, *Sports/Eco/Leadership/Team/Volunteer* badges) once an admin records attendance as `Present`.
* **📝 Post-Event Evaluations:** Locked until the event concludes; allows participants to submit structured event feedback once per event.
* **🔔 Real-Time Notification Center:** Delivers deduplicated in-app and responsive light/dark-mode email alerts for approvals, team assignments, schedule updates, cancellations, and earned badges.

### 🛡️ Administrator Control Center
* **📊 Live Analytics Dashboard:** Real-time metrics for youth demographics, event statuses, pending approval counts, attendance rates, and awarded badges.
* **📅 Full Event & Team Lifecycle:** Publish, close, cancel, or complete events (`Individual` or `Team-Based`). Organize approved participants into teams, assign Team Leaders, and prevent duplicate assignments.
* **🏡 Residency & Member Management:** Review youth residency applications and filter registered members by Purok, Gender, Youth Classification, SK Voter Status, and Account Status.
* **📝 Attendance & Evaluation Reporting:** Generate printable signature sheets (`Present`, `Absent`, `Late`, `Excused`), auto-seed event-specific evaluation questions, and export **PDF / CSV** reports (`event_evaluation_pdf.php`, participant lists, attendance logs).
* **📢 Targeted Email Broadcasts:** Send PHPMailer announcements filtered by Purok, classification, or voter status without spamming unrelated users.
* **⚙️ Dynamic CMS & Database Backups:** Update branding, barangay details, social links, and maintenance mode directly from `system_settings`, plus run scheduled/manual SQL database backups and one-click recovery.

---

## 🔄 System Workflows

### Youth Event & Badge Journey
```mermaid
flowchart LR
    A[Register & Login] --> B[Browse & Apply]
    B --> C{Admin Review}
    C -->|Approved| D[Sync to Google Calendar]
    C -->|Declined| E[Record Archived]
    D --> F[Attend Event]
    F --> G[Marked Present]
    G --> H[Auto-Award Badge & Unlock Evaluation]
