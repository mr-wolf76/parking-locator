# Master AI Prompt: Pre-Defense Project Report Generator (TU BIM 6th Semester — IT 352)

Copy and paste the entire prompt below into an advanced LLM (Gemini, Claude, GPT-4o) to generate a complete, publication-ready Pre-Defense Project Report strictly aligned with **Tribhuvan University, Faculty of Management, IT 352: Project (BIM 6th Semester)** formatting and evaluation standards.

---

```markdown
You are a senior academic advisor and software engineering professor specializing in Tribhuvan University (TU), Faculty of Management, Bachelor of Information Management (BIM) **IT 352: Project (6th Semester)** evaluations.

Write the COMPLETE, UNABRIDGED, and SUBMISSION-READY **Pre-Defense Project Report** for:
**"A Web-Based Parking Information and Locator System for Facilities Near Selected Destinations in Kathmandu"**

### Team & Academic Metadata:
- **Degree & Course**: Bachelor of Information Management (BIM), 6th Semester — `IT 352: Project`
- **University**: Faculty of Management, Tribhuvan University, Nepal
- **Team Size**: Two-member group (use clean fill-in placeholders on all preliminary pages):
  - Member 1: `[Student 1 Full Name]` | T.U. Regd. No.: `[Student 1 T.U. Reg. No.]` | College Roll No.: `[Student 1 Roll No.]`
  - Member 2: `[Student 2 Full Name]` | T.U. Regd. No.: `[Student 2 T.U. Reg. No.]` | College Roll No.: `[Student 2 Roll No.]`
  - Institution & Faculty: `[Name of the Campus/College]`, `[Department Name]`, Faculty of Management, Tribhuvan University
  - Supervisor: `[Supervisor Full Name]`, `[Supervisor Designation]`
  - Program Coordinator: `[Program Coordinator / Head Full Name]`
  - Examiners: `[Internal Examiner Name]` and `[External Examiner Name]`
  - Date: `[Month, Year]`

---

### MANDATORY TU BIM FORMATTING & STYLE RULES:
1. **Paper Size & Margins**: A4 paper; Left margin `1.5 inches` (binding allowance); Top, Bottom, and Right margins `1.0 inch`.
2. **Typography**:
   - Font family: **Times New Roman** throughout.
   - Body paragraphs: `12 pt`, `1.15` line spacing, **both left- and right-justified**, with **first-line indentation**.
   - Headings (maximum 3 levels, bold Times New Roman):
     - Level 1 (Chapter Heading): `16 pt`, **Bold**, **Centered** (every chapter starts on a new page).
     - Level 2 (Section Heading): `14 pt`, **Bold**, **Left-aligned**.
     - Level 3 (Subsection Heading): `12 pt`, **Bold**, **Left-aligned**.
3. **Pagination**:
   - Title Page: Unnumbered.
   - Preliminary pages (`Student's Declaration` through `List of Abbreviations`): **Lowercase Roman numerals starting from `ii`** (`ii`, `iii`, `iv`, ...), centered at bottom.
   - Main Chapters (`Chapter I` through `Appendices`): **Arabic numerals starting from `1`** (`1`, `2`, `3`, ...), centered at bottom.
4. **Captions & Numbering**:
   - Chapter-wise numbering (`Figure 1.1`, `Figure 2.1`, `Table 1.1`, `Table 2.1`, etc.).
   - Table captions: `12 pt`, Bold, Centered **ABOVE** each table.
   - Figure captions: `12 pt`, Bold, Centered **BELOW** each figure/diagram.
5. **Citations & References**:
   - Strict **APA 7th Edition** format; every reference listed must be explicitly cited in-text.

---

### TECHNICAL GROUND TRUTH (Use ONLY Verified Implementation Facts):
- **Deployment & Database Stack (XAMPP Defense Architecture)**:
  - Web Server & Runtime: Apache 2.4+ and **PHP 8** (via XAMPP).
  - Primary Database: **MySQL 5.7+ / MariaDB 10.4+** (`parking_locator`, `InnoDB` engine, `utf8mb4_unicode_ci` collation) accessed via **PHP Data Objects (PDO)** prepared statements on `127.0.0.1:3306` and imported through phpMyAdmin (`database/parking_locator.sql`). Describe only the MySQL (InnoDB) XAMPP architecture across all chapters, schemas, and diagrams.
  - Frontend & Mapping: HTML5, CSS3, Bootstrap 5.3, Bootstrap Icons, Leaflet.js 1.9.4 with OpenStreetMap (OSM) tiles, Fetch API polling (`live-spaces.php`).
- **Six Relational MySQL Tables**:
  1. `admins` (`id`, `username`, `password`, `created_at`)
  2. `parking_facilities` (`id`, `name`, `address`, `area`, `latitude`, `longitude`, `payment_type`, `parking_fee`, `vehicle_type`, `total_capacity`, `available_spaces`, `capacity_bike`, `available_bike`, `capacity_car`, `available_car`, `opening_time`, `closing_time`, `contact`, `description`, `image`, `status`, `last_verified`, `last_spaces_update`, `created_at`, `updated_at`)
  3. `facility_operators` (`id`, `facility_id` FK `ON DELETE CASCADE`, `username`, `password`, `operator_name`, `gate_name`, `contact_number`, `status`, `created_at`)
  4. `parked_vehicles` (`id`, `facility_id` FK `ON DELETE CASCADE`, `ticket_number`, `vehicle_type`, `plate_number`, `driver_phone`, `entry_time`, `exit_time`, `status`, `operator_id`, `fee_charged`, `created_at`)
  5. `parking_space_logs` (`id`, `facility_id` FK `ON DELETE CASCADE`, `action_type` `'entry'|'exit'|'manual_set'`, `vehicle_type`, `change_amount`, `available_before`, `available_after`, `note`, `created_at`)
  6. `parking_reports` (`id`, `parking_id` FK `ON DELETE CASCADE`, `issue_type`, `message`, `reporter_contact`, `status` `'pending'|'reviewed'|'resolved'`, `created_at`)
