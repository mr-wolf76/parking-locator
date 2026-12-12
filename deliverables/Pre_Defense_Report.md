# A Web-Based Parking Information and Locator System for Facilities Near Selected Destinations in Kathmandu

**BY**  
**[Student 1 Full Name]**  
T.U. Registration No.: [Student 1 T.U. Registration No.]  
College Roll No.: [Student 1 College Roll No.]  

**[Student 2 Full Name]**  
T.U. Registration No.: [Student 2 T.U. Registration No.]  
College Roll No.: [Student 2 College Roll No.]  

**[Name of the Campus/College]**  

*A Project Report Submitted to*  
**Faculty of Management, Tribhuvan University**  
*in partial fulfillment of the requirements for the degree of*  
**Bachelor of Information Management (BIM)**  

Kathmandu, Nepal  
[Month, Year]

---

## STUDENT DECLARATION

*(On plain paper)*

This is to certify that we have completed the Project entitled **"A Web-Based Parking Information and Locator System for Facilities Near Selected Destinations in Kathmandu"** under the guidance of **"[Supervisor's Full Name]"** in partial fulfillment of the requirements for the degree of **Bachelor of Information Management** at Faculty of Management, Tribhuvan University. This is our original work and we have not submitted it earlier elsewhere.

Date: ________________________  

Signature: ________________________ &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Signature: ________________________  
Name: [Student 1 Full Name] &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Name: [Student 2 Full Name]  
T.U. Regd. No.: [Student 1 T.U. Reg. No.] &nbsp;&nbsp; T.U. Regd. No.: [Student 2 T.U. Reg. No.]  

---

## CERTIFICATE FROM THE SUPERVISOR

This is to certify that the project entitled **"A Web-Based Parking Information and Locator System for Facilities Near Selected Destinations in Kathmandu"** is an academic work done by **"[Student 1 Full Name]"** and **"[Student 2 Full Name]"** submitted in the partial fulfillment of the requirements for the degree of **Bachelor of Information Management** at Faculty of Management, Tribhuvan University under my guidance and supervision. To the best of my knowledge, the information presented by them in the project report has not been submitted earlier.

