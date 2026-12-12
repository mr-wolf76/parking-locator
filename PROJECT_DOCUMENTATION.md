# Parking Information and Locator System (Kathmandu)
## Technical Documentation & Presentation Defense Reference

---

## 1. Executive Summary & Problem Analysis

### 1.1 Project Title
**Web-Based Parking Information and Locator System for Facilities Near Selected Destinations in Kathmandu**

### 1.2 Problem Context & Domain Rationale
Urban congestion in the Kathmandu Valley is heavily aggravated by cruising traffic—drivers circulating in search of off-street parking in dense commercial and heritage zones such as New Road, Thamel, Durbar Marg, Baneshwor, Sundhara, and Koteshwor. 

Traditional parking infrastructure in the valley suffers from:
1. **Information Asymmetry**: Motorists cannot determine whether a facility has vacant spaces before arriving.
2. **Lack of Rate Transparency**: Tariffs, fee structures, and vehicle classifications (two-wheeler vs. four-wheeler) vary widely across private, municipal, and commercial lots.
3. **Manual Gate Bottlenecks**: Many lots rely on hand-written slips without timestamped auditing, leading to revenue leakage, ticket disputes, and exit delays.

### 1.3 System Objectives
- Provide a centralized, geospatial directory of verified parking lots across Kathmandu.
- Implement proximity-based facility discovery using the Haversine great-circle formula and interactive OpenStreetMap/Leaflet mapping.
- Supply gate barrier operators with a touch-optimized terminal for automated timestamped check-in, ticket generation, stay duration calculation, and automated fee assessment.
- Ensure strict database integrity so space counters decrement and increment atomically upon vehicle entry and exit.
- Provide municipal administrators with oversight tools for facility auditing, gate operator credential management, and citizen incident reporting.

---

## 2. System Architecture & Technical Specifications

### 2.1 Architectural Pattern
The application is architected around a decoupled **3-Tier Web Architecture**:

```
+--------------------------------------------------------------------------+
|                            PRESENTATION TIER                             |
|  - HTML5 Semantic Structure                                              |
|  - Bootstrap 5.3 Responsive Grid & UI Components                         |
|  - Leaflet.js 1.9.4 Geospatial Mapping Engine with OpenStreetMap Tiles   |
|  - Asynchronous AJAX Polling for Live Space Monitoring                   |
+------------------------------------+-------------------------------------+
                                     | HTTPS / JSON / Form-Data
+------------------------------------v-------------------------------------+
|                         APPLICATION / LOGIC TIER                         |
|  - Native PHP 8.2 Engine (High-Throughput, Low-Latency Execution)         |
|  - Router & Dispatcher (`router.php`)                                    |
|  - Geospatial Engine & Fee Calculator (`includes/functions.php`)         |
|  - Cryptographic Auth & RBAC Middleware (`includes/auth.php`)            |
+------------------------------------+-------------------------------------+
                                     | PDO Parameterized Connections
+------------------------------------v-------------------------------------+
|                            DATA / STORAGE TIER                           |
|  - SQLite 3 Relational Database Engine (`parking_locator.sqlite`)        |
|  - Foreign Key Referential Integrity (ON DELETE CASCADE)                 |
|  - Optional Seamless Switching to MySQL/MariaDB via PDO Abstraction      |
+--------------------------------------------------------------------------+
```

### 2.2 Technical Component Breakdown
| Layer | Component | Technical Justification |
| :--- | :--- | :--- |
| **Backend Runtime** | PHP 8.2 (CLI / FastCGI) | Zero framework startup overhead, sub-millisecond execution times, native PDO database drivers, and universal deployment compatibility. |
| **Database Engine** | SQLite 3 / MySQL PDO | Zero-configuration file-based storage with full ACID transaction guarantees, write-ahead logging, and portable single-file backups. |
| **Geospatial Mapping** | Leaflet.js 1.9.4 + OpenStreetMap | Open-source, vendor-independent map engine avoiding proprietary API quotas, usage billing, and vendor lock-in. |
| **Styling & Presentation** | Bootstrap 5.3 & Tailwind CSS | Responsive mobile-first CSS architecture ensuring compatibility across operator smartphones, barrier tablets, and desktop workstations. |
| **Typography** | Plus Jakarta Sans & JetBrains Mono | Monospace rendering for license plates and ticket serial numbers ensures zero ambiguity for gate attendants. |