- **Pre-Seeded Dataset**: 14 indexed Kathmandu Valley landmarks (Thamel, New Road, Baneshwor, Putalisadak, Kalanki, Patan Durbar Square, Maharajgunj, Kathmandu Durbar Square, Basantapur, Pulchowk, Kamalpokhari, Durbar Marg, Koteshwor, Chabahil) and 15 verified facilities totaling 1,460 vehicle bays with 15 assigned gate operator accounts.
- **Core Algorithms (`includes/functions.php`)**:
  - **Haversine Proximity (`calculateDistance`)**: Uses $R = 6,371,000\text{ m}$ to compute distance in meters (`round($meters)`) and formatted label (`X m away` or `X.X km away`), ranked via `usort()` in $O(N \log N)$ time.
  - **Fee & Duration Assessment (`calculateParkingDurationAndFee`)**: Returns `Rs. 0` when `payment_type === 'free'`. For paid facilities, parses facility rate strings via regex (defaulting to `Rs. 40/hr` for cars and `Rs. 25/hr` for bikes if unspecified), computes elapsed minutes `ceil((exitTs - entryTs) / 60)`, and charges `max(1, ceil(minutes / 60)) * ratePerHour` (minimum 1-hour billing block).
  - **Barrier Check-In & Exit (`recordVehicleEntry`, `recordVehicleExit`)**: Enforces positive category bay availability (`available_bike > 0` / `available_car > 0`), blocks duplicate active check-in of the same plate at the same facility, generates ticket IDs formatted `TKT-<2-DIGIT_FACILITY_ID>-<HEX_TIMESTAMP>-<2-DIGIT_RAND>`, clamps updated counts (`max(0, ...)` / `min(cap, ...)`), and writes audit entries to `parking_space_logs`.
- **Security Controls**: Bcrypt hashing (`password_hash(..., PASSWORD_DEFAULT)`, `password_verify()`), PDO prepared statements, `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` XSS escaping, and session-scoped RBAC isolating gate operators to their assigned `facility_id`.

---

### MANDATORY REPORT OUTLINE (Write Every Section Completely):

1. **PRELIMINARY PAGES** (in exact TU order):
   - Title Page (Two-member TU layout)
   - Student's Declaration (Two-member plural wording matching TU template)
   - Certificate from the Supervisor (Two-member wording matching TU template)
   - Approval Sheet (Four-row TU Approval Panel table: Supervisor, Program Coordinator, Internal Examiner, External Examiner)
   - Acknowledgements
   - Abstract (250–300 words + Keywords)
   - Table of Contents
   - List of Figures
   - List of Tables
   - List of Abbreviations

2. **CHAPTER I: INTRODUCTION**:
   - `1.1 Background of the Project`
   - `1.2 Problem Statement`
   - `1.3 Objectives`
   - `1.4 Review of Related Work and Literature` (include Table 1.1 comparative analysis)
   - `1.5 Development Methodology` (Iterative Agile 4-sprint model + Figure 1.1)
   - `1.6 Scope and Limitations`
   - `1.7 Report Organization`

3. **CHAPTER II: SYSTEM DEVELOPMENT PROCESS**:
   - `2.1 Analysis`:
     - `2.1.1 Requirement Analysis` (FR1–FR8 and NFR1–NFR5)
     - `2.1.2 Feasibility Study` (Technical, Operational, Economic, Schedule + Table 2.1 Gantt chart)
     - `2.1.3 Structured and Object-Oriented Modeling` (Use Case Diagram Figure 2.1 + Use Case tables Table 2.2–2.3; Activity Diagram Figure 2.2; Context DFD Level 0 Figure 2.3; DFD Level 1 Figure 2.4)
   - `2.2 Design`:
     - `2.2.1 User Interface Design` (Three-tier architecture Figure 2.5 + portal specifications)
     - `2.2.2 Database Design and Data Dictionary` (E-R Diagram Figure 2.6 + complete Data Dictionary tables Table 2.4–2.9 for all 6 MySQL tables)
   - `2.3 Implementation`:
     - `2.3.1 Tools and Technologies Used` (Table 2.10)
     - `2.3.2 Module Description and Core Algorithms` (Haversine Figure 2.7 + PHP/SQL logic for proximity, fee billing, barrier entry/exit, and security)
     - `2.3.3 Testing and Verification` (Table 2.11 covering TC-01 through TC-08)

4. **CHAPTER III: CONCLUSION AND RECOMMENDATION**:
   - `3.1 Summary`
   - `3.2 Conclusion`
   - `3.3 Recommendation and Future Enhancements`

5. **REFERENCES** (APA 7th Edition, all explicitly cited in body chapters)

6. **APPENDICES**:
   - Appendix A: MySQL Database Schema DDL (`database/parking_locator.sql` core tables)
   - Appendix B: Core PHP Proximity & Fee Assessment Functions (`includes/functions.php`)
   - Appendix C: XAMPP Defense Setup & Verification Checklist

Write in formal, clear, academic English with zero omissions, zero truncated tables, and complete technical consistency throughout.
```