________________________________________  
Signature of the Supervisor  
Name: [Supervisor's Full Name]  
Designation: [Supervisor's Designation]  
Date: __________________________________  

---

## APPROVAL SHEET

This is to certify that the project titled **"A Web-Based Parking Information and Locator System for Facilities Near Selected Destinations in Kathmandu"** submitted by **[Student 1 Full Name]** and **[Student 2 Full Name]** has been examined and approved. In our opinion, it meets the required scope and quality standards for a project submitted in partial fulfillment of the requirements for the degree of Bachelor of Information Management (BIM).

**Approval Panel:**

| S.No. | Name | Designation | Signature |
| :---: | :--- | :--- | :--- |
| 1 | [Supervisor's Full Name] | Project Supervisor | |
| 2 | [Program Coordinator / Head Name] | Program Coordinator | |
| 3 | [Internal Examiner Name] | Internal Examiner | |
| 4 | [External Examiner Name] | External Examiner | |

Date of Defense: ________________________  
Department: [Department Name]  
Faculty: Faculty of Management, Tribhuvan University  

---

## ACKNOWLEDGEMENTS

We would like to express our sincere gratitude to our project supervisor, **[Supervisor's Full Name]**, for their constructive feedback, continuous guidance, and technical supervision throughout the requirement analysis, database design, and software implementation phases of this project.

We extend our heartfelt thanks to **[Program Coordinator / Head Name]**, Program Coordinator, and the faculty members of **[Department Name]**, **[Name of the Campus/College]**, for providing the academic environment, computing resources, and curriculum guidelines under the Tribhuvan University Bachelor of Information Management (BIM) **IT 352: Project** framework.

Finally, we are deeply grateful to our classmates, families, and peer reviewers whose encouragement and usability feedback helped refine the system into a practical urban mobility solution for Kathmandu Valley.

**[Student 1 Full Name]**  
**[Student 2 Full Name]**  
Bachelor of Information Management (BIM), 6th Semester  

---

## ABSTRACT

Urban commercial corridors in the Kathmandu Valley experience severe arterial congestion worsened by motorists cruising in search of off-street parking. In high-density localities such as New Road, Thamel, Durbar Marg, Putalisadak, and Baneshwor, existing parking operations suffer from three interrelated bottlenecks: information asymmetry regarding real-time slot availability, opaque and inconsistent hourly tariffs across vehicle categories, and manual handwritten paper gate slips that cause exit delays and accounting discrepancies.

To solve these issues, this project designs and implements a **Web-Based Parking Information and Locator System for Facilities Near Selected Destinations in Kathmandu**. Built on a three-tier web architecture powered by Apache, PHP 8, and a relational **MySQL (InnoDB)** database deployed on XAMPP, the platform unifies three distinct interfaces: a public destination-first discovery portal, a dedicated gate operator workstation, and a central administrative management dashboard. Motorists query nearby lots using 14 pre-indexed Kathmandu landmarks or facility keywords, with distances computed natively via the spherical **Haversine great-circle formula** and visualized on interactive **Leaflet.js / OpenStreetMap** layers without proprietary mapping API costs.

Gate attendants operate a touch-friendly terminal (`operator/index.php`) that verifies bay availability, prevents duplicate active plate entries, issues standardized serial tickets, computes elapsed parking durations and vehicle-specific fees, and records every state transition in an immutable audit log. Asynchronous polling against a JSON endpoint (`live-spaces.php`) synchronizes public vacancy counts in near real time. Verification testing confirms accurate Haversine ranking, strict capacity boundary protection, SQL injection mitigation via PDO prepared statements, and role-based session isolation.

**Keywords:** Parking Locator System, Kathmandu Valley, Haversine Formula, MySQL InnoDB, PHP PDO, Leaflet.js, Gate Operator Terminal, Urban Mobility.

---

## TABLE OF CONTENTS

- Title Page ........................................................................ i
- Student Declaration ............................................................... ii
- Certificate from the Supervisor ................................................... iii
- Approval Sheet .................................................................... iv
- Acknowledgements .................................................................. v
- Abstract .......................................................................... vi
- Table of Contents ................................................................. vii
- List of Figures ................................................................... viii
- List of Tables .................................................................... ix
- List of Abbreviations ............................................................. x
- **CHAPTER I: INTRODUCTION** ....................................................... 1
  - 1.1 Background of the Project ................................................... 1
  - 1.2 Problem Statement ........................................................... 2
  - 1.3 Objectives .................................................................. 2
  - 1.4 Review of Related Work and Literature ....................................... 3
  - 1.5 Development Methodology ..................................................... 4
  - 1.6 Scope and Limitations ....................................................... 5
  - 1.7 Report Organization ......................................................... 6
- **CHAPTER II: SYSTEM DEVELOPMENT PROCESS** ........................................ 7
  - 2.1 Analysis .................................................................... 7
    - 2.1.1 Requirement Analysis .................................................... 7
    - 2.1.2 Feasibility Study ....................................................... 8
    - 2.1.3 Structured and Object-Oriented Modeling ................................. 10
  - 2.2 Design ...................................................................... 14
    - 2.2.1 User Interface Design ................................................... 14
    - 2.2.2 Database Design and Data Dictionary ..................................... 16
  - 2.3 Implementation .............................................................. 20
    - 2.3.1 Tools and Technologies Used ............................................. 20
    - 2.3.2 Module Description and Core Algorithms .................................. 21
    - 2.3.3 Testing and Verification ................................................ 23
- **CHAPTER III: CONCLUSION AND RECOMMENDATION** .................................... 25
  - 3.1 Summary ..................................................................... 25
  - 3.2 Conclusion .................................................................. 25
  - 3.3 Recommendation and Future Enhancements ...................................... 26
- **REFERENCES** .................................................................... 27
- **APPENDICES** .................................................................... 28

---

## LIST OF FIGURES

- Figure 1.1: Four-Sprint Iterative Agile Development Lifecycle
- Figure 2.1: System Use Case Diagram
- Figure 2.2: Vehicle Check-In and Check-Out Activity Flow
- Figure 2.3: Context Diagram (DFD Level 0)
- Figure 2.4: DFD Level 1 — Functional Decomposition
- Figure 2.5: Three-Tier System Architecture
- Figure 2.6: Entity-Relationship (E-R) Diagram
- Figure 2.7: Spherical Geometry of Haversine Proximity Calculation

---

## LIST OF TABLES

- Table 1.1: Comparative Analysis with Existing Parking Solutions
- Table 2.1: Twelve-Week Project Schedule Gantt Matrix
- Table 2.2: Use Case Specification — Search Parking by Destination (UC-01)
- Table 2.3: Use Case Specification — Vehicle Check-In and Ticket Issuance (UC-02)
- Table 2.4: Data Dictionary — `parking_facilities`
- Table 2.5: Data Dictionary — `facility_operators`
- Table 2.6: Data Dictionary — `parked_vehicles`
- Table 2.7: Data Dictionary — `parking_space_logs`
- Table 2.8: Data Dictionary — `parking_reports`
- Table 2.9: Data Dictionary — `admins`
- Table 2.10: Development Tools and Technologies Justification
- Table 2.11: Unit, Integration, and Security Test Execution Matrix

---

## LIST OF ABBREVIATIONS

| Abbreviation | Full Form |
| :--- | :--- |
| ACID | Atomicity, Consistency, Isolation, Durability |
| AJAX | Asynchronous JavaScript and XML |
| ANPR | Automatic Number Plate Recognition |
| APA | American Psychological Association |
| API | Application Programming Interface |
| BIM | Bachelor of Information Management |
| CRUD | Create, Read, Update, Delete |
| CSS | Cascading Style Sheets |
| DDL | Data Definition Language |
| DFD | Data Flow Diagram |
| DoTM | Department of Transport Management |
| ERD | Entity-Relationship Diagram |
| FK | Foreign Key |
| GPS | Global Positioning System |
| HTML | HyperText Markup Language |
| HTTP | Hypertext Transfer Protocol |
| IoT | Internet of Things |
| JSON | JavaScript Object Notation |
| KMC | Kathmandu Metropolitan City |
| NPR | Nepalese Rupee |
| OSM | OpenStreetMap |
| PDO | PHP Data Objects |
| PK | Primary Key |
| RBAC | Role-Based Access Control |
| SQL | Structured Query Language |
| TU | Tribhuvan University |
| UI/UX | User Interface / User Experience |
| WGS84 | World Geodetic System 1984 |
| XAMPP | Cross-Platform Apache, MySQL, PHP, and Perl |
| XSS | Cross-Site Scripting |

---

# CHAPTER I: INTRODUCTION

## 1.1 Background of the Project

Rapid urbanization and rising private vehicle ownership across the Kathmandu Valley have placed severe strain on road capacity. As Nepal's administrative, commercial, and tourism hub, Kathmandu experiences high concentrations of motorcycles, scooters, and four-wheelers converging daily on narrow historic and business corridors—particularly New Road, Thamel, Durbar Marg, Putalisadak, New Baneshwor, Kalanki, Patan, and Maharajgunj. According to registration statistics published by the Department of Transport Management (2023), growth in registered two-wheelers and passenger cars in Bagmati Province has consistently outpaced off-street parking expansion.

A significant driver of slow-moving arterial traffic in these neighborhoods is "cruising for parking," wherein motorists circle crowded blocks without prior knowledge of which parking facilities are nearby, open, affordable, or currently vacant. Shoup (2006) observed that vehicles cruising for parking contribute disproportionately to urban congestion, wasted fuel, and elevated localized emissions. Meanwhile, existing commercial malls, underground basements, and municipal parking lots across Kathmandu operate in isolation. Commuters lack a centralized digital directory showing verified capacities, separate two-wheeler and four-wheeler bays, operating hours, and fee rates. At the same time, many local parking stands still depend on handwritten paper slips without timestamped digital records, producing exit queues and revenue leakage.

To resolve these challenges, this project implements a **Web-Based Parking Information and Locator System for Facilities Near Selected Destinations in Kathmandu**. Designed around a destination-first workflow—*"I know where I am going; show me verified parking nearby"*—the application links public motorists, gate barrier operators, and municipal administrators over an integrated web and **MySQL** relational database platform.

## 1.2 Problem Statement

Existing parking discovery and gate management practices across Kathmandu Valley exhibit four structural problems:

1. **Information Asymmetry and Unproductive Cruising**: Drivers heading toward destinations such as New Road or Thamel cannot verify before departure whether nearby lots have open motorcycle or car bays, leading to unnecessary street circling and lane obstruction.
2. **Lack of Tariff and Category Transparency**: Parking rates differ markedly across private basements, shopping complexes, and municipal stands (e.g., Rs. 20–30/hr for two-wheelers versus Rs. 30–60/hr for cars, alongside conditional free customer lots). Without transparent pre-trip data, motorists face unexpected charges or entry rejections due to vehicle-type restrictions.
3. **Manual Gate Slip Bottlenecks**: Handwritten paper receipts lack standardized serial identifiers, automated stay-duration computation, and real-time space synchronization. This creates entry/exit delays and makes shift revenue reconciliation error-prone.
4. **Fragmented Administrative Oversight**: Facility managers and municipal coordinators lack an aggregated, auditable view of bay utilization, operator activity logs, and crowdsourced public discrepancy reports.

## 1.3 Objectives

The overarching objective of this project is to design, implement, and validate a full-stack web application that simplifies destination-based parking discovery and digitizes barrier gate operations across Kathmandu Valley. The specific objectives are:

1. To implement a server-side geospatial proximity engine using the **Haversine great-circle formula** to rank verified parking facilities around 14 indexed Kathmandu landmarks and searchable localities.
2. To build an interactive, cost-free web mapping interface using **Leaflet.js** and **OpenStreetMap** displaying color-coded real-time vacancy markers, tariffs, hours, and external turn-by-turn navigation links.
3. To construct a role-scoped **Gate Operator Workstation** enabling attendants to record vehicle entries by plate number and vehicle category, issue serialized tickets, compute duration-based exit fees, and adjust bay counts cleanly.
4. To enforce referential integrity and real-time capacity consistency inside a normalized **MySQL (InnoDB)** database with immutable entry, exit, and manual adjustment audit logs (`parking_space_logs`).
5. To provide a **Central Administration Dashboard** for full facility CRUD management, gate operator credential provisioning, valley-wide live capacity monitoring, and citizen report moderation.

## 1.4 Review of Related Work and Literature

Academic and industry literature highlights both the traffic impact of cruising and the architectural trade-offs of parking guidance platforms. Shoup (2006) demonstrated that unpriced or opaque curb and off-street parking stimulates excessive search traffic, while Arnott and Inci (2006) established through equilibrium modeling that disseminating accurate vacancy information lowers search time and improves downtown traffic throughput.

Internationally, platforms such as Parkopedia and municipal smart-parking portals rely heavily on proprietary mapping APIs and capital-intensive hardware sensor networks (ground geomagnetic loops or overhead ultrasonic grids). In developing urban contexts like Kathmandu, however, hardware-heavy deployments have proven difficult to scale across independently operated mall basements and ward-managed stands. General-purpose navigation apps such as Google Maps index parking pins statically, yet they do not separate Kathmandu-specific two-wheeler versus four-wheeler bay quotas, parse local NPR hourly tariffs, or offer an integrated barrier check-in workstation.

*Table 1.1: Comparative Analysis with Existing Parking Solutions*

| Feature Dimension | Traditional Paper Lot | Google Maps / Static Pins | Hardware Sensor Pilots | Developed System |
| :--- | :--- | :--- | :--- | :--- |
| **Destination Proximity Ranking** | None | Proprietary routing API | Limited corridor | **Native Haversine Engine** |
| **Vehicle-Specific Bay Quotas** | Manual guess | No car/bike bay split | Usually cars only | **Dedicated Car & Bike Bays** |
| **Mapping Cost & Licensing** | N/A | Paid API key & quotas | Proprietary vendor | **Leaflet.js + OpenStreetMap** |
| **Gate Entry & Exit Billing** | Handwritten slips | None | Dedicated hardware POS | **Browser Gate Terminal** |
| **Immutable Audit Trail** | Paper register | None | Vendor cloud | **MySQL `parking_space_logs`** |
| **Crowdsourced Discrepancy Loop** | None | Unstructured reviews | None | **Moderated `parking_reports`** |

## 1.5 Development Methodology

This project follows an **Iterative Agile Development Model**, chosen because the platform serves three distinct user groups (motorists, gate operators, and administrators) whose workflows benefit from incremental validation and rapid UI refinement. Work was organized across four two-week development sprints:

- **Sprint 1 (MySQL Schema & Core Data Layer)**: Entity-relationship modeling, `database/parking_locator.sql` creation (`InnoDB`, `utf8mb4_unicode_ci`), seeding 15 verified Kathmandu parking facilities (1,460 total bays) and 15 gate operator accounts, and configuring PDO connectivity in `config/database.php`.
- **Sprint 2 (Geospatial Search & Public Interface)**: Implementation of `calculateDistance()`, `resolveDestinationCoordinates()`, and `getNearbyParking()` in `includes/functions.php`, paired with Bootstrap 5.3 UI templates and Leaflet.js/OSM map markers in `index.php`, `find-parking.php`, `areas.php`, and `parking-details.php`.
- **Sprint 3 (Gate Operator Terminal & Live API)**: Implementation of `operator/login.php`, `operator/index.php`, and `live-spaces.php` supporting authenticated vehicle check-in, serialized ticket generation, duration and fee calculation (`calculateParkingDurationAndFee()`), exit settlement, manual space calibration, and frontend asynchronous polling.
- **Sprint 4 (Admin Portal, Security & Verification)**: Development of `admin/index.php`, facility CRUD (`admin/parking.php`, `add-parking.php`, `edit-parking.php`, `delete-parking.php`), operator provisioning (`admin/operators.php`), live monitor (`admin/live-spaces.php`), report moderation (`admin/reports.php`), security hardening, and testing.

![Four-Sprint Iterative Agile Development Lifecycle](diagrams/fig1_1_agile_lifecycle.png)

*Figure 1.1: Four-Sprint Iterative Agile Development Lifecycle*

## 1.6 Scope and Limitations

### Scope
The application covers 14 major Kathmandu Valley destination landmarks and 15 active parking facilities across Thamel, New Road, Baneshwor, Putalisadak, Kalanki, Patan, Maharajgunj, and Basantapur/Kathmandu Durbar Square. It supports separate bay accounting for two-wheelers (`bike`) and four-wheelers (`car`), public search filtering by payment model and vehicle type, gate check-in/check-out ticket workflows, and administrative auditing on an Apache/PHP 8/MySQL XAMPP stack.

### Limitations
1. **Attendant-Driven Gate Updates**: Space counts update when gate operators record entries, exits, or manual calibrations; automated overhead cameras (ANPR) or physical bay sensors are not connected in this release.
2. **Cash-Recorded Settlement**: Computed parking fees are displayed and recorded in `parked_vehicles.fee_charged` upon exit rather than settled through live eSewa, Khalti, or Fonepay merchant webhooks.
3. **Geographic Focus**: Landmark coordinates and coordinate validation bounds are tailored specifically to the Kathmandu Valley corridor.

## 1.7 Report Organization

The remainder of this report is structured into two additional chapters and supporting appendices:
- **Chapter II: System Development Process** covers requirement engineering, feasibility evaluation, structured and object-oriented analysis models (Use Cases, Activity Flow, DFD Level 0 & Level 1), UI and MySQL database design with full data dictionaries, core algorithm implementation, and testing verification.
- **Chapter III: Conclusion and Recommendation** summarizes engineering achievements, evaluates alignment with BIM project objectives, and details practical future upgrades.
- **References and Appendices** list APA 7th citations alongside core MySQL DDL and PHP implementation excerpts.

---

# CHAPTER II: SYSTEM DEVELOPMENT PROCESS

## 2.1 Analysis

### 2.1.1 Requirement Analysis

#### 2.1.1.1 Functional Requirements
- **FR1 — Destination-Based Search and Landmark Resolution**: Users shall search parking by entering a Kathmandu locality, landmark, or facility name; the system resolves target coordinates via 14 indexed landmarks or active facility records.
- **FR2 — Proximity Ranking and Multi-Criteria Filtering**: The system shall compute great-circle surface distances from the destination and allow filtering by payment type (`all`, `free`, `paid`), vehicle type (`all`, `car`, `motorcycle`, `both`), and sort order (`nearest`, `farthest`, `fee_asc`, `fee_desc`).
- **FR3 — Interactive Geospatial Map & Live Vacancy Sync**: The platform shall plot facilities on Leaflet.js/OpenStreetMap with color-coded availability indicators and poll `live-spaces.php` asynchronously to keep space counts current.
- **FR4 — Citizen Issue Reporting**: Public visitors shall submit discrepancy reports (`report.php`) for fee changes, schedule updates, or closures linked to a specific `parking_id`.
- **FR5 — Role-Based Authentication**: Administrators (`admins`) and gate operators (`facility_operators`) shall authenticate via PHP sessions verified against Bcrypt hashes (`password_verify()`), with gate operators strictly scoped to their assigned `facility_id`.
- **FR6 — Vehicle Check-In and Duplicate Prevention**: Operators shall check in cars or bikes by registration plate, rejecting requests when category bays equal zero or when the plate is already `'parked'` in that facility, and generating a unique ticket identifier.
- **FR7 — Vehicle Check-Out and Fee Assessment**: Operators shall process vehicle exit by ticket number, plate number, or record ID; the system computes stay duration, assesses the fee, marks status `'exited'`, increments category and total availability, and writes an audit record.
- **FR8 — Administrative Management**: Administrators shall create, edit, verify, and delete facilities, manage gate operator credentials, calibrate space counts, and transition citizen reports across `pending`, `reviewed`, and `resolved`.

#### 2.1.1.2 Non-Functional Requirements
- **NFR1 — Performance**: Server-side Haversine evaluation and PDO queries over regional facilities shall execute within sub-50 ms response times on standard XAMPP hardware.
- **NFR2 — Data Consistency**: Bay availability updates shall clamp values between `0` and category capacity, backed by InnoDB foreign keys (`ON DELETE CASCADE`) and `parking_space_logs` records.
- **NFR3 — Security**: All SQL statements shall use parameterized PDO bindings; passwords shall use Bcrypt (`PASSWORD_DEFAULT`); HTML outputs shall be escaped via `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- **NFR4 — Usability & Responsiveness**: Public pages, the operator workstation, and admin dashboards shall adapt cleanly across smartphones, gate tablets, and desktops via Bootstrap 5.3.
- **NFR5 — Maintainability**: Database connectivity, helper algorithms, authentication middleware, and view portals shall remain cleanly modularized.

### 2.1.2 Feasibility Study

#### 2.1.2.1 Technical Feasibility
The system uses standard open-source technologies supported out of the box by XAMPP: Apache HTTP Server, PHP 8, and MySQL (InnoDB) accessed via native PHP Data Objects (PDO). Client-side mapping uses Leaflet.js 1.9.4 and OpenStreetMap tiles, eliminating Google Maps API key billing or quota bottlenecks. All required libraries are mature and lightweight, confirming high technical feasibility.

#### 2.1.2.2 Operational Feasibility
For motorists, the destination-first interface mirrors natural travel intent with zero registration barriers. For gate attendants, `operator/index.php` streamlines entry and exit into single-form interactions using large monospace plate inputs, live KPI counters, and modal checkout confirmation—requiring minimal training compared to paper registers.

#### 2.1.2.3 Economic Feasibility
Deploying the system imposes zero software licensing costs and requires no specialized roadside IoT loop sensors or proprietary handheld POS hardware. Commercial parking operators can run the terminal on existing booth PCs, laptops, or standard mobile browsers, making adoption economically viable for both municipal wards and private Kathmandu lots.

#### 2.1.2.4 Schedule Feasibility
Project execution was structured over a 12-week BIM semester schedule, verified through iterative sprint milestones.

*Table 2.1: Twelve-Week Project Schedule Gantt Matrix*

| Project Phase | Weeks 1–2 | Weeks 3–4 | Weeks 5–6 | Weeks 7–8 | Weeks 9–10 | Weeks 11–12 |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| Proposal & Problem Scoping | X | | | | | |
| Requirement Analysis & Modeling | | X | | | | |
| MySQL Schema & Seed Setup | | | X | | | |
| Geospatial Search & Leaflet Map | | | | X | | |
| Gate Operator Terminal & API | | | | | X | |
| Admin Module, Testing & Pre-Defense | | | | | | X |

### 2.1.3 Structured and Object-Oriented Modeling

#### 2.1.3.1 Use Case Model and Specifications
Three primary actors interact with the system: **Public Motorist**, **Gate Operator**, and **System Admin**.

![System Use Case Diagram](diagrams/fig2_1_use_case.png)

*Figure 2.1: System Use Case Diagram*

*Table 2.2: Use Case Specification — Search Parking by Destination (UC-01)*

| Attribute | Description |
| :--- | :--- |
| **Use Case ID** | UC-01 |
| **Name** | Search Parking by Destination |
| **Primary Actor** | Public Motorist |
| **Pre-Condition** | User accesses `index.php` or `find-parking.php` with active database connectivity. |
| **Main Flow** | 1. Motorist enters a destination (e.g., *Thamel* or *New Road*) and optional filters.<br>2. `resolveDestinationCoordinates()` resolves landmark or facility GPS coordinates.<br>3. `getNearbyParking()` runs `calculateDistance()` across active facilities and sorts results.<br>4. Page renders sorted facility cards and interactive Leaflet.js map pins. |
| **Post-Condition** | Nearest verified facilities and live car/bike availability counts are displayed. |

*Table 2.3: Use Case Specification — Vehicle Check-In and Ticket Issuance (UC-02)*

| Attribute | Description |
| :--- | :--- |
| **Use Case ID** | UC-02 |
| **Name** | Record Vehicle Check-In and Issue Ticket |
| **Primary Actor** | Gate Operator |
| **Pre-Condition** | Operator is authenticated and scoped to an active `facility_id`. |
| **Main Flow** | 1. Attendant selects vehicle type (`car` or `bike`) and enters registration plate.<br>2. `live-spaces.php` verifies session ownership and invokes `recordVehicleEntry()`.<br>3. System confirms category vacancy $> 0$ and checks for duplicate active plate.<br>4. System inserts `parked_vehicles` row, generates `TKT-XX-HEX-RR`, decrements bay count, and logs the event in `parking_space_logs`. |
| **Post-Condition** | Ticket is issued and updated live bay count is reflected across public monitors. |

#### 2.1.3.2 Activity Diagram

![Vehicle Check-In and Check-Out Activity Flow](diagrams/fig2_2_activity_flow.png)

*Figure 2.2: Vehicle Check-In and Check-Out Activity Flow*

#### 2.1.3.3 Data Flow Diagrams (DFD Level 0 and Level 1)

![Context Diagram (DFD Level 0)](diagrams/fig2_3_dfd_level0.png)

*Figure 2.3: Context Diagram (DFD Level 0)*

![DFD Level 1 — Functional Decomposition](diagrams/fig2_4_dfd_level1.png)

*Figure 2.4: DFD Level 1 — Functional Decomposition*

---

## 2.2 Design

### 2.2.1 User Interface Design

The user interface follows a decoupled **three-tier web architecture** separating browser presentation (`Bootstrap 5.3` + `Leaflet.js 1.9.4`), PHP 8 server logic, and XAMPP MySQL storage.

![Three-Tier System Architecture](diagrams/fig2_5_system_architecture.png)

*Figure 2.5: Three-Tier System Architecture*

The presentation tier comprises three cohesive portals styled with `Plus Jakarta Sans` typography and `JetBrains Mono` for license plates and ticket serials:
1. **Public Discovery Portal (`index.php`, `find-parking.php`, `areas.php`, `parking-details.php`, `report.php`, `about.php`)**: Features a clean hero search bar with popular destination chips, split map-and-list search results, color-coded capacity badges, full tariff/schedule details, Google Maps direction links, and a citizen issue submission form.
2. **Gate Operator Workstation (`operator/login.php`, `operator/index.php`)**: Displays four KPI cards (Total Available, Cars, Bikes, Currently Parked), a rapid check-in panel, an active parked vehicle dwell table with live plate search, a checkout fee modal, a recent facility log feed, and a manual bay calibration modal.
3. **Central Admin Portal (`admin/index.php`, `admin/parking.php`, `admin/add-parking.php`, `admin/edit-parking.php`, `admin/operators.php`, `admin/live-spaces.php`, `admin/reports.php`)**: Provides macro facility metrics, pending report alerts, facility CRUD forms with integrated operator account creation, and global live capacity oversight.

### 2.2.2 Database Design and Data Dictionary

#### 2.2.2.1 Entity-Relationship (E-R) Diagram
The MySQL database (`parking_locator`, `InnoDB`, `utf8mb4_unicode_ci`) consists of six tables linked via indexed foreign keys with `ON DELETE CASCADE` referential actions.

![Entity-Relationship (E-R) Diagram](diagrams/fig2_6_er_diagram.png)

*Figure 2.6: Entity-Relationship (E-R) Diagram*

#### 2.2.2.2 Relational Data Dictionaries

*Table 2.4: Data Dictionary — `parking_facilities`*

| Column Name | MySQL Data Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `int(11)` | `PRIMARY KEY, AUTO_INCREMENT` | Unique facility identifier |
| `name` | `varchar(150)` | `NOT NULL` | Registered parking facility name |
| `address` | `varchar(255)` | `NOT NULL` | Street / corridor address |
| `area` | `varchar(100)` | `NOT NULL, KEY idx_area` | Kathmandu locality index |
| `latitude` | `decimal(10,8)` | `NOT NULL` | WGS84 GPS latitude |
| `longitude` | `decimal(11,8)` | `NOT NULL` | WGS84 GPS longitude |
| `payment_type` | `enum('free','paid')` | `NOT NULL, DEFAULT 'paid'` | Pricing category |
| `parking_fee` | `varchar(100)` | `DEFAULT NULL` | Tariff text (e.g., `Rs. 50/hr (Car), Rs. 25/hr (Bike)`) |
| `vehicle_type` | `enum('car','motorcycle','both')` | `NOT NULL, DEFAULT 'both'` | Supported vehicle classes |
| `total_capacity` | `int(11)` | `NOT NULL, DEFAULT 50` | Combined physical bay capacity |
| `available_spaces` | `int(11)` | `NOT NULL, DEFAULT 20` | Combined currently vacant slots |
| `capacity_bike` | `int(11)` | `NOT NULL, DEFAULT 30` | Two-wheeler bay allocation |
| `available_bike` | `int(11)` | `NOT NULL, DEFAULT 12` | Available two-wheeler bays |
| `capacity_car` | `int(11)` | `NOT NULL, DEFAULT 20` | Four-wheeler bay allocation |
| `available_car` | `int(11)` | `NOT NULL, DEFAULT 8` | Available four-wheeler bays |
| `opening_time` | `time` | `DEFAULT '07:00:00'` | Daily opening schedule |
| `closing_time` | `time` | `DEFAULT '21:00:00'` | Daily closing schedule |
| `contact` | `varchar(50)` | `DEFAULT NULL` | Facility phone contact |
| `description` | `text` | `DEFAULT NULL` | Amenities and operational notes |
| `image` | `varchar(255)` | `DEFAULT NULL` | Facility image filename |
| `status` | `enum('active','inactive')` | `NOT NULL, DEFAULT 'active'` | Operational visibility flag |
| `last_verified` | `date` | `NOT NULL` | Last admin verification date |
| `last_spaces_update` | `datetime` | `DEFAULT NULL` | Timestamp of last gate event |
| `created_at` | `datetime` | `DEFAULT CURRENT_TIMESTAMP` | Creation timestamp |
| `updated_at` | `datetime` | `DEFAULT NULL` | Last edit timestamp |

*Table 2.5: Data Dictionary — `facility_operators`*

| Column Name | MySQL Data Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `int(11)` | `PRIMARY KEY, AUTO_INCREMENT` | Unique operator identifier |
| `facility_id` | `int(11)` | `NOT NULL, FK -> parking_facilities(id) ON DELETE CASCADE` | Assigned facility |
| `username` | `varchar(60)` | `NOT NULL, UNIQUE KEY` | Operator login handle |
| `password` | `varchar(255)` | `NOT NULL` | Bcrypt password hash |
| `operator_name` | `varchar(100)` | `NOT NULL` | Gate attendant full name |
| `gate_name` | `varchar(100)` | `NOT NULL, DEFAULT 'Main Gate'` | Assigned barrier gate label |
| `contact_number` | `varchar(30)` | `DEFAULT NULL` | Attendant phone number |
| `status` | `enum('active','inactive')` | `NOT NULL, DEFAULT 'active'` | Account status |
| `created_at` | `datetime` | `DEFAULT CURRENT_TIMESTAMP` | Account creation timestamp |

*Table 2.6: Data Dictionary — `parked_vehicles`*

| Column Name | MySQL Data Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `int(11)` | `PRIMARY KEY, AUTO_INCREMENT` | Unique parking transaction ID |
| `facility_id` | `int(11)` | `NOT NULL, FK -> parking_facilities(id) ON DELETE CASCADE` | Facility where vehicle parked |
| `ticket_number` | `varchar(50)` | `NOT NULL` | Serial ticket (`TKT-XX-HEX-RR`) |
| `vehicle_type` | `enum('car','bike')` | `NOT NULL, DEFAULT 'car'` | Vehicle classification |
| `plate_number` | `varchar(50)` | `NOT NULL, KEY` | Uppercase registration plate |
| `driver_phone` | `varchar(30)` | `DEFAULT NULL` | Optional motorist contact |
| `entry_time` | `datetime` | `DEFAULT CURRENT_TIMESTAMP` | Check-in timestamp |
| `exit_time` | `datetime` | `DEFAULT NULL` | Checkout timestamp |
| `status` | `enum('parked','exited')` | `NOT NULL, DEFAULT 'parked'` | Current dwell state |
| `operator_id` | `int(11)` | `DEFAULT NULL` | Recording operator reference |
| `fee_charged` | `decimal(8,2)` | `DEFAULT NULL` | Collected fee in NPR |
| `created_at` | `datetime` | `DEFAULT CURRENT_TIMESTAMP` | Row creation timestamp |

*Table 2.7: Data Dictionary — `parking_space_logs`*

| Column Name | MySQL Data Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `int(11)` | `PRIMARY KEY, AUTO_INCREMENT` | Audit log sequence ID |
| `facility_id` | `int(11)` | `NOT NULL, FK -> parking_facilities(id) ON DELETE CASCADE` | Target facility |
| `action_type` | `enum('entry','exit','manual_set')` | `NOT NULL` | Transition event type |
| `vehicle_type` | `enum('car','bike','both')` | `NOT NULL, DEFAULT 'both'` | Affected bay class |
| `change_amount` | `int(11)` | `NOT NULL, DEFAULT 1` | Net slot delta (`-1`, `+1`, `0`) |
| `available_before` | `int(11)` | `NOT NULL` | Available total prior to change |
| `available_after` | `int(11)` | `NOT NULL` | Available total after change |
| `note` | `varchar(255)` | `DEFAULT NULL` | Plate, ticket, or calibration note |
| `created_at` | `datetime` | `DEFAULT CURRENT_TIMESTAMP` | Event timestamp |

*Table 2.8: Data Dictionary — `parking_reports`*

| Column Name | MySQL Data Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `int(11)` | `PRIMARY KEY, AUTO_INCREMENT` | Report record identifier |
| `parking_id` | `int(11)` | `NOT NULL, FK -> parking_facilities(id) ON DELETE CASCADE` | Reported facility |
| `issue_type` | `varchar(100)` | `NOT NULL` | Discrepancy category |
| `message` | `text` | `NOT NULL` | Detailed user report |
| `reporter_contact` | `varchar(100)` | `DEFAULT NULL` | Optional email/phone |
| `status` | `enum('pending','reviewed','resolved')` | `NOT NULL, DEFAULT 'pending'` | Admin moderation state |
| `created_at` | `datetime` | `DEFAULT CURRENT_TIMESTAMP` | Submission timestamp |

*Table 2.9: Data Dictionary — `admins`*

| Column Name | MySQL Data Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `int(11)` | `PRIMARY KEY, AUTO_INCREMENT` | Administrator ID |
| `username` | `varchar(50)` | `NOT NULL, UNIQUE KEY` | Admin login username |
| `password` | `varchar(255)` | `NOT NULL` | Bcrypt password hash |
| `created_at` | `datetime` | `DEFAULT CURRENT_TIMESTAMP` | Creation timestamp |

---

## 2.3 Implementation

### 2.3.1 Tools and Technologies Used

*Table 2.10: Development Tools and Technologies Justification*

| Component | Technology | Engineering Justification |
| :--- | :--- | :--- |
| **Local Server Distribution** | XAMPP (Apache 2.4 + MySQL + PHP 8) | Standardized, zero-cost local WAMP/LAMP defense environment with phpMyAdmin support. |
| **Server-Side Language** | PHP 8 | Fast request lifecycle, built-in session state, native `password_hash()` Bcrypt support, and clean templating. |
| **Database Engine & Driver** | MySQL (InnoDB) via PHP PDO | ACID transactions, `ON DELETE CASCADE` foreign keys, `utf8mb4_unicode_ci` multilingual support, and prepared statements. |
| **Frontend Styling** | Bootstrap 5.3 & Bootstrap Icons | Consistent responsive grid, accessible modals, and uniform styling across public, gate, and admin portals. |
| **Geospatial Visualization** | Leaflet.js 1.9.4 + OpenStreetMap | Open-source slippy maps with custom color markers and zero API subscription fees (Sinnott, 1984; Leaflet, 2024). |

### 2.3.2 Module Description and Core Algorithms

#### 2.3.2.1 Spherical Haversine Proximity Calculation
Located in `includes/functions.php` (`calculateDistance()`), proximity ranking computes exact surface distance between a resolved destination $(\phi_1, \lambda_1)$ and each active facility $(\phi_2, \lambda_2)$ using Earth's mean radius $R = 6,371,000\text{ m}$ (Sinnott, 1984):

$$a = \sin^2\left(\frac{\Delta\phi}{2}\right) + \cos(\phi_1)\cos(\phi_2)\sin^2\left(\frac{\Delta\lambda}{2}\right)$$

$$c = 2 \cdot \operatorname{atan2}\left(\sqrt{a}, \sqrt{1 - a}\right), \qquad d = R \cdot c$$

Distances under $1,000\text{ m}$ display as `X m away`, while greater distances display in kilometers (`X.X km away`), sorted natively via `usort()` in $O(N \log N)$ time.

![Spherical Geometry of Haversine Proximity Calculation](diagrams/fig2_7_haversine_geometry.png)

*Figure 2.7: Spherical Geometry of Haversine Proximity Calculation*

#### 2.3.2.2 Fee Assessment, Capacity Controls, and Security
1. **Dynamic Fee Engine (`calculateParkingDurationAndFee`)**: Free facilities (`payment_type === 'free'`) return `NPR 0`. Paid facilities extract vehicle-specific hourly rates from `parking_fee` using regular expressions (falling back to `Rs. 40/hr` for cars and `Rs. 25/hr` for bikes), compute elapsed minutes via `ceil((exitTs - entryTs) / 60)`, and assess `max(1, ceil(minutes / 60)) * ratePerHour` so every confirmed entry bills at least one hourly block.
2. **Entry/Exit Integrity (`recordVehicleEntry`, `recordVehicleExit`)**: Prior to check-in, the function rejects zero-capacity categories and checks `parked_vehicles` for an already `'parked'` matching plate at that facility. Valid entries generate `TKT-<2-DIGIT_ID>-<HEX_TIME>-<2-DIGIT_RAND>`, clamp counters (`max(0, ...)` on entry; `min(cap, ...)` on exit), update `last_spaces_update = NOW()`, and insert an audit trail into `parking_space_logs`.
3. **Security Controls**: Passwords are hashed using Bcrypt (`password_hash(..., PASSWORD_DEFAULT)`), verified in constant time (`password_verify()`), SQL queries use PDO prepared statements, output strings pass through `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`, and `live-spaces.php` enforces server-side facility ownership so operators cannot modify other lots.

### 2.3.3 Testing and Verification

Unit, integration, and security tests were executed against the XAMPP MySQL database (`parking_locator`) and PHP 8 runtime.

*Table 2.11: Unit, Integration, and Security Test Execution Matrix*

| Test ID | Test Case | Input / Scenario | Expected Result | Status |
| :--- | :--- | :--- | :--- | :---: |
| **TC-01** | Haversine Proximity Accuracy | New Road `(27.7025, 85.3120)` to Thamel `(27.7154, 85.3123)` | Distance $\approx 1.43\text{ km}$; facilities sorted nearest-first | **PASS** |
| **TC-02** | Zero-Capacity Barrier Guard | Check in vehicle when `available_car = 0` or `available_bike = 0` | Entry rejected with shortage message; count stays `0` | **PASS** |
| **TC-03** | Duplicate Plate Prevention | Check in plate `BA 02 CHA 4492` already `'parked'` at Lot 3 | Entry blocked with existing ticket reference | **PASS** |
| **TC-04** | Check-In & Space Decrement | Valid car check-in at Dharahara (`id = 3`) | Ticket issued; `available_car` & `available_spaces` drop by 1; log written | **PASS** |
| **TC-05** | Exit Billing & Space Restore | Checkout after 125 mins at `Rs. 50/hr` facility | Duration `2h 5m`; fee `max(1, ceil(125/60)) × 50 = NPR 150`; bay increments `+1` | **PASS** |
| **TC-06** | Free Facility Fee Rule | Checkout vehicle at Baneshwor Complex (`payment_type = 'free'`) | `is_free = true`, billed fee `NPR 0` | **PASS** |
| **TC-07** | SQL Injection Neutralization | Submit `' OR 1=1; --` in login or plate search | PDO prepared bindings treat input literally; unauthorized access blocked | **PASS** |
| **TC-08** | Cross-Facility RBAC Isolation | Operator from Facility 1 posts checkout for Facility 3 vehicle | HTTP `403 Forbidden`; operation aborted | **PASS** |

---

# CHAPTER III: CONCLUSION AND RECOMMENDATION

## 3.1 Summary

The **Web-Based Parking Information and Locator System for Facilities Near Selected Destinations in Kathmandu** successfully unifies destination-driven public parking discovery, real-time gate barrier operations, and centralized administrative governance on a reliable Apache, PHP 8, and MySQL (InnoDB) XAMPP stack. The application replaces fragmented manual slips and guesswork with verifiable Haversine proximity sorting, interactive Leaflet.js / OpenStreetMap visualization, category-separated car and motorcycle bay tracking, and automated stay-duration billing.

## 3.2 Conclusion

Evaluated against the Tribhuvan University BIM **IT 352: Project** objectives, the system delivers a complete, functional, and economically practical urban mobility solution tailored to Kathmandu Valley's commercial corridors. By providing transparent vacancy and rate data prior to arrival and structuring gate attendant workflows around serialized tickets and immutable MySQL space logs, the project reduces cruising friction for motorists while establishing accountable digital record-keeping for lot operators and administrators. The implementation, schema design, and test suite satisfy all pre-defense criteria and position the team cleanly for final defense.

## 3.3 Recommendation and Future Enhancements

To evolve this academic pre-defense system into a citywide production deployment, the following enhancements are recommended:

1. **Automated Number Plate Recognition (ANPR)**: Integrate RTSP gate cameras with an edge computer vision pipeline (e.g., YOLOv8 + OCR) to detect Roman and embossed Nepali plates automatically and trigger barrier arms without manual typing.
2. **Digital Wallet Payment Gateways**: Integrate **eSewa**, **Khalti**, and **Fonepay** dynamic QR APIs with webhook verification so drivers can settle exit fees cashlessly before reaching the barrier.
3. **IoT Ultrasonic / Geomagnetic Bay Sensors**: Deploy ESP32 or LoRaWAN bay sensors publishing occupancy telemetry over MQTT to track exact basement bay availability automatically.
4. **Predictive Occupancy & Advance Booking**: Leverage historical `parking_space_logs` timestamps to forecast peak-hour fullness and enable short-window bay reservations.

---

# REFERENCES

- Arnott, R., & Inci, E. (2006). An integrated model of downtown parking and traffic congestion. *Journal of Urban Economics*, 60(3), 418–442. https://doi.org/10.1016/j.jue.2006.04.004
- Department of Transport Management. (2023). *Annual vehicle registration statistics report: Bagmati zone*. Government of Nepal, Ministry of Physical Infrastructure and Transport.
- Leaflet. (2024). *Leaflet: An open-source JavaScript library for mobile-friendly interactive maps* (Version 1.9.4) [Computer software]. https://leafletjs.com/
- OpenStreetMap Contributors. (2024). *OpenStreetMap geographic datasets: Kathmandu Valley*. OpenStreetMap Foundation. https://www.openstreetmap.org/
- Oracle Corporation. (2024). *MySQL 8.0 reference manual: The InnoDB storage engine*. https://dev.mysql.com/doc/refman/8.0/en/
- PHP Documentation Group. (2024). *PHP manual: PHP Data Objects (PDO) and password hashing*. The PHP Group. https://www.php.net/manual/en/
- Shoup, D. C. (2006). Cruising for parking. *Transport Policy*, 13(6), 479–486. https://doi.org/10.1016/j.tranpol.2006.05.005
- Sinnott, R. W. (1984). Virtues of the Haversine. *Sky and Telescope*, 68(2), 159.
- Tribhuvan University. (2025). *IT 352: Project guidelines (BIM 6th semester)*. Faculty of Management, Office of the Dean.

---

# APPENDICES

## Appendix A: Core MySQL Schema (`database/parking_locator.sql`)

```sql
CREATE DATABASE IF NOT EXISTS `parking_locator`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `parking_locator`;

CREATE TABLE IF NOT EXISTS `parking_facilities` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `address` varchar(255) NOT NULL,
  `area` varchar(100) NOT NULL,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `payment_type` enum('free','paid') NOT NULL DEFAULT 'paid',
  `parking_fee` varchar(100) DEFAULT NULL,
  `vehicle_type` enum('car','motorcycle','both') NOT NULL DEFAULT 'both',
  `total_capacity` int(11) NOT NULL DEFAULT 50,
  `available_spaces` int(11) NOT NULL DEFAULT 20,
  `capacity_bike` int(11) NOT NULL DEFAULT 30,
  `available_bike` int(11) NOT NULL DEFAULT 12,
  `capacity_car` int(11) NOT NULL DEFAULT 20,
  `available_car` int(11) NOT NULL DEFAULT 8,
  `opening_time` time DEFAULT '07:00:00',
  `closing_time` time DEFAULT '21:00:00',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `last_verified` date NOT NULL,
  `last_spaces_update` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `parked_vehicles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `facility_id` int(11) NOT NULL,
  `ticket_number` varchar(50) NOT NULL,
  `vehicle_type` enum('car','bike') NOT NULL DEFAULT 'car',
  `plate_number` varchar(50) NOT NULL,
  `entry_time` datetime DEFAULT CURRENT_TIMESTAMP,
  `exit_time` datetime DEFAULT NULL,
  `status` enum('parked','exited') NOT NULL DEFAULT 'parked',
  `operator_id` int(11) DEFAULT NULL,
  `fee_charged` decimal(8,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_parked_facility`
    FOREIGN KEY (`facility_id`) REFERENCES `parking_facilities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

## Appendix B: Core PHP Haversine & Fee Functions (`includes/functions.php`)

```php
function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371000;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon / 2) * sin($dLon / 2);

    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    $meters = $earthRadius * $c;

    return [
        'meters' => round($meters),
        'formatted' => ($meters < 1000) ? round($meters) . ' m away' : round($meters / 1000, 1) . ' km away'
    ];
}
```

## Appendix C: XAMPP Defense Setup Checklist

1. Install **XAMPP** (Apache 2.4+, MySQL/MariaDB, PHP 8.x) and place project folder inside `htdocs`.
2. Start **Apache** and **MySQL** in XAMPP Control Panel (`127.0.0.1:3306`).
3. Open `http://localhost/phpmyadmin/`, create database `parking_locator` (`utf8mb4_unicode_ci`), and import `database/parking_locator.sql`.
4. Verify credentials in `config/database.php` (`host=127.0.0.1`, `dbname=parking_locator`, `user=root`, `pass=''`).
5. Browse public portal (`/`), Gate Operator Login (`/operator/login.php`), and Admin Login (`/admin/login.php`).