---

## 3. Database Schema & Data Dictionary

The relational schema consists of 6 tables with relational constraints and cascade rules:

```
 [admins]                 [parking_facilities] <--------- [parking_reports]
                            ^              ^
                            |              |
                [facility_operators]    [parking_space_logs]
                            ^
                            |
                    [parked_vehicles]
```

### 3.1 Table: `parking_facilities`
Stores spatial coordinates, capacity quotas, operational schedules, and rates.
- `id` (INTEGER, Primary Key, Auto Increment)
- `name` (TEXT, NOT NULL): Official facility name.
- `address` (TEXT, NOT NULL): Physical road/street address.
- `area` (TEXT, NOT NULL): Kathmandu locality/zone index.
- `latitude` (REAL, NOT NULL): WGS84 GPS Latitude in decimal degrees (e.g. `27.71490000`).
- `longitude` (REAL, NOT NULL): WGS84 GPS Longitude in decimal degrees (e.g. `85.31220000`).
- `payment_type` (TEXT, NOT NULL): `'paid'` or `'free'`.
- `parking_fee` (TEXT): Tariff schedule (e.g. `Rs. 50/hr (Car), Rs. 25/hr (Bike)`).
- `vehicle_type` (TEXT, NOT NULL): `'car'`, `'motorcycle'`, or `'both'`.
- `total_capacity` (INTEGER, NOT NULL): Physical vehicle capacity.
- `available_spaces` (INTEGER, NOT NULL): Total unoccupied slots.
- `capacity_bike` (INTEGER): Allocated bays for two-wheelers.
- `available_bike` (INTEGER): Available bays for two-wheelers.
- `capacity_car` (INTEGER): Allocated bays for four-wheelers.
- `available_car` (INTEGER): Available bays for four-wheelers.
- `opening_time` (TEXT): Daily operational opening time (`HH:MM:SS`).
- `closing_time` (TEXT): Daily operational closing time (`HH:MM:SS`).
- `contact` (TEXT): Facility manager contact number.
- `description` (TEXT): Amenities (CCTV, Covered, EV Charging, Security Guard).
- `image` (TEXT): Filename of facility photo in `/uploads/parking/`.
- `status` (TEXT, NOT NULL): `'active'` or `'inactive'`.
- `last_verified` (TEXT): Audit date by administrative team.
- `last_spaces_update` (TEXT): Timestamp of most recent barrier transaction.

### 3.2 Table: `facility_operators`
Stores gate barrier operator accounts assigned to specific facilities.
- `id` (INTEGER, Primary Key, Auto Increment)
- `facility_id` (INTEGER, Foreign Key -> `parking_facilities.id` ON DELETE CASCADE)
- `username` (TEXT, UNIQUE, NOT NULL): Login identifier (e.g. `op_chhaya`).
- `password` (TEXT, NOT NULL): Cryptographic Bcrypt hash.
- `operator_name` (TEXT, NOT NULL): Attendant name.
- `gate_name` (TEXT, NOT NULL): Barrier gate designation (e.g. `Main Gate Barrier #1`).
- `contact_number` (TEXT): Attendant mobile contact.
- `status` (TEXT, NOT NULL): Account status (`active` / `inactive`).
- `created_at` (TEXT): Timestamp of account creation.

### 3.3 Table: `parked_vehicles`
Maintains the transactional lifecycle of parked vehicles from barrier entry to exit.
- `id` (INTEGER, Primary Key, Auto Increment)
- `facility_id` (INTEGER, Foreign Key -> `parking_facilities.id` ON DELETE CASCADE)
- `ticket_number` (TEXT, UNIQUE, NOT NULL): Format `TKT-YYYYMMDD-XXXX`.
- `vehicle_type` (TEXT, NOT NULL): `'car'` or `'bike'`.
- `plate_number` (TEXT, NOT NULL): Vehicle registration identifier.
- `driver_phone` (TEXT): Driver contact for SMS notifications.
- `entry_time` (TEXT, NOT NULL): Check-in timestamp.
- `exit_time` (TEXT): Checkout timestamp (NULL while currently parked).
- `status` (TEXT, NOT NULL): `'parked'` or `'exited'`.
- `operator_id` (INTEGER, Foreign Key -> `facility_operators.id`): Attendant who checked in vehicle.
- `fee_charged` (REAL): Billed amount in NPR.

