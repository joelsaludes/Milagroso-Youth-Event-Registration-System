# 🌟 Milagroso Youth Event Registration System

<div align="center">

### 🧑‍🤝‍🧑 Empowering Youth Through Community Participation

A web-based youth event management and registration system designed to make community events easier to organize, manage, and participate in.

<br>

![PHP](https://img.shields.io/badge/PHP-Backend-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![CSS](https://img.shields.io/badge/CSS3-Design-1572B6?style=for-the-badge&logo=css3&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-Interactive-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)

![XAMPP](https://img.shields.io/badge/XAMPP-Local_Server-FB7A24?style=for-the-badge&logo=xampp&logoColor=white)
![Status](https://img.shields.io/badge/Status-Active-success?style=for-the-badge)
![Responsive](https://img.shields.io/badge/UI-Responsive-blueviolet?style=for-the-badge)

</div>

---

## 📖 About the System

The **Milagroso Youth Event Registration System** is a web-based platform designed to help manage youth members and community events in Barangay Milagroso.

The system provides separate interfaces for **Youth Members** and **Administrators**.

Youth members can create accounts, discover events, submit event applications, receive notifications, monitor their applications, update their profiles, attend activities, and earn achievement badges.

Administrators can create and publish events, approve or decline applications, manage participants, organize teams, record attendance, communicate with youth members, generate reports, and manage the information displayed throughout the website.

The system is designed to be **database-driven**, allowing important information to be stored and retrieved dynamically using PHP and MySQL.

---

# 🎯 Main Objectives

The system aims to:

- Simplify youth event registration
- Organize youth member information
- Improve communication between administrators and youth members
- Manage event applications efficiently
- Track actual event attendance
- Support individual and team-based activities
- Encourage youth participation through achievements
- Generate organized event and youth reports
- Reduce manual event registration records
- Provide centralized youth event information

---

# 👥 Two Main System Roles

The system contains two major user roles:

| Role | Description |
|---|---|
| 👤 **Youth Member** | Registers, views events, applies, receives updates, manages profile, and tracks participation |
| 🛡️ **Administrator** | Manages events, applications, youth members, attendance, teams, reports, communication, and settings |

---

# 👤 Youth Member Features

The Youth Member side contains four main navigation menus:

<div align="center">

`🏠 Home` &nbsp;&nbsp; `📅 Events` &nbsp;&nbsp; `🔔 Notifications` &nbsp;&nbsp; `👤 Profile`

</div>

---

## 📝 User Registration

New youth members can create their own account.

### Information Collected

- First Name
- Last Name
- Gender
- Date of Birth
- Barangay Address
- Purok
- Civil Status
- Youth Classification
- Registered SK Voter Status
- Contact Number
- Email Address
- Password
- Terms and Conditions Agreement

### 🔐 Registration Security

The system includes:

- Email validation
- Duplicate email checking
- Contact number validation
- Password validation
- BCrypt password hashing
- Terms and Conditions confirmation

Passwords are never intended to be stored as plain text.

---

## 🔑 User Login

Registered youth members log in using their:

- Email Address
- Password

### Login Features

- Secure password verification
- Session-based authentication
- Failed login attempt handling
- Password visibility option
- Forgot Password
- Last login recording
- Login activity recording

---

# 🏠 User Home

The Home page gives users a quick overview of their account and available activities.

### Home Features

- 👋 Personalized welcome
- 📢 Event banner
- 📅 Upcoming events
- 🎟️ Available event slots
- 🔔 Latest notifications
- 🏆 Recent achievements
- ⏳ Upcoming event countdown
- 📊 Participation overview
- ⚡ Quick event access

Only a limited number of recent notifications are shown on Home to keep the interface simple.

---

# 📅 Events

The Events page allows youth members to discover community activities.

### Users Can

- Browse available events
- Search events
- Filter events
- View event categories
- View upcoming events
- View joined/applied events
- View registration status
- Check remaining slots
- Open complete event information

### Event Cards Can Display

- Event banner
- Event title
- Category
- Date
- Time
- Location
- Short description
- Available slots
- Registration status
- Event status
- Participation type

---

# 🔎 Event Details

Selecting **View Details** opens the complete information about an event.

Users can see:

- Event Title
- Banner Image
- Category
- Organizer
- Full Description
- Event Date
- Start Time
- End Time
- Venue
- Registration Start
- Registration Deadline
- Maximum Participants
- Available Slots
- Minimum Age
- Maximum Age
- Participation Type
- Registration Policy
- Event Status

If registration is available, the user can select:

### 🟠 Apply to Join

---

# 📩 Event Application

When a user applies for an event, the application is stored in the database.

### Application Status

```text
Application Submitted
        ↓
      Pending
        ↓
Admin Reviews Application
      ↙       ↘
 Approved    Declined
```

The application is not deleted when declined. Its status remains stored for proper records and reporting.

---

# ✅ Approved Applications

When approved:

- Application status becomes `Approved`
- User receives a website notification
- Email notification can be sent
- User becomes an approved participant
- Event appears in the user's participation records
- User becomes available for team assignment when required

---

# ❌ Declined Applications

When declined:

- Application status becomes `Declined`
- User receives a notification
- Email notification can be sent
- Declined application remains recorded in the database

---

# 🔔 Notification Center

The system contains a notification center for important activities.

### Notification Types

- 🆕 New Event
- 📩 Application Submitted
- ✅ Application Approved
- ❌ Application Declined
- 📢 Event Updated
- 🚫 Event Cancelled
- ⏰ Event Reminder
- 👥 Team Assignment
- 🔄 Team Updated
- 🏆 Badge Earned
- 📣 Announcement
- ℹ️ General Notification

### Notification Features

- Read notification
- Unread notification
- Mark as Read
- Mark All as Read
- Notification counter
- Notification history

---

# 👤 User Profile

Youth members can manage their personal information.

### Profile Information

- First Name
- Last Name
- Gender
- Birthday
- Barangay Address
- Purok
- Civil Status
- Youth Classification
- SK Voter Status
- Contact Number
- Email Address

Users can update their own information without waiting for administrator approval.

---

# 🏆 Achievement & Badge System

The system rewards youth members for actual participation in community events.

Badges are mainly awarded based on **attendance**, not simply by submitting an application.

### Sample Badges

| Badge | Requirement |
|---|---|
| 🥉 **First Step** | Attend your first event |
| ⭐ **Active Youth** | Attend 3 events |
| 🤝 **Community Supporter** | Attend 5 events |
| 👑 **Youth Champion** | Attend 10 events |
| 🏀 **Sports Participant** | Attend a sports event |
| 🌱 **Eco Youth** | Attend an environmental event |
| 🎓 **Leadership Learner** | Attend a leadership event |
| 👥 **Team Player** | Participate in a team-based event |
| ❤️ **Volunteer Spirit** | Participate in a community service event |

### Badge Workflow

```text
User Attends Event
        ↓
Admin Records Attendance
        ↓
Status = Present
        ↓
System Checks Badge Requirements
        ↓
Badge Requirement Completed?
        ↓
      YES
        ↓
Badge Awarded
        ↓
Notification Created
        ↓
Badge Appears on User Profile
```

---

# 🛡️ Administrator Side

The administrator side contains seven main menus:

<div align="center">

`📊 Dashboard`

`📅 Events`

`📋 Applications`

`👥 Youth Members`

`📈 Reports`

`👤 Admin Profile`

`⚙️ Settings`

</div>

---

# 📊 Admin Dashboard

The Dashboard provides an overview of the system using information from the database.

### Dashboard Statistics

- Total Youth Members
- Active Youth Members
- Total Events
- Upcoming Events
- Ongoing Events
- Completed Events
- Pending Applications
- Approved Applications
- Declined Applications
- Total Participants
- Attendance Statistics
- Badges Awarded

### Dashboard Activity

The administrator can also see:

- Recent registrations
- Recent applications
- Recently created events
- Recent approvals
- Recent attendance
- Recent system activities

Dashboard numbers are calculated from database records instead of being manually written into the interface.

---

# 📅 Event Management

Administrators have complete control over community events.

### Event Features

- ➕ Create Event
- 👁️ View Event
- ✏️ Edit Event
- 📢 Publish Event
- 🔒 Close Registration
- 🚫 Cancel Event
- ✅ Complete Event
- 🗂️ Manage Event
- 👥 Manage Participants
- 🏀 Manage Teams
- 📝 Manage Attendance
- 📄 Export Participant List

---

# ➕ Create Event

Administrators can create events with information such as:

- Event Title
- Event Category
- Event Banner
- Short Description
- Full Description
- Event Date
- Start Time
- End Time
- Venue
- Organizer
- Registration Start
- Registration Deadline
- Maximum Participants
- Minimum Age
- Maximum Age
- Participation Type
- Registration Policy
- Event Status
- Registration Status
- Publish Status

---

# 👤 Individual Events

Events can be configured for individual participation.

Example:

```text
Youth Leadership Seminar
```

Users apply individually and approved users become event participants.

---

# 👥 Team-Based Events

The system also supports activities such as:

```text
🏀 Basketball Tournament
🏐 Volleyball Tournament
🎮 Team Competition
```

Users can apply individually first when the administrator chooses that registration method.

After applications are approved, the administrator can organize the approved participants into teams.

---

# 🏀 Manage Teams

The Team Management feature allows administrators to create teams manually using approved participants.

### Example

```text
AVAILABLE APPROVED PARTICIPANTS

☐ Juan
☐ Pedro
☐ Maria
☐ Carlo
☐ James
☐ Mark
```

The administrator selects participants and assigns them to a team.

```text
TEAM 1

👑 Juan - Team Leader
👤 Pedro
👤 Carlo
👤 James
👤 Mark
```

After assignment, those participants disappear from the available participant list.

If a member is removed from a team, the member automatically becomes available again for another team.

### Team Features

- Create Team
- Rename Team
- Select Team Leader
- Add Member
- Remove Member
- View Team
- Delete Team
- Prevent duplicate team assignment

---

# 📋 Applications Management

The administrator can manage applications from all events.

### Application Filters

- All
- Pending
- Approved
- Declined
- Event
- Date
- Youth Member

### Admin Actions

- View Application
- Approve Application
- Decline Application
- Search Applicant
- Filter Applications

---

# 👥 Participants

Approved applicants automatically become approved participants.

The administrator can see:

- Participant Name
- Event
- Purok
- Contact Information
- Application Status
- Team Assignment
- Attendance Status

---

# 📝 Attendance Management

Attendance belongs to each event.

The administrator accesses:

```text
Events
   ↓
Manage Event
   ↓
Attendance
```

### Attendance Status

- ✅ Present
- ❌ Absent
- ⏰ Late
- 📝 Excused
- ⚪ Not Recorded

### Attendance Features

- View approved participants
- Record attendance
- Update attendance
- Attendance summary
- Team information
- Print attendee list
- Export attendance sheet to PDF

---

# 📄 Printable Attendance Sheet

The administrator can generate an attendance sheet containing:

| No. | Participant | Purok | Team | Attendance | Signature |
|---|---|---|---|---|---|
| 1 | Juan Dela Cruz | Purok 1 | Team 1 | | |
| 2 | Maria Santos | Purok 3 | Team 2 | | |

The sheet can be printed and used during the actual community event.

After the event, attendance can be recorded digitally.

---

# 👥 Youth Members Management

Administrators can view registered youth members.

### Youth Information

- Full Name
- Gender
- Birthday
- Address
- Purok
- Civil Status
- Youth Classification
- SK Voter Status
- Contact Number
- Email
- Account Status
- Registration Date
- Last Login

### Filters

Administrators can filter youth by:

- Purok
- Gender
- Youth Classification
- SK Voter Status
- Account Status

---

# 🔍 Youth Profile

The administrator can open an individual youth profile.

The profile can contain:

### Personal Information

```text
Name
Gender
Birthday
Address
Purok
Youth Classification
SK Voter Status
Contact
Email
```

### Participation Information

```text
Events Applied
Events Approved
Events Attended
Teams Joined
Badges Earned
Attendance History
```

---

# 📧 Email Communication

The system supports email communication with youth members.

### Automatic Emails

Emails can be sent when:

- New event becomes available
- Application is approved
- Application is declined
- Event is updated
- Event is cancelled
- Event reminder is sent
- Team assignment changes

---

# 📢 Filtered Email Broadcast

Administrators can send announcements to selected youth members.

### Recipient Filters

- Purok
- Gender
- Youth Classification
- SK Voter Status
- Account Status

### Broadcast Information

- Email Subject
- Message
- Recipient Count

This allows the administrator to communicate with specific groups instead of always sending messages to every registered user.

---

# 📈 Reports

The system provides reports using information already stored in the database.

### Available Reports

- 👥 Youth Members Report
- 📅 Events Report
- 📋 Applications Report
- ✅ Approved Participants Report
- ❌ Declined Applications Report
- 📝 Attendance Report
- 👥 Team Report
- 🏆 Badge Report
- 📊 Youth Participation Report

### Report Filters

Reports can be filtered by:

- Event
- Date
- Status
- Purok
- Gender
- Youth Classification
- SK Voter Status

### Export

Reports can be prepared for:

- 📄 PDF
- 🖨️ Print
- 📊 CSV/Spreadsheet where implemented

---

# 👤 Admin Profile

Administrators have their own account information separate from normal youth members.

### Admin Features

- View Profile
- Update Profile
- Change Password
- View Last Login
- Account Security
- Activity History

---

# ⚙️ Dynamic System Settings

One of the main features of the project is the use of database-driven system information.

Instead of manually writing information such as the system name on every PHP page, the information is stored in the database.

For example:

```php
<?= setting_html('system_name') ?>
```

This allows the administrator to change information from the Settings page.

---

## 🖥️ General System Settings

Administrators can manage:

- System Name
- System Short Name
- System Description
- System Logo
- Favicon

Changing these settings can update different areas of the website automatically.

---

## 🏢 Barangay Information

The administrator can manage:

- Barangay Name
- Barangay Address
- Municipality
- Province
- Official Name
- Official Position
- Official Email
- Official Contact Number

---

## 🌐 Social Media Information

The administrator can manage:

- Facebook Page Name
- Facebook URL
- Instagram URL
- Twitter/X URL
- Website URL

The website footer can retrieve these links directly from the database.

---

## 🎨 Landing Page Settings

The administrator can manage content such as:

- Hero Title
- Hero Subtitle
- About Title
- About Description
- Footer Description
- Footer Address
- Footer Email
- Footer Contact
- Copyright Information

---

## 📝 Registration Settings

Administrators can control:

- Enable/Disable Registration
- Require Terms and Conditions
- Registration availability

---

## 🔔 Notification Settings

Administrators can control notifications for:

- New Events
- Application Approval
- Application Decline
- Event Updates
- Event Cancellation
- Event Reminders
- Team Assignment
- Badge Achievements
- Announcements

---

## 🔧 Maintenance Mode

The system can include:

- Maintenance Mode ON/OFF
- Custom Maintenance Message

This allows administrators to temporarily restrict normal system access while maintenance is being performed.

---

# 🗄️ Database Structure

The system uses **MySQL / MariaDB** as its primary database.

### Main Tables

| Table | Purpose |
|---|---|
| `users` | Stores registered youth information |
| `admins` | Stores administrator accounts |
| `system_settings` | Stores dynamic website settings |
| `events` | Stores event information |
| `event_categories` | Stores event categories |
| `event_applications` | Stores event applications |
| `notifications` | Stores user notifications |
| `attendance` | Stores event attendance |
| `teams` | Stores event teams |
| `team_members` | Stores users assigned to teams |
| `badges` | Stores available achievement badges |
| `user_badges` | Stores badges earned by users |
| `email_logs` | Stores email activity/history |
| `user_activity_logs` | Stores important account/system activities |

Additional tables can be added as the project grows.

---

# 🔗 Database Relationships

The major system relationships follow this structure:

```text
USERS
  │
  ├──────────── EVENT APPLICATIONS ─────────── EVENTS
  │                                              │
  │                                              ├── EVENT CATEGORIES
  │                                              │
  │                                              ├── TEAMS
  │                                              │     │
  │                                              │     └── TEAM MEMBERS
  │                                              │
  │                                              └── ATTENDANCE
  │
  ├──────────── NOTIFICATIONS
  │
  ├──────────── USER BADGES ───────────── BADGES
  │
  └──────────── ACTIVITY LOGS
```

---

# 🔄 Complete User Journey

```mermaid
flowchart TD
    A[Create Account] --> B[Login]
    B --> C[Browse Events]
    C --> D[View Event Details]
    D --> E[Apply to Join]
    E --> F[Pending Application]
    F --> G{Admin Decision}
    G -->|Approved| H[Approved Participant]
    G -->|Declined| I[Declined]
    H --> J[Attend Event]
    J --> K[Attendance Recorded]
    K --> L[Badge Check]
    L --> M[Achievement Earned]
    M --> N[View Participation History]
```

---

# 🛡️ Complete Administrator Journey

```mermaid
flowchart TD
    A[Admin Login] --> B[Dashboard]
    B --> C[Create Event]
    C --> D[Publish Event]
    D --> E[Users Receive Notification]
    E --> F[Users Apply]
    F --> G[Review Applications]
    G --> H[Approve or Decline]
    H --> I[Manage Participants]
    I --> J{Team Event?}
    J -->|Yes| K[Create and Manage Teams]
    J -->|No| L[Prepare Event]
    K --> L
    L --> M[Generate Attendance List]
    M --> N[Conduct Event]
    N --> O[Record Attendance]
    O --> P[Award Eligible Badges]
    P --> Q[Generate Reports]
```

---

# 🏆 Badge Workflow

```mermaid
flowchart LR
    A[Approved User] --> B[Attends Event]
    B --> C[Admin Marks Present]
    C --> D[Save Attendance]
    D --> E[Check Badge Requirements]
    E --> F{Qualified?}
    F -->|Yes| G[Award Badge]
    F -->|No| H[Continue Progress]
    G --> I[Create Notification]
    I --> J[Show Badge on Profile]
```

---

# 📅 Event Lifecycle

```text
Event Created
      ↓
Event Published
      ↓
Registration Open
      ↓
Users Apply
      ↓
Applications Reviewed
      ↓
Registration Closed
      ↓
Participants Finalized
      ↓
Teams Created if Required
      ↓
Event Conducted
      ↓
Attendance Recorded
      ↓
Badges Awarded
      ↓
Event Completed
      ↓
Reports Available
```

---

# 🛠️ Technologies Used

<div align="center">

| Technology | Purpose |
|---|---|
| 🐘 **PHP** | Backend development and server-side processing |
| 🐬 **MySQL / MariaDB** | Database management |
| 🎨 **CSS3** | User interface and responsive design |
| ⚡ **JavaScript** | Client-side interaction and validation |
| 🧱 **HTML5** | Website structure |
| 🖥️ **XAMPP** | Local development server |
| ✉️ **Email / PHPMailer** | Email notifications where configured |
| 🎞️ **Lottie Web** | Loading animations where used |

</div>

---

# 🔐 Security Features

The system uses several security practices:

- BCrypt password hashing
- Prepared SQL statements
- PHP sessions
- Input validation
- Email validation
- Contact number validation
- Duplicate account checking
- Failed login attempt handling
- Separate Admin and User authentication
- Account status checking
- Restricted administrator pages

---

# 📱 Responsive User Interface

The Youth Member interface is designed with a mobile-friendly navigation style.

```text
┌───────────────────────────────┐
│                               │
│          PAGE CONTENT         │
│                               │
│                               │
├───────────────────────────────┤
│  🏠      📅      🔔      👤   │
│ Home   Events  Notify  Profile│
└───────────────────────────────┘
```

The interface is designed to remain understandable on both desktop and mobile screens.

---

# 📂 Example Project Structure

```text
Youth Event Registration System/
│
├── CSS/
│   ├── Admin/
│   └── Users/
│
├── Database/
│   └── db_connection.php
│
├── JS/
│
├── json/
│
├── public/
│   ├── MYER_Logo.png
│   ├── VectorCharacter.png
│   └── VideoAnimation.webm
│
├── src/
│   ├── Admin/
│   ├── Users/
│   ├── system_settings.php
│   └── badge_helper.php
│
├── footer.php
├── index.php
└── README.md
```

> The exact folder structure may differ depending on the current version of the project.

---

# 🚀 Getting Started

## Requirements

Before running the project, install:

- XAMPP or another PHP/MySQL local server
- PHP 8+
- MySQL / MariaDB
- Modern web browser
- Git, if cloning through Git

---

## 📥 Installation

### 1. Clone the Repository

```bash
git clone YOUR_REPOSITORY_URL
```

### 2. Move the Project

For XAMPP, place the project inside:

```text
C:\xampp\htdocs\
```

Example:

```text
C:\xampp\htdocs\Youth Event Registration System\
```

### 3. Start XAMPP

Start:

```text
Apache
MySQL
```

### 4. Create the Database

Open phpMyAdmin and create/import the database used by the project.

Example database name:

```text
milagroso_event_youth_db
```

### 5. Configure Database Connection

Example:

```php
<?php

$host = 'localhost';
$username = 'root';
$password = '';
$database = 'milagroso_event_youth_db';

$conn = new mysqli($host, $username, $password, $database, 3306);

if ($conn->connect_error) {
    die("Connection Failed: " . $conn->connect_error);
}

?>
```

### 6. Open the System

Open the project through your local server.

Example:

```text
localhost/Youth Event Registration System/
```

---

# 🧪 Example Event Workflow

### 🏀 Milagroso Youth Basketball Tournament 2026

```text
Maximum Participants: 40
Participation: Individual Registration
Final Teams: 4
Members Per Team: 10
```

### Process

```text
40 Youth Apply
      ↓
Admin Reviews Applications
      ↓
40 Approved Participants
      ↓
Registration Closes
      ↓
Admin Opens Manage Teams
      ↓
Creates 4 Teams
      ↓
Assigns 10 Members Per Team
      ↓
Selects Team Leaders
      ↓
Event Takes Place
      ↓
Attendance Recorded
      ↓
Eligible Badges Awarded
```

---

# 💡 Why This System?

Traditional youth event registration can involve paper forms, manual participant lists, separate attendance sheets, and scattered communication.

The Milagroso Youth Event Registration System combines these processes into one platform:

```text
👤 Youth Registration
        +
📅 Event Management
        +
📋 Applications
        +
👥 Team Organization
        +
📝 Attendance
        +
🔔 Notifications
        +
✉️ Email Communication
        +
🏆 Achievements
        +
📊 Reports
        =
🌟 Milagroso Youth Event Registration System
```

---

# 🔮 Possible Future Improvements

The system can continue growing with features such as:

- 📱 QR Code Event Check-In
- 📜 Digital Certificates
- 📅 Personal Event Calendar
- ⭐ Event Ratings and Feedback
- 🖼️ Event Gallery
- 📊 More Analytics
- 🔔 Scheduled Event Reminders
- 🏆 More Achievement Badges
- 📱 Progressive Web App support
- 🔎 Personalized Event Recommendations

---

# 🤝 System Purpose

> The goal of the Milagroso Youth Event Registration System is not only to simplify event registration, but also to provide an organized platform where youth members can discover opportunities, participate in community activities, track their involvement, and stay connected with their community.

---

# 👨‍💻 Developer

<div align="center">

### Developed by

## Joel Saludes

**BS Information Technology**

<br>

![Made with PHP](https://img.shields.io/badge/Made%20with-PHP-777BB4?style=flat-square&logo=php&logoColor=white)
![Database](https://img.shields.io/badge/Database-MySQL-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Built with Love](https://img.shields.io/badge/Built%20for-Youth%20Community-orange?style=flat-square)

</div>

---

# 📌 Project Status

<div align="center">

![Development](https://img.shields.io/badge/Development-Active-success?style=for-the-badge)
![Version](https://img.shields.io/badge/Version-1.0-blue?style=for-the-badge)
![Year](https://img.shields.io/badge/Year-2026-orange?style=for-the-badge)

### 🌟 Milagroso Youth Event Registration System

**Connecting Youth • Managing Events • Building Participation**

</div>
