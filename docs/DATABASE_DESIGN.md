# CreativeKit 3A — Comprehensive Database Design & Architecture Specification

> **Database System:** MySQL 8.0+ / MariaDB 10.5+  
> **Storage Engine:** `InnoDB` (ACID Compliant)  
> **Character Set / Collation:** `utf8mb4` / `utf8mb4_unicode_ci`  
> **Active Implementation Script:** [`database/creativekit3a.sql`](../database/creativekit3a.sql)  
> **Database Name:** `creativekit3a_db`

---

## Table of Contents
1. [Active Production Database ERD (Live System)](#1-active-production-database-erd-live-system)
2. [Relationship & Cardinality Matrix](#2-relationship--cardinality-matrix)
3. [Active System DDL Queries (CREATE TABLE)](#3-active-system-ddl-queries-create-table)
4. [Data Dictionary & Table Specifications](#4-data-dictionary--table-specifications)
5. [Production SQL Query Patterns (JOINs, Aggregates, CRUD)](#5-production-sql-query-patterns-joins-aggregates-crud)
6. [Enterprise Extended Architecture (Purchasing, Inventory, MIS)](#6-enterprise-extended-architecture-purchasing-inventory-mis)
7. [Enterprise Stored Procedures & Analytic Views](#7-enterprise-stored-procedures--analytic-views)

---

## 1. Active Production Database ERD (Live System)

This diagram represents the **9 interrelated production tables** actively queried and updated by the PHP backend (`config/db.php`, `config/settings.php`, `category-page.php`, `product/car-charger-adapters.php`, `admin/super-admin.php`, etc.), with **every Primary Key (`id`), Foreign Key (`*_id`), and key identifier described directly in the diagram**.

```mermaid
erDiagram
    ORGANIZATIONS ||--o{ USERS : "employs / groups (organization_id)"
    ORGANIZATIONS ||--o{ QUOTE_REQUESTS : "submits (organization_id)"

    USERS ||--o{ PRODUCTS : "creates (created_by)"
    USERS ||--o{ QUOTE_REQUESTS : "assigned_to"
    USERS ||--o{ ACTIVITY_LOG : "performed_by (user_id)"
    USERS ||--o{ SYSTEM_SETTINGS : "updates (updated_by)"

    CATEGORIES ||--o{ CATEGORIES : "parent_of (parent_id self-ref)"
    CATEGORIES ||--o{ PRODUCTS : "categorizes (category_id)"

    PRODUCTS ||--|{ PRODUCT_VARIANTS : "defines (product_id)"
    PRODUCTS ||--o{ QUOTE_REQUESTS : "target_product (product_id)"
    PRODUCTS ||--o{ HERO_BANNERS : "features (product_id)"

    ORGANIZATIONS {
        int id PK "Primary Key: Unique company ID; 1=CreativeKit3A internal, 2+=client firms; suspended orgs block login"
        string name UK "VARCHAR(150) UNIQUE company name"
        enum type "internal or client"
        string contact_email "VARCHAR(255) NULL primary company contact"
        enum status "active or suspended"
        string notes "VARCHAR(255) NULL super-admin notes"
        datetime created_at "DATETIME record creation timestamp"
        datetime updated_at "DATETIME last edit timestamp"
    }

    USERS {
        int id PK "Primary Key: Unique user ID; referenced by products, quote_requests, activity_log & system_settings"
        int organization_id FK "Foreign Key -> organizations.id: Links user to company; NULL for standalone customers"
        string first_name "VARCHAR(100) given name"
        string last_name "VARCHAR(100) surname"
        string email UK "VARCHAR(255) UNIQUE login email"
        string phone "VARCHAR(30) NULL mobile contact"
        string password_hash "VARCHAR(255) Bcrypt credential hash"
        enum role "admin, staff, customer"
        boolean is_active "TINYINT(1) 1=active, 0=blocked from login"
        datetime last_login_at "DATETIME NULL last authenticated session"
        datetime created_at "DATETIME registration timestamp"
        datetime updated_at "DATETIME last profile update"
    }

    CATEGORIES {
        int id PK "Primary Key: Unique category ID; 1-8=main nav categories, 9+=subcategories via parent_id"
        int parent_id FK "Self-Ref FK -> categories.id: NULL=Top-level Mega Menu category; Parent ID=nested subcategory"
        string name "VARCHAR(150) display title"
        string slug UK "VARCHAR(160) UNIQUE URL identifier"
        text description "TEXT NULL catalog banner copy"
        string icon "VARCHAR(50) FontAwesome icon class"
        string sku_prefix "VARCHAR(20) NULL default SKU mask"
        string default_specs "VARCHAR(255) NULL suggested product specs"
        string image "VARCHAR(255) banner asset path"
        smallint sort_order "SMALLINT menu display order"
        boolean is_active "TINYINT(1) 1=visible on storefront"
        datetime created_at "DATETIME creation timestamp"
    }

    PRODUCTS {
        int id PK "Primary Key: Unique product ID; parent target for variants, quote_requests & hero_banners"
        int category_id FK "Foreign Key -> categories.id: Assigns product to its subcategory & filter grid"
        string name "VARCHAR(200) catalog product title"
        string slug UK "VARCHAR(220) URL routing slug"
        string sku UK "VARCHAR(50) UNIQUE Stock Keeping Unit"
        text description "TEXT NULL searchable catalog copy"
        string specs "VARCHAR(255) NULL technical specs"
        decimal price_min "DECIMAL(10,2) starting price (0=Ask for Quote)"
        string image "VARCHAR(255) catalog card photo path"
        string badge "VARCHAR(50) Best Seller / Popular / New"
        enum status "active, draft, archived"
        boolean is_featured "TINYINT(1) 1=shown on homepage showcase"
        int created_by FK "Foreign Key -> users.id: Tracks which staff/admin user created the product"
        datetime created_at "DATETIME creation timestamp"
        datetime updated_at "DATETIME last update timestamp"
    }

    PRODUCT_VARIANTS {
        int id PK "Primary Key: Unique variant option ID (e.g. Single Port USB-A, 500ml Tumbler)"
        int product_id FK "Foreign Key -> products.id: Groups all size, port & color options under one parent product"
        string variant_type "VARCHAR(50) filter tab key (single, dual)"
        string variant_label "VARCHAR(100) visual tab label (Single Port)"
        smallint type_order "SMALLINT tab sort order"
        string name "VARCHAR(200) variant display name"
        string specs "VARCHAR(255) NULL variant technical specs"
        string description "VARCHAR(500) NULL short variant card copy (max 70 words)"
        decimal price "DECIMAL(10,2) specific variant unit price"
        string image "VARCHAR(512) NULL variant photo path"
        string badge "VARCHAR(50) NULL variant highlight tag"
        smallint sort_order "SMALLINT card order within tab"
        datetime created_at "DATETIME creation timestamp"
    }

    QUOTE_REQUESTS {
        int id PK "Primary Key: Unique Quote Ticket Reference # shown to customers and managed by sales staff"
        int product_id FK "Foreign Key -> products.id: Links quote inquiry to target catalog item (NULL if general)"
        int organization_id FK "Foreign Key -> organizations.id: Associates inquiry with a registered client company"
        string customer_name "VARCHAR(100) contact person name"
        string company "VARCHAR(100) NULL company name text"
        string email "VARCHAR(100) client contact email"
        string phone "VARCHAR(30) NULL contact phone"
        string product_type "VARCHAR(100) NULL product summary"
        int quantity "INT DEFAULT 100 requested units"
        string budget "VARCHAR(50) NULL estimated budget"
        date deadline "DATE NULL target delivery date"
        text details "TEXT NULL customization & branding notes"
        string logo_file "VARCHAR(255) NULL uploaded client artwork path"
        enum status "new, reviewing, quoted, accepted, declined"
        int assigned_to FK "Foreign Key -> users.id: Assigns the quote lead to a staff officer for follow-up"
        datetime created_at "DATETIME submission timestamp"
        datetime updated_at "DATETIME last status change"
    }

    HERO_BANNERS {
        int id PK "Primary Key: Unique carousel slide ID controlling homepage hero banner sequence"
        int product_id FK "Foreign Key -> products.id: Links hero slide CTA button directly to the promoted product"
        string eyebrow "VARCHAR(100) NULL kicker label"
        string title "VARCHAR(150) main carousel headline"
        string subtitle "VARCHAR(150) NULL secondary heading"
        text body "TEXT NULL promotional description"
        string image "VARCHAR(255) hero slide artwork path"
        smallint sort_order "SMALLINT carousel playback order"
        boolean is_active "TINYINT(1) 1=active slide"
        datetime created_at "DATETIME creation timestamp"
    }

    ACTIVITY_LOG {
        int id PK "Primary Key: Sequential audit log ID powering Dashboard & Super Admin Recent Actions feeds"
        int user_id FK "Foreign Key -> users.id: Identifies who performed the website action (NULL if public guest)"
        string action "VARCHAR(50) event name (login, create_product, submit_quote, update_quote, role_change, etc.)"
        string entity_type "VARCHAR(50) NULL affected module (product, variant, quote, user, organization, settings)"
        int entity_id "Target Record ID: Stores the PK id of the affected row inside the entity_type table"
        text details "TEXT NULL human-readable audit summary"
        string ip_address "VARCHAR(45) NULL client IPv4/IPv6"
        datetime created_at "DATETIME exact event timestamp"
    }

    SYSTEM_SETTINGS {
        string setting_key PK "Primary Key: Config switch key (maintenance_mode, quote_min_qty, registration_open, session_hours)"
        string setting_value "VARCHAR(255) active configuration value"
        int updated_by FK "Foreign Key -> users.id: Tracks which administrator last updated this setting"
        datetime updated_at "DATETIME last configuration change"
    }
```

### 1.1 How Every ID & Key Works in This ERD

| Table | ID / Key Column | Key Type | How It Works in the System |
| :--- | :--- | :---: | :--- |
| **`organizations`** | `id` | **PK** | Uniquely identifies every company (`1` = *CreativeKit3A* internal team, `2+` = client companies). If status is set to `'suspended'`, every user linked to this `id` is blocked from signing in. |
| **`users`** | `id` | **PK** | Central identity ID across the entire platform. Recorded whenever a user creates a product (`created_by`), handles a quote (`assigned_to`), triggers a website event (`user_id`), or edits settings (`updated_by`). |
| **`users`** | `organization_id` | **FK** | Links a user account to `organizations.id`. Staff belong to org `1` (*CreativeKit3A*); corporate customers can be linked to their client company (`NULL` for standalone storefront signups). |
| **`categories`** | `id` | **PK** | Identifies each category (`1–8` = top-level Mega Menu tabs; `9–38` = subcategories). |
| **`categories`** | `parent_id` | **FK (Self)** | Points back to `categories.id`. When `NULL`, the row is a **Main Category** (e.g., *Drinkware*); when set to a parent ID, it becomes a **Subcategory** nested beneath that parent (e.g., *Tumblers & Flasks* $\to$ `parent_id = 4`). |
| **`products`** | `id` | **PK** | Master product identifier uniting variants (`product_variants.product_id`), client quote inquiries (`quote_requests.product_id`), and homepage carousel links (`hero_banners.product_id`). |
| **`products`** | `category_id` | **FK** | Connects each product to its subcategory in `categories.id` so it renders under the right Mega Menu link and category filter. |
| **`products`** | `created_by` | **FK** | Links to `users.id` to preserve audit accountability for who added the product (`SET NULL` if that staff account is later deleted). |
| **`product_variants`** | `id` | **PK** | Uniquely identifies an individual item variation (capacity, port count, color) displayed on product detail pages (`product/car-charger-adapters.php`). |
| **`product_variants`** | `product_id` | **FK** | Binds all variants back to their parent product in `products.id` (`ON DELETE CASCADE` removes child variants automatically if the parent product is deleted). |
| **`quote_requests`** | `id` | **PK** | Serves as the **Quote Ticket Reference Number** (`#1`, `#2`, etc.) displayed to buyers after submission and tracked through the staff workflow. |
| **`quote_requests`** | `product_id` | **FK** | Connects the quotation request to the specific catalog item inquired about (`NULL` if submitted as a general or multi-item request). |
| **`quote_requests`** | `organization_id` | **FK** | Links the quote ticket to the client's company record in `organizations.id`. |
| **`quote_requests`** | `assigned_to` | **FK** | Points to `users.id` to show which sales staff member or admin is responsible for quoting and following up on the lead. |
| **`hero_banners`** | `id` | **PK** | Identifies each slide in the homepage hero carousel and controls its sort sequence. |
| **`hero_banners`** | `product_id` | **FK** | Connects each carousel banner directly to the featured catalog item in `products.id`. |
| **`activity_log`** | `id` | **PK** | Sequential audit event ID used to order recent website actions newest-first on `admin/dashboard.php` and `admin/super-admin.php`. |
| **`activity_log`** | `user_id` | **FK** | Identifies the user in `users.id` who triggered the event (`NULL` when an unauthenticated visitor submits a public quote). |
| **`activity_log`** | `entity_id` | **Target ID** | Polymorphic reference storing the exact `id` of the affected record inside whichever table `entity_type` names (e.g., `entity_type = 'quote'` + `entity_id = 4` traces directly to `quote_requests.id = 4`). |
| **`system_settings`** | `setting_key` | **PK (String)** | Named key controlling site-wide toggles (`maintenance_mode`, `quote_min_qty`, `registration_open`, `session_hours`, `store_name`, `support_email`). |
| **`system_settings`** | `updated_by` | **FK** | Points to `users.id` to record which administrator last changed a global configuration switch. |

---

## 2. Relationship & Cardinality Matrix

| Parent Table | Child Table | Foreign Key Column | Cardinality | Referential Action (ON DELETE / ON UPDATE) | Business Rule Description |
| :--- | :--- | :--- | :---: | :---: | :--- |
| `organizations` | `users` | `organization_id` | **1 : N** | `SET NULL` / `RESTRICT` | Links staff to CreativeKit3A (`id = 1`) and corporate clients to their company profile. Suspending an org prevents member logins. |
| `organizations` | `quote_requests` | `organization_id` | **1 : N** | `SET NULL` / `RESTRICT` | Associates client quote tickets with their organization for company-level history tracking. |
| `categories` | `categories` | `parent_id` | **1 : N** | `SET NULL` / `CASCADE` | **Self-referencing hierarchy.** Top categories have `parent_id = NULL` (e.g. *Drinkware*). Subcategories store their parent category ID (e.g. *Tumblers & Flasks*). |
| `categories` | `products` | `category_id` | **1 : N** | `CASCADE` / `CASCADE` | A product must belong to a subcategory. Removing a category removes its associated products. |
| `products` | `product_variants`| `product_id` | **1 : N** | `CASCADE` / `CASCADE` | One catalog product encompasses multiple variant options (color, port type, capacity, description). |
| `products` | `quote_requests` | `product_id` | **1 : N** | `SET NULL` / `CASCADE` | B2B clients request quotations for a specific catalog item. If product is deleted, quote request is preserved. |
| `products` | `hero_banners` | `product_id` | **1 : N** | `SET NULL` / `CASCADE` | Carousel banner slides link to promoted catalog products. |
| `users` | `products` | `created_by` | **1 : N** | `SET NULL` / `CASCADE` | Tracks the administrator or staff officer who created the product record. |
| `users` | `quote_requests` | `assigned_to` | **1 : N** | `SET NULL` / `CASCADE` | Leads and corporate quotes are assigned to specific staff members for follow-up. |
| `users` | `activity_log` | `user_id` | **1 : N** | `SET NULL` / `CASCADE` | Audit trail recording all logins, product/variant CRUD, quote updates, user changes, and org/settings events. |
| `users` | `system_settings` | `updated_by` | **1 : N** | `SET NULL` / `RESTRICT` | Records which super admin last updated each site-wide setting switch. |

---

## 3. Active System DDL Queries (CREATE TABLE)

These SQL statements match [`database/creativekit3a.sql`](../database/creativekit3a.sql) and can be copied directly into **MySQL Workbench**, **phpMyAdmin**, or diagramming tools like **[dbdiagram.io](https://dbdiagram.io/)** or **draw.io** (*Arrange → Insert → Advanced → SQL*).

```sql
-- ============================================================
-- DATABASE INITIALIZATION
-- ============================================================
CREATE DATABASE IF NOT EXISTS creativekit3a_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE creativekit3a_db;

-- ============================================================
-- TABLE 0: organizations (Internal & Client Companies)
-- ============================================================
CREATE TABLE organizations (
  id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  name           VARCHAR(150)  NOT NULL,
  type           ENUM('internal','client') NOT NULL DEFAULT 'client',
  contact_email  VARCHAR(255)  DEFAULT NULL,
  status         ENUM('active','suspended') NOT NULL DEFAULT 'active',
  notes          VARCHAR(255)  DEFAULT NULL,
  created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_org_name (name)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE 1: users (Role-Based Access Control)
-- ============================================================
CREATE TABLE users (
  id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  first_name      VARCHAR(100)  NOT NULL,
  last_name       VARCHAR(100)  NOT NULL,
  email           VARCHAR(255)  NOT NULL,
  phone           VARCHAR(30)   DEFAULT NULL,
  password_hash   VARCHAR(255)  NOT NULL COMMENT 'Bcrypt hash',
  role            ENUM('admin','staff','customer') NOT NULL DEFAULT 'customer',
  organization_id INT UNSIGNED  DEFAULT NULL,
  is_active       TINYINT(1)    NOT NULL DEFAULT 1,
  created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  last_login_at   DATETIME      DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE INDEX idx_email (email),
  INDEX idx_role (role),
  INDEX idx_user_org (organization_id),
  CONSTRAINT fk_user_org
    FOREIGN KEY (organization_id) REFERENCES organizations(id)
    ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABLE 2: categories (Hierarchical Main + Subcategories)
-- ============================================================
CREATE TABLE categories (
  id            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  parent_id     INT UNSIGNED    DEFAULT NULL,
  name          VARCHAR(150)    NOT NULL,
  slug          VARCHAR(160)    NOT NULL,
  description   TEXT            DEFAULT NULL,
  icon          VARCHAR(50)     DEFAULT 'fa-box',
  sku_prefix    VARCHAR(20)     DEFAULT NULL,
  default_specs VARCHAR(255)    DEFAULT NULL,
  image         VARCHAR(255)    DEFAULT NULL,
  sort_order    SMALLINT        NOT NULL DEFAULT 0,
  is_active     TINYINT(1)      NOT NULL DEFAULT 1,
  created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE INDEX idx_cat_slug (slug),
  INDEX idx_parent (parent_id),
  CONSTRAINT fk_cat_parent
    FOREIGN KEY (parent_id) REFERENCES categories(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE 3: products (Catalog Products)
-- ============================================================
CREATE TABLE products (
  id            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  category_id   INT UNSIGNED    NOT NULL,
  name          VARCHAR(200)    NOT NULL,
  slug          VARCHAR(220)    NOT NULL,
  sku           VARCHAR(50)     DEFAULT NULL,
  description   TEXT            DEFAULT NULL,
  specs         VARCHAR(255)    DEFAULT NULL,
  price_min     DECIMAL(10,2)   NOT NULL DEFAULT 0.00 COMMENT '0.00 = Ask for Quote',
  image         VARCHAR(255)    DEFAULT '/assets/images/placeholder.png',
  badge         VARCHAR(50)     DEFAULT NULL,
  status        ENUM('active','draft','archived') NOT NULL DEFAULT 'active',
  is_featured   TINYINT(1)      NOT NULL DEFAULT 0,
  created_by    INT UNSIGNED    DEFAULT NULL,
  created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE INDEX idx_sku (sku),
  INDEX idx_slug     (slug),
  INDEX idx_category (category_id),
  INDEX idx_status   (status),
  INDEX idx_featured (is_featured),
  CONSTRAINT fk_prod_category
    FOREIGN KEY (category_id) REFERENCES categories(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_prod_creator
    FOREIGN KEY (created_by) REFERENCES users(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE 4: product_variants (Item Specifications & Variants)
-- ============================================================
CREATE TABLE product_variants (
  id            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  product_id    INT UNSIGNED    NOT NULL,
  variant_type  VARCHAR(50)     DEFAULT NULL COMMENT 'Tab key: single | dual',
  variant_label VARCHAR(100)    DEFAULT NULL COMMENT 'Tab label: Single Port',
  type_order    SMALLINT        NOT NULL DEFAULT 0,
  name          VARCHAR(200)    NOT NULL,
  specs         VARCHAR(255)    DEFAULT NULL,
  description   VARCHAR(500)    DEFAULT NULL COMMENT 'Short card copy (max 70 words)',
  price         DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
  image         VARCHAR(512)    DEFAULT NULL,
  badge         VARCHAR(50)     DEFAULT NULL,
  sort_order    SMALLINT        NOT NULL DEFAULT 0,
  created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_variant_product (product_id),
  CONSTRAINT fk_variant_product
    FOREIGN KEY (product_id) REFERENCES products(id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE 5: quote_requests (Quotation Inquiries & Leads)
-- ============================================================
CREATE TABLE quote_requests (
  id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  product_id      INT UNSIGNED  DEFAULT NULL,
  customer_name   VARCHAR(100)  NOT NULL,
  company         VARCHAR(100)  DEFAULT NULL,
  organization_id INT UNSIGNED  DEFAULT NULL,
  email           VARCHAR(100)  NOT NULL,
  phone           VARCHAR(30)   DEFAULT NULL,
  product_type    VARCHAR(100)  DEFAULT NULL,
  quantity        INT           DEFAULT 100,
  budget          VARCHAR(50)   DEFAULT NULL,
  deadline        DATE          DEFAULT NULL,
  details         TEXT          DEFAULT NULL,
  logo_file       VARCHAR(255)  DEFAULT NULL COMMENT 'uploads/quote-logos/',
  status          ENUM('new','reviewing','quoted','accepted','declined') NOT NULL DEFAULT 'new',
  assigned_to     INT UNSIGNED  DEFAULT NULL,
  created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_status (status),
  INDEX idx_quote_product (product_id),
  INDEX idx_quote_assigned (assigned_to),
  INDEX idx_quote_org (organization_id),
  CONSTRAINT fk_quote_product
    FOREIGN KEY (product_id) REFERENCES products(id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_quote_assigned
    FOREIGN KEY (assigned_to) REFERENCES users(id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_quote_org
    FOREIGN KEY (organization_id) REFERENCES organizations(id)
    ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABLE 6: activity_log (Audit Trail)
-- ============================================================
CREATE TABLE activity_log (
  id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED    DEFAULT NULL,
  action      VARCHAR(50)     NOT NULL,
  entity_type VARCHAR(50)     DEFAULT NULL,
  entity_id   INT UNSIGNED    DEFAULT NULL,
  details     TEXT            DEFAULT NULL,
  ip_address  VARCHAR(45)     DEFAULT NULL,
  created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_user    (user_id),
  INDEX idx_action  (action),
  INDEX idx_created (created_at),
  CONSTRAINT fk_log_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE 7: hero_banners (Homepage Carousel Engine)
-- ============================================================
CREATE TABLE hero_banners (
  id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  product_id  INT UNSIGNED    DEFAULT NULL,
  eyebrow     VARCHAR(100)    DEFAULT NULL,
  title       VARCHAR(150)    NOT NULL,
  subtitle    VARCHAR(150)    DEFAULT NULL,
  body        TEXT            DEFAULT NULL,
  image       VARCHAR(255)    NOT NULL,
  sort_order  SMALLINT        NOT NULL DEFAULT 0,
  is_active   TINYINT(1)      NOT NULL DEFAULT 1,
  created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_banner_product (product_id),
  CONSTRAINT fk_banner_product
    FOREIGN KEY (product_id) REFERENCES products(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE 8: system_settings (Site-Wide Switches & Parameters)
-- ============================================================
CREATE TABLE system_settings (
  setting_key   VARCHAR(64)   NOT NULL,
  setting_value VARCHAR(255)  NOT NULL DEFAULT '',
  updated_by    INT UNSIGNED  DEFAULT NULL,
  updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key),
  CONSTRAINT fk_setting_user
    FOREIGN KEY (updated_by) REFERENCES users(id)
    ON DELETE SET NULL
) ENGINE=InnoDB;
```

---

## 4. Data Dictionary & Table Specifications (Including ID & Action Meanings)

Every table below documents **what each Primary Key (`id`), Foreign Key (`*_id`), and behavioral column actually does** on the CreativeKit 3A website.

### 4.0 `organizations` (Internal & Client Companies)
| Column | Type | Nullable | Key | Default | What It Does on the Website |
|---|---|---|---|---|---|
| `id` | INT UNSIGNED | No | PK | Auto | **Organization ID.** Uniquely identifies each company (`1` = CreativeKit3A internal staff/admins, `2+` = corporate client firms). Referenced by `users.organization_id` and `quote_requests.organization_id`. |
| `name` | VARCHAR(150) | No | UK | | Unique organization/company name managed on `admin/super-admin.php`. |
| `type` | ENUM | No | | `'client'` | `'internal'` (CreativeKit3A itself — protected from suspension/deletion) or `'client'` (customer organizations). |
| `contact_email` | VARCHAR(255) | Yes | | NULL | Primary company contact email for B2B communications. |
| `status` | ENUM | No | | `'active'` | `'active'` or `'suspended'`. Suspending a client org immediately blocks all users tied to that org from signing in. |
| `notes` | VARCHAR(255) | Yes | | NULL | Administrative notes entered in the Super Admin Console. |

### 4.1 `users` (Authentication, Staff & Customer Accounts)
| Column | Type | Nullable | Key | Default | What It Does on the Website |
|---|---|---|---|---|---|
| `id` | INT UNSIGNED | No | PK | Auto | **User ID.** Identifies every account; referenced by `products.created_by`, `quote_requests.assigned_to`, `activity_log.user_id`, and `system_settings.updated_by`. |
| `organization_id` | INT UNSIGNED | Yes | FK | NULL | **Organization ID $\to$ `organizations.id`.** Connects the account to its company (`1` for CreativeKit3A staff; client org or `NULL` for customers). |
| `first_name` | VARCHAR(100) | No | | | User's given name shown in greetings, staff assignments, and dashboard logs. |
| `last_name` | VARCHAR(100) | No | | | User's surname combined with `first_name` via `CONCAT()` in reports and activity feeds. |
| `email` | VARCHAR(255) | No | UK | | Unique login email checked in `auth/login.php` and `auth/register.php`. |
| `phone` | VARCHAR(30) | Yes | | NULL | Contact mobile number shown in staff directories. |
| `password_hash`| VARCHAR(255) | No | | | Bcrypt credential hash verified with `password_verify()` on sign-in. |
| `role` | ENUM | No | IDX | `'customer'` | **RBAC Security Role.** `'admin'` gets full CRUD, delete & Super Admin Console; `'staff'` manages quotes/products; `'customer'` accesses storefront & quoting. |
| `is_active` | TINYINT(1) | No | | 1 | Account activation switch (`1` = active, `0` = deactivated/blocked). |
| `last_login_at`| DATETIME | Yes | | NULL | Updated on every successful login to track recent sessions. |

### 4.2 `categories` (Hierarchical Main & Subcategory Navigation)
| Column | Type | Nullable | Key | Default | What It Does on the Website |
|---|---|---|---|---|---|
| `id` | INT UNSIGNED | No | PK | Auto | **Category ID.** Identifies each main category (`1–8`) or subcategory (`9–38`). Referenced by `products.category_id` and self-referenced by `categories.parent_id`. |
| `parent_id` | INT UNSIGNED | Yes | FK | NULL | **Self-Referencing Parent ID $\to$ `categories.id`.** `NULL` marks a top-level Mega Menu category (e.g. *Drinkware*); storing a parent `id` nests it as a subcategory under that parent. |
| `name` | VARCHAR(150) | No | | | Display name rendered in the Mega Menu, breadcrumbs, and catalog filters. |
| `slug` | VARCHAR(160) | No | UK | | URL-safe identifier passed via `?cat=drinkware`. |
| `description` | TEXT | Yes | | NULL | Category hero description shown on `category-page.php`. |
| `icon` | VARCHAR(50) | Yes | | `'fa-box'` | FontAwesome icon class shown in navigation. |
| `sku_prefix` | VARCHAR(20) | Yes | | NULL | Suggested SKU prefix (e.g., `DRK-TUM`) pre-filled in `admin/product-form.php`. |
| `sort_order` | SMALLINT | No | | 0 | Controls left-to-right display sequence in the Mega Menu. |

### 4.3 `products` (Central Merchandising Catalog)
| Column | Type | Nullable | Key | Default | What It Does on the Website |
|---|---|---|---|---|---|
| `id` | INT UNSIGNED | No | PK | Auto | **Product ID.** Uniquely identifies each catalog product; parent target for `product_variants.product_id`, `quote_requests.product_id`, and `hero_banners.product_id`. |
| `category_id` | INT UNSIGNED | No | FK | | **Category ID $\to$ `categories.id`.** Places the product under its subcategory and Mega Menu column. |
| `name` | VARCHAR(200) | No | | | Product title shown on catalog cards and search results. |
| `slug` | VARCHAR(220) | No | IDX | | URL identifier (`car-charger-adapter`). |
| `sku` | VARCHAR(50) | Yes | UK | NULL | Unique stock keeping unit (`GAD-CHG-001`). |
| `price_min` | DECIMAL(10,2)| No | | 0.00 | Starting unit price (₱); `0.00` displays as *"Ask for Quote"*. |
| `image` | VARCHAR(255) | Yes | | placeholder| Primary catalog thumbnail path (`onerror` falls back to `placeholder.png`). |
| `badge` | VARCHAR(50) | Yes | | NULL | Card ribbon (`Best Seller`, `Popular`, `New`). |
| `status` | ENUM | No | IDX | `'active'` | `'active'` (live on storefront), `'draft'` (hidden preview), `'archived'`. |
| `is_featured` | TINYINT(1) | No | | 0 | Marks product for the homepage **OUR PRODUCTS** grid (`1` = featured). |
| `created_by` | INT UNSIGNED | Yes | FK | NULL | **Creator User ID $\to$ `users.id`.** Tracks which admin or staff user registered the product. |

### 4.4 `product_variants` (Product Item Variations & Filter Tabs)
| Column | Type | Nullable | Key | Default | What It Does on the Website |
|---|---|---|---|---|---|
| `id` | INT UNSIGNED | No | PK | Auto | **Variant ID.** Uniquely identifies each variant option (e.g., *Single Port USB-A*, *500ml Bamboo Tumbler*). |
| `product_id` | INT UNSIGNED | No | FK | | **Parent Product ID $\to$ `products.id`.** Groups all size, port, and style variants onto one product page. |
| `variant_type` | VARCHAR(50) | Yes | | NULL | Filter grouping key (`single`, `dual`) used by JS tab buttons. |
| `variant_label`| VARCHAR(100) | Yes | | NULL | Visual tab label (`Single Port`, `Dual Port`). |
| `name` | VARCHAR(200) | No | | | Variant item title displayed on its card. |
| `specs` | VARCHAR(255) | Yes | | NULL | Technical specs (voltage, capacity, material). |
| `description` | VARCHAR(500) | Yes | | NULL | Short marketing description (max 70 words) shown on the variant card. |
| `price` | DECIMAL(10,2)| No | | 0.00 | Specific unit price (₱) for that variant. |
| `image` | VARCHAR(512) | Yes | | NULL | Variant photograph path (`assets/images/products/<cat>/<product>/<variant>.png`). |

### 4.5 `quote_requests` (B2B Quotation Leads & Pipeline)
| Column | Type | Nullable | Key | Default | What It Does on the Website |
|---|---|---|---|---|---|
| `id` | INT UNSIGNED | No | PK | Auto | **Quote Ticket ID.** Unique reference number (`#1`, `#2`, etc.) shown to buyers and tracked in `admin/quotes.php`. |
| `product_id` | INT UNSIGNED | Yes | FK | NULL | **Product ID $\to$ `products.id`.** Links the inquiry to the catalog product requested (`NULL` if mixed/custom). |
| `organization_id` | INT UNSIGNED | Yes | FK | NULL | **Organization ID $\to$ `organizations.id`.** Groups quote requests under the client's company profile. |
| `customer_name`| VARCHAR(100) | No | | | Contact person's full name from Step 1 of the Quote Modal. |
| `company` | VARCHAR(100) | Yes | | NULL | Corporate entity name text. |
| `email` | VARCHAR(100) | No | | | Client email where formal quotations are delivered. |
| `phone` | VARCHAR(30) | Yes | | NULL | Contact phone/mobile number. |
| `quantity` | INT | Yes | | 100 | Order quantity inquired (`quote_min_qty` validated). |
| `logo_file` | VARCHAR(255) | Yes | | NULL | Optional customer artwork/logo uploaded (`uploads/quote-logos/`). |
| `status` | ENUM | No | IDX | `'new'` | Pipeline status: `'new'` $\to$ `'reviewing'` $\to$ `'quoted'` $\to$ `'accepted'` / `'declined'`. |
| `assigned_to` | INT UNSIGNED | Yes | FK | NULL | **Assigned Staff ID $\to$ `users.id`.** Identifies which staff officer or admin owns the quote follow-up. |

### 4.6 `activity_log` (Recent Website Actions & Security Audit Trail)
| Column | Type | Nullable | Key | Default | What It Does on the Website |
|---|---|---|---|---|---|
| `id` | INT UNSIGNED | No | PK | Auto | **Audit Entry ID.** Sequentially identifies each recorded action rendered in `admin/dashboard.php` and `admin/super-admin.php`. |
| `user_id` | INT UNSIGNED | Yes | FK | NULL | **Actor User ID $\to$ `users.id`.** Identifies who triggered the action on the website (`NULL` for guest public quote submissions). |
| `action` | VARCHAR(50) | No | IDX | | **Recent Website Action Type.** Records what just happened on the website:<br>• Auth: `login`, `logout`, `register`<br>• Catalog & Variants: `create_product`, `update_product`, `bulk_update_product`, `delete_product`, `create_variant`, `update_variant`, `delete_variant`<br>• Quotes: `submit_quote`, `update_quote`, `assign_quote`, `delete_quote`<br>• Super Admin (Users/Orgs/Settings): `create_user`, `role_change`, `user_reactivate`, `user_deactivate`, `user_org`, `delete_user`, `org_create`, `org_update`, `org_suspend`, `org_reactivate`, `org_delete`, `settings_update` |
| `entity_type` | VARCHAR(50) | Yes | | NULL | **Target Module Name.** Identifies which entity was acted upon (`'product'`, `'variant'`, `'quote'`, `'user'`, `'organization'`, `'settings'`, or `NULL` for login/logout). |
| `entity_id` | INT UNSIGNED | Yes | | NULL | **Target Record ID.** Stores the exact Primary Key `id` inside the table named by `entity_type` (e.g., `entity_type = 'quote'` + `entity_id = 4` points directly to `quote_requests.id = 4`). |
| `details` | TEXT | Yes | | NULL | Human-readable summary shown in the Recent Activity timeline. |
| `ip_address` | VARCHAR(45) | Yes | | NULL | Client IP address (`$_SERVER['REMOTE_ADDR']`) captured for security auditing. |
| `created_at` | DATETIME | No | IDX | `CURRENT_TIMESTAMP` | Exact timestamp used to sort recent actions newest-first. |

### 4.7 `hero_banners` (Homepage Promotional Carousel)
| Column | Type | Nullable | Key | Default | What It Does on the Website |
|---|---|---|---|---|---|
| `id` | INT UNSIGNED | No | PK | Auto | **Banner Slide ID.** Uniquely identifies each slide in the homepage Hero Carousel (`index.php`). |
| `product_id` | INT UNSIGNED | Yes | FK | NULL | **Featured Product ID $\to$ `products.id`.** Links the slide's call-to-action button directly to the promoted product page. |
| `eyebrow` | VARCHAR(100) | Yes | | NULL | Small uppercase kicker tag above the slide title. |
| `title` | VARCHAR(150) | No | | | Main promotional headline on the slide. |
| `image` | VARCHAR(255) | No | | | Slide artwork path under `assets/images/hero/`. |
| `sort_order` | SMALLINT | No | | 0 | Controls slide playback order. |
| `is_active` | TINYINT(1) | No | | 1 | Controls whether the slide is shown on the storefront (`1` = visible). |

### 4.8 `system_settings` (Site-Wide Switches & Configuration)
| Column | Type | Nullable | Key | Default | What It Does on the Website |
|---|---|---|---|---|---|
| `setting_key` | VARCHAR(64) | No | PK | | **Setting Key ID.** Names each global config switch (`maintenance_mode`, `maintenance_message`, `quote_min_qty`, `registration_open`, `session_hours`, `store_name`, `support_email`). |
| `setting_value` | VARCHAR(255) | No | | `''` | Current active value read by `config/settings.php` across the storefront and quote desk. |
| `updated_by` | INT UNSIGNED | Yes | FK | NULL | **Admin User ID $\to$ `users.id`.** Records which super admin last saved a setting change on `admin/super-admin.php`. |
| `updated_at` | DATETIME | No | | `ON UPDATE` | Timestamp of the most recent setting modification. |

---

## 5. Production SQL Query Patterns (JOINs, Aggregates, CRUD)

These queries demonstrate the core relational operations implemented in CreativeKit 3A:

### 5.1 Hierarchical 4-Table JOIN (Product Variants & Category Navigation)
```sql
SELECT 
    mc.name AS main_category,
    sc.name AS subcategory,
    p.name  AS product_name,
    p.sku   AS base_sku,
    v.name  AS variant_name,
    v.price AS variant_price
FROM product_variants AS v
INNER JOIN products   AS p  ON v.product_id  = p.id
INNER JOIN categories AS sc ON p.category_id = sc.id
LEFT  JOIN categories AS mc ON sc.parent_id  = mc.id
WHERE p.status = 'active'
ORDER BY mc.sort_order ASC, sc.sort_order ASC, v.sort_order ASC;
```

### 5.2 Header Search Engine (SQL Prepared `LIKE` Pattern)
```sql
SELECT 
    p.id, 
    p.name, 
    p.slug, 
    p.price_min, 
    p.image,
    sc.slug AS sub_slug, 
    mc.slug AS parent_slug, 
    mc.name AS parent_name,
    COUNT(v.id) AS variant_count
FROM products AS p
INNER JOIN categories AS sc ON p.category_id = sc.id
INNER JOIN categories AS mc ON sc.parent_id = mc.id
LEFT  JOIN product_variants AS v ON v.product_id = p.id
WHERE p.status = 'active'
  AND (p.name LIKE '%Charger%' 
   OR p.description LIKE '%Charger%' 
   OR sc.name LIKE '%Charger%' 
   OR mc.name LIKE '%Charger%')
GROUP BY p.id, p.name, p.slug, p.price_min, p.image, sc.slug, mc.slug, mc.name, mc.sort_order
ORDER BY mc.sort_order ASC, p.name ASC;
```

### 5.3 Quote Inquiries with Staff Assignment (LEFT JOIN)
```sql
SELECT 
    q.id AS quote_id,
    q.customer_name,
    q.company,
    q.quantity,
    q.status,
    p.name AS target_product,
    CONCAT(u.first_name, ' ', u.last_name) AS assigned_officer
FROM quote_requests AS q
LEFT JOIN products AS p ON q.product_id  = p.id
LEFT JOIN users    AS u ON q.assigned_to = u.id
ORDER BY q.created_at DESC;
```

### 5.4 Staff Workload & Performance Reporting (RIGHT JOIN)
```sql
SELECT 
    CONCAT(u.first_name, ' ', u.last_name) AS staff_name,
    u.role,
    COUNT(q.id) AS assigned_quotes,
    SUM(CASE WHEN q.status = 'quoted' THEN 1 ELSE 0 END) AS completed_quotes
FROM quote_requests AS q
RIGHT JOIN users AS u ON q.assigned_to = u.id
WHERE u.role IN ('admin', 'staff')
GROUP BY u.id, staff_name, u.role
ORDER BY assigned_quotes DESC;
```

---

## 6. Enterprise Extended Architecture (Purchasing, Inventory, MIS)

For enterprise-scale management, CreativeKit 3A includes architectural extensions for **Purchasing & Procurement**, **Multi-Warehouse Inventory**, and **Management Information Systems (MIS)**.

```mermaid
erDiagram
    %% Core Catalog
    CATEGORIES ||--o{ PRODUCTS : "contains (category_id)"
    PRODUCTS ||--o{ PRODUCT_VARIANTS : "defines_variants (product_id)"

    %% Purchasing System
    SUPPLIERS ||--o{ PURCHASE_ORDERS : "supplies (supplier_id)"
    PURCHASE_ORDERS ||--|{ PURCHASE_ORDER_ITEMS : "contains (purchase_order_id)"
    WAREHOUSES ||--o{ PURCHASE_ORDERS : "destination_hub (warehouse_id)"
    PURCHASE_ORDERS ||--o{ INVENTORY_MOVEMENTS : "generates_stock_in (reference_id)"

    %% Inventory Management
    WAREHOUSES ||--|{ INVENTORY_ITEMS : "stores (warehouse_id)"
    PRODUCTS ||--o{ INVENTORY_ITEMS : "stock_levels (product_id)"
    INVENTORY_ITEMS ||--o{ INVENTORY_MOVEMENTS : "ledger_entries (inventory_item_id)"

    %% MIS Subsystem
    USERS ||--o{ AUDIT_LOGS : "performed_actions (user_id)"

    SUPPLIERS {
        int id PK "Primary Key: Unique vendor ID assigned to approved manufacturing partners"
        string code UK "Supplier reference code (e.g. SUP-PH-001)"
        string name "Vendor company name"
        string terms "Payment terms (Net 15, Net 30)"
    }

    WAREHOUSES {
        int id PK "Primary Key: Unique storage hub ID (e.g. WH-QC, WH-MM, WH-CEB)"
        string code UK "Warehouse short code"
        string name "Facility name & location"
    }

    PURCHASE_ORDERS {
        int id PK "Primary Key: Unique internal Purchase Order ID referenced by line items"
        string po_number UK "Formatted PO code (PO-2026-XXX)"
        int supplier_id FK "Foreign Key -> suppliers.id: Identifies vendor fulfilling the PO"
        int warehouse_id FK "Foreign Key -> warehouses.id: Destination facility receiving goods"
        enum status "draft, sent, partial, received, cancelled"
        date received_date "Set automatically when goods receipt completes"
    }

    PURCHASE_ORDER_ITEMS {
        int id PK "Primary Key: Unique PO line-item ID"
        int purchase_order_id FK "Foreign Key -> purchase_orders.id: Links line item to parent PO"
        int product_id FK "Foreign Key -> products.id: Maps ordered item to catalog SKU for auto-restock"
        int quantity_ordered "Units ordered from supplier"
        decimal unit_cost "Procurement unit cost"
    }

    INVENTORY_ITEMS {
        int id PK "Primary Key: Unique SKU-per-warehouse stock record ID"
        int warehouse_id FK "Foreign Key -> warehouses.id: Storage facility holding this stock"
        int product_id FK "Foreign Key -> products.id: Catalog product tracked at this warehouse"
        int quantity_on_hand "Physical units currently in warehouse"
        int quantity_reserved "Units allocated to pending orders"
        int reorder_level "Low-stock alert threshold"
    }

    INVENTORY_MOVEMENTS {
        int id PK "Primary Key: Immutable double-entry stock movement ledger ID"
        int inventory_item_id FK "Foreign Key -> inventory_items.id: Stock balance row adjusted by this movement"
        enum movement_type "stock_in, stock_out, transfer, adjustment, damaged, returned"
        int quantity_change "Positive (+restock) or negative (-deduction) delta"
        string reference_type "Source document type (PO, Order, Manual)"
        int reference_id "Source Record ID: Stores PO id or Order id that caused the stock movement"
        string performed_by "Operator who executed the movement"
    }

    AUDIT_LOGS {
        int id PK "Primary Key: Enterprise security & diff audit entry ID"
        int user_id FK "Foreign Key -> users.id: Operator responsible for the system change"
        string action "Action name (Stock In, Create PO, User Provisioned, Status Toggled)"
        string entity_type "Target module (Inventory, Purchasing, Identity & Access, System)"
        int entity_id "Target Record ID: Primary key of affected PO, inventory item, or user"
        string ip_address "Client IP address"
    }

    SYSTEM_METRICS_DAILY {
        date metric_date PK "Primary Key: Calendar rollup date (YYYY-MM-DD) for MIS daily snapshot"
        int total_orders "Orders counted on metric_date"
        decimal gross_merchandise_value "Daily sales / quote GMV"
        decimal total_procurement_spend "Cumulative PO spend on received goods"
        decimal inventory_asset_value "Total warehouse stock valuation"
    }
```

### 6.1 Purchasing System (Procurement & Vendor Management)
* **`suppliers`**: Approved manufacturing partners, corporate vendor profiles, credit terms, and quality ratings.
* **`purchase_orders`**: Formal procurement orders issued to suppliers (`PO-2026-XXXX`). Tracks status (`draft`, `sent`, `partial`, `received`, `cancelled`).
* **`purchase_order_items`**: Line items per PO detailing ordered SKU, cost per unit, and quantities received.

### 6.2 Inventory Management System (Warehouse & Stock Tracking)
* **`warehouses`**: Storage facilities (e.g. *Main Fulfillment Hub - Taguig*, *Cebu Regional Hub*).
* **`inventory_items`**: Stock tracking per SKU per warehouse with reorder thresholds:
  $$\text{Quantity Available} = \text{Quantity On Hand} - \text{Quantity Reserved}$$
* **`inventory_movements`**: Immutable double-entry stock ledger recording every `stock_in`, `stock_out`, `transfer`, and `damaged` event.

### 6.3 Management Information System (MIS) & Governance
* **`system_metrics_daily`**: Aggregated rollups computed daily tracking Gross Merchandise Value (GMV), stock asset valuation, procurement outflows, and low-stock SKU alerts.
* **`audit_logs`**: System security trail capturing client IP address, JSON diffs of modifications, and responsible operator.

---

## 7. Enterprise Stored Procedures & Analytic Views

### 7.1 Stored Procedure: Atomic Stock Movement Ledger
```sql
DELIMITER $$
CREATE PROCEDURE record_stock_movement (
  IN p_ref_type           VARCHAR(40),
  IN p_ref_id             INT UNSIGNED,
  IN p_inventory_item_id  INT UNSIGNED,
  IN p_movement_type      ENUM('stock_in','stock_out','transfer','adjustment','damaged','returned'),
  IN p_qty_change         INT,
  IN p_notes              VARCHAR(500),
  IN p_operator           VARCHAR(100)
)
BEGIN
  DECLARE v_new_on_hand INT;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;
    -- 1. Insert immutable ledger entry
    INSERT INTO inventory_movements (
      inventory_item_id, movement_type, quantity_change,
      reference_type, reference_id, notes, performed_by
    ) VALUES (
      p_inventory_item_id, p_movement_type, p_qty_change,
      p_ref_type, p_ref_id, p_notes, p_operator
    );

    -- 2. Adjust physical quantity on hand
    UPDATE inventory_items
    SET quantity_on_hand = quantity_on_hand + p_qty_change
    WHERE id = p_inventory_item_id;

    -- 3. Assert non-negative physical balance
    SELECT quantity_on_hand INTO v_new_on_hand
    FROM inventory_items WHERE id = p_inventory_item_id;

    IF v_new_on_hand < 0 THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Constraint Violation: Inventory on hand cannot be negative';
    END IF;
  COMMIT;
END$$
DELIMITER ;
```

### 7.2 Stored Procedure: Automated Goods Receipt (`receive_purchase_order`)
```sql
DELIMITER $$
CREATE PROCEDURE receive_purchase_order (
  IN p_po_number VARCHAR(60)
)
BEGIN
  DECLARE v_po_id INT UNSIGNED;
  DECLARE v_warehouse_id INT UNSIGNED;
  DECLARE v_po_status VARCHAR(40);

  SELECT id, warehouse_id, status 
  INTO v_po_id, v_warehouse_id, v_po_status
  FROM purchase_orders 
  WHERE po_number = p_po_number;

  IF v_po_id IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Purchase order not found';
  END IF;

  START TRANSACTION;
    -- Mark Purchase Order as received
    UPDATE purchase_orders
    SET status = 'received', received_date = CURRENT_DATE()
    WHERE id = v_po_id;

    -- Automatically restock inventory items associated with this PO
    UPDATE inventory_items AS ii
    INNER JOIN purchase_order_items AS poi 
      ON ii.product_id = poi.product_id AND ii.warehouse_id = v_warehouse_id
    SET ii.quantity_on_hand = ii.quantity_on_hand + poi.quantity_ordered
    WHERE poi.purchase_order_id = v_po_id;
  COMMIT;
END$$
DELIMITER ;
```

---
*Document approved for CreativeKit 3A production deployment and academic project submission.*