### 3.4 Table: `parking_space_logs`
Immutable audit log of all capacity state transitions.
- `id` (INTEGER, Primary Key, Auto Increment)
- `facility_id` (INTEGER, Foreign Key -> `parking_facilities.id` ON DELETE CASCADE)
- `action_type` (TEXT): `'entry'`, `'exit'`, `'manual_adjustment'`.
- `vehicle_type` (TEXT): `'car'`, `'bike'`, `'both'`.
- `change_amount` (INTEGER): Increment (`+1`) or decrement (`-1`).
- `available_before` (INTEGER): Slot count prior to transition.
- `available_after` (INTEGER): Slot count following transition.
- `note` (TEXT): Ticket reference or operational note.
- `created_at` (TEXT): Timestamp.

### 3.5 Table: `parking_reports`
Citizen reports regarding capacity inaccuracies, tariff disputes, or closures.
- `id` (INTEGER, Primary Key, Auto Increment)
- `parking_id` (INTEGER, Foreign Key -> `parking_facilities.id` ON DELETE CASCADE)
- `issue_type` (TEXT): Classification of report.
- `message` (TEXT): Detailed description.
- `reporter_contact` (TEXT): Optional contact information.
- `status` (TEXT): `'pending'`, `'investigating'`, `'resolved'`, `'dismissed'`.
- `created_at` (TEXT): Timestamp.

### 3.6 Table: `admins`
System administrator credentials.
- `id` (INTEGER, Primary Key, Auto Increment)
- `username` (TEXT, UNIQUE, NOT NULL)
- `password` (TEXT, NOT NULL): Bcrypt hash.
- `created_at` (TEXT): Timestamp.

---

## 4. Algorithms & Mathematical Models

### 4.1 Proximity Calculation (Haversine Formula)
To compute the true surface distance between a user's target destination and candidate parking lots on Earth's ellipsoidal surface, the system executes the spherical **Haversine Formula**:

$$a = \sin^2\left(\frac{\Delta\phi}{2}\right) + \cos(\phi_1)\cos(\phi_2)\sin^2\left(\frac{\Delta\lambda}{2}\right)$$
$$c = 2 \cdot \operatorname{atan2}\left(\sqrt{a}, \sqrt{1 - a}\right)$$
$$d = R \cdot c$$

Where:
- $\phi_1, \lambda_1$ = User destination latitude and longitude in radians.
- $\phi_2, \lambda_2$ = Facility coordinates in radians.
- $\Delta\phi = \phi_2 - \phi_1$, $\Delta\lambda = \lambda_2 - \lambda_1$.
- $R = 6371\text{ km}$ (Earth's volumetric mean radius).
- $d$ = Great-circle distance in kilometers.

This calculation runs in native code in `includes/functions.php` and filters/sorts facilities in $O(N \log N)$ time, avoiding external third-party routing API overhead.

### 4.2 Dynamic Fee Assessment Logic
Upon vehicle checkout, the system evaluates duration and applies tiered pricing:
1. $T_{\text{elapsed}} = T_{\text{exit}} - T_{\text{entry}}$ in seconds.
2. $\text{Grace Period}: \text{If } T_{\text{elapsed}} \le 900\text{ seconds (15 minutes)}, \text{Fee} = 0$.
3. $\text{Billable Hours} = \max\left(1, \left\lceil \frac{T_{\text{elapsed}}}{3600} \right\rceil\right)$.
4. Standard hourly base rates:
   - Four-Wheeler (Car): $\text{Rs. } 50 \times \text{Billable Hours}$
   - Two-Wheeler (Motorcycle/Scooter): $\text{Rs. } 25 \times \text{Billable Hours}$
   - Or parsed facility-specific override rates.

### 4.3 Atomic Space Management
To ensure data consistency during concurrent barrier operations, updates are guarded against underflow:
```sql
UPDATE parking_facilities 
SET available_car = CASE WHEN available_car > 0 THEN available_car - 1 ELSE 0 END,
    available_spaces = CASE WHEN available_spaces > 0 THEN available_spaces - 1 ELSE 0 END,
    last_spaces_update = CURRENT_TIMESTAMP
WHERE id = :facility_id;
```

---

## 5. Security & Data Protection Architecture

1. **Cryptographic Password Storage**: Passwords are never stored in plaintext. They are hashed using PHP's native `password_hash()` implementing the **Bcrypt** algorithm ($2^{10}$ key expansion rounds). Authentication uses constant-time `password_verify()` to eliminate timing attack vectors.
2. **SQL Injection Neutralization**: Complete parameterization of all database access via **PDO Prepared Statements**. No dynamic SQL string concatenation is permitted.
3. **Cross-Site Scripting (XSS) Mitigation**: All user-supplied data rendered within HTML contexts passes through `htmlspecialchars($string, ENT_QUOTES, 'UTF-8')`.
4. **Role-Based Access Control (RBAC)**:
   - **Public Users**: Read-only access to active facilities, live space counters, and ticket status verification; write access limited to report submissions.
   - **Gate Operators**: Session strictly scoped to their assigned `facility_id` and gate terminal. Cannot modify facility configurations or view other facilities' financial collections.
   - **Administrators**: Cryptographically verified session tokens with full CRUD capabilities over facilities, operators, and reports.
5. **Geographic Coordinate Validation**: Coordinate inputs are validated against boundary constraints ($27.0^\circ \le \text{Latitude} \le 28.0^\circ$ and $85.0^\circ \le \text{Longitude} \le 86.0^\circ$) to reject malformed or invalid geographic data.

---

## 6. Functional Module Walkthrough

### 6.1 Public Discovery Module (`/`, `/find-parking.php`, `/areas.php`)
- **Interactive Geospatial Map**: Renders facilities using color-coded Leaflet markers based on capacity thresholds (Green: $> 10$ spaces; Orange: $1 - 10$ spaces; Red: $0$ spaces).
- **Proximity Filter**: Calculates distance from chosen destination (e.g. *Thamel*, *New Road*, *Sundhara*) or GPS current position.
- **Detailed Facility Modal**: Displays rates, opening/closing hours, vehicle categories accepted, verified dates, manager contact phone, and external Google Maps directions link.

### 6.2 Gate Operator Terminal (`/operator/index.php`, `/operator/login.php`)
- **Rapid Entry Logging**: Attendant inputs plate number and vehicle category. System confirms capacity, deducts 1 slot, and prints a standardized ticket with entry timestamp.
- **Exit & Settlement**: Attendant enters or scans ticket number. System computes duration, displays billed amount, marks ticket as `exited`, and increments available slot counter immediately.
- **Shift Summary**: Summarizes vehicles parked, vehicles exited, and total cash collected during the active shift.

### 6.3 Central Administrator Portal (`/admin/*`)
- **Dashboard (`admin/index.php`)**: Macro metrics—total facilities, monitored spaces, occupancy rate, open citizen reports.
- **Facility Provisioning (`admin/add-parking.php`, `admin/edit-parking.php`)**: Full CRUD over facility metadata, vehicle category quotas, and image uploads. Includes integrated gate operator provisioning.
- **Operator Management (`admin/operators.php`)**: Global directory of all gate attendants across Kathmandu with credential management and barrier gate assignments.
- **Live Space Monitor (`admin/live-spaces.php`)**: Real-time overview of current slot occupancies across all Kathmandu facilities with rapid override capabilities.
- **Reports Management (`admin/reports.php`)**: Review and resolve crowdsourced reports from motorists.

---

## 7. Technical Defense & Architecture Justification (Q&A)

### Q1: Why is this system built using native PHP and SQLite/MySQL PDO rather than an external web framework?
**Technical Justification:**
1. **Minimal Latency & Memory Footprint**: Native PHP executes with virtually zero framework bootstrap latency, allowing fast page generation on lightweight cloud instances or on-premise municipal hardware.
2. **Zero Vendor & Package Lock-In**: Eliminates heavy dependency trees (e.g., hundreds of `node_modules` or vendor packages), reducing exposure to supply-chain vulnerabilities and deployment friction.
3. **Database Portability**: The database access layer uses PDO (PHP Data Objects). The application operates natively on SQLite for zero-configuration, single-file deployments, while maintaining 100% architectural compatibility with enterprise MySQL or MariaDB clusters simply by adjusting connection parameters in `config/database.php`.

### Q2: How does the system compute distances without incurring Google Maps API billing costs?
**Technical Justification:**
The system uses the spherical **Haversine Formula** calculated entirely on the server side using the stored WGS84 decimal latitude and longitude coordinates. This eliminates external API subscription costs, prevents rate-limiting failures, and ensures privacy by avoiding third-party user tracking. Visual map rendering is handled client-side via **Leaflet.js** utilizing **OpenStreetMap** tile servers.

### Q3: How is real-time synchronization maintained between gate barrier transactions and public space availability?
**Technical Justification:**
Space state transitions are atomic database operations. When a gate operator registers an entry or exit, the change is committed directly to the `parking_facilities` table within a single transaction. The public client interfaces execute asynchronous background polling against `/live-spaces.php` at regular intervals, retrieving the updated capacity counts and dynamically repainting the status badges and map markers without requiring full page reloads.

### Q4: How does the relational design accommodate multi-gate commercial complexes?
**Technical Justification:**
The database establishes a **1-to-Many relationship** between `parking_facilities` and `facility_operators`. A large multi-level structure (e.g., *Chhaya Center*) can have multiple gate operator accounts assigned to different access gates (e.g., *East Barrier #1*, *West Ramp Gate*). Each operator logs in with their own terminal identity, but all transactions update the same parent facility's bay quotas.

### Q5: What architectural measures prevent data corruption during simultaneous vehicle entries?
**Technical Justification:**
All update statements enforce conditional constraints (`CASE WHEN available_spaces > 0 THEN available_spaces - 1 ELSE 0 END`). Furthermore, every change records a corresponding log entry in `parking_space_logs` with before-and-after states, providing an audit trail for reconciliation.

### Q6: What are the primary avenues for future system expansion?
**Technical Justification:**
1. **IoT Sensor & Barrier Automation**: Interfacing ultrasonic parking bay sensors via MQTT or Webhooks to automate slot decrementing without human attendant intervention.
2. **Automated License Plate Recognition (ANPR)**: Integrating RTSP IP camera streams with an edge inference model (e.g. YOLO/OpenCV) for frictionless barrier entry.
3. **Digital Payment Integration**: Connecting server-to-server payment confirmation callbacks with national payment switches (eSewa, Khalti, Fonepay) for cashless barrier checkout.

---

## 8. Future Roadmap & Upcoming System Features

The platform architecture is designed with modular extensibility. The following advanced features and subsystems represent the next phases of engineering evolution:

### 8.1 Automated Number Plate Recognition (ANPR / ALPR) Pipeline
- **Hardware Interface**: High-definition RTSP IP cameras deployed at facility entrance and exit lanes.
- **Computer Vision Pipeline**:
  - Vehicle presence detection via lightweight frame differencing / background subtraction.
  - Plate boundary extraction using a custom-trained **YOLOv8 / MobileNet-SSD** object detector fine-tuned on Nepali vehicle plates (standard Roman plates and embossed Devanagari formats).
  - Optical Character Recognition (OCR) via Tesseract OCR / PaddleOCR to parse province codes, lot numbers, and vehicle registration sequences (e.g. `BA 2 CHA 4821`).
- **Barrier Integration**:
  - Automatically query `parked_vehicles` against the recognized plate string.
  - If a slot is available, issue the digital ticket and send a TTL/GPIO pulse via an ESP32 or Raspberry Pi relay controller to trigger the pneumatic boom barrier arm, achieving ticketless check-in in under 1.5 seconds.

### 8.2 Real-Time IoT Bay-Level Sensing (Ultrasonic / Magnetic Grid)
- **Sensor Deployment**: Individual overhead ultrasonic distance sensors (HC-SR04 / JSN-SR04T) or geomagnetic wireless ground studs embedded in each parking bay.
- **Telemetry Protocol**: Low-power microcontrollers (ESP32 / ESP8266 or LoRaWAN nodes for multi-story outdoor lots) transmitting binary bay status (`0 = OCCUPIED`, `1 = VACANT`) via **MQTT (Message Queuing Telemetry Transport)** to an IoT broker (e.g. Eclipse Mosquitto).
- **Event-Driven Space Updates**: A PHP MQTT consumer daemon ingests incoming payloads and atomically updates bay indexes in the database, rendering precise bay-level navigation maps (e.g., indicating exactly which slot on Basement Level B2 is free).

### 8.3 Cashless Payment Gateway Integration (Fonepay, eSewa, Khalti)
- **Dynamic Checkout QR Generation**:
  - Upon vehicle exit, the operator terminal requests a transaction token from payment gateway merchant APIs (eSewa ePay, Khalti v2 API, or Fonepay Merchant Network).
  - A dynamic EMV-compliant QR code encoding the exact billed fee and ticket ID is displayed on the customer-facing booth screen.
- **Asynchronous Webhook Settlement**:
  - The payment switch notifies the system via a cryptographic HTTPS Webhook callback (`/api/payment-webhook.php`).
  - Upon HMAC SHA-256 signature verification, the ticket status changes to `'paid'`, the exit barrier lifts, and the space counter increments.

### 8.4 Predictive Space Availability via Time-Series Machine Learning
- **Data Ingestion**: Historical entry/exit timestamps from `parking_space_logs` combined with exogenous variables (day of week, precipitation, public holidays, festival seasons such as Dashain/Tihar in New Road and Indrajatra in Basantapur).
- **Model Architecture**: Train an autoregressive time-series model (e.g., Prophet, SARIMAX, or an LSTM/GRU neural network) on hourly occupancy rates.
- **Predictive Public Metric**: Expose probabilistic occupancy indicators to commuters:
  - *"Predicted to reach 95% capacity by 12:30 PM (Confidence: 89%)"*.
  - *"Estimated arrival time 1:15 PM: 14 bays expected vacant"*.

### 8.5 Advance Slot Reservation & Micro-Deposit System
- **Booking Engine**: Allow commuters to lock a parking bay for a guaranteed 30-to-45-minute arrival window before reaching congested commercial centers.
- **Hold-and-Release Logic**:
  - A temporary hold decrements the public available counter.
  - A non-refundable reservation micro-fee (e.g., Rs. 20) is held via wallet authorization.
  - If the motorist arrives within the grace period, the hold converts to an active parking ticket.
  - If the motorist fails to arrive within the window, the reservation expires, the slot is restored to the public pool, and a cancellation fee is deducted.

### 8.6 Electric Vehicle (EV) Charging Grid Synchronization
- **EV Bay Designation**: Granular classification of bays equipped with Level 2 AC (Type 2, 7.4 kW / 22 kW) or DC Fast Chargers (CCS2, 30 kW / 60 kW).
- **Open Charge Point Protocol (OCPP 1.6 / 2.0.1)**:
  - Establish bidirectional communication with smart EV supply equipment (EVSE).
  - Telemetry monitors power draw, state of charge (SoC), and charging completion.
- **Unified Billing**: Consolidated invoice detailing both parking dwell time and electricity consumption ($ \text{Total} = \text{Parking Fee} + [\text{kWh Consumed} \times \text{Rate/kWh}] $).

### 8.7 Smart City GIS Feeds & Variable Message Signs (VMS)
- **Municipal Roadside Display Feed**:
  - Export low-latency JSON and XML REST feeds formatted for outdoor LED Variable Message Signs (VMS) installed at key Kathmandu intersections (e.g., Maitighar Mandala, Tripureshwor, Keshar Mahal).
  - Overhead road displays show real-time numbers: `[NEW ROAD LOT: 12 SPACES]`, `[CHHAYA CENTER: FULL]`, diverting traffic prior to corridor bottlenecking.
- **Open Mobility API (GBFS / MDS Compatible)**:
  - Provide an authenticated API endpoint conforming to Open Data standards for seamless ingestion by ride-hailing services (Pathao, InDrive), delivery logistics fleets, and navigation platforms.

### 8.8 Offline-Resilient PWA with Thermal Ticket Printing
- **Service Worker & IndexedDB Caching**: Enable gate attendant terminals to operate seamlessly in subterranean basements with intermittent cellular connectivity, caching check-in events locally and synchronizing when the uplink reconnects.
- **Web Bluetooth Thermal Printing**: Direct pairing with portable ESC/POS handheld Bluetooth thermal receipt printers, enabling roving parking attendants to issue physical barcode slips curbside without bulky desktop computers.

