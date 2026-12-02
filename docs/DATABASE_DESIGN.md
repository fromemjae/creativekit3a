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

---

## 2. Relationship & Cardinality Matrix

| Parent Table | Child Table | Foreign Key Column | Cardinality | Referential Action (ON DELETE / ON UPDATE) | Business Rule Description | How the ID Works |
| :--- | :--- | :--- | :---: | :---: | :--- | :--- |
| `organizations` | `users` | `organization_id` | **1 : N** | `SET NULL` / `RESTRICT` | Links staff to CreativeKit3A (`id = 1`) and corporate clients to their company profile. Suspending an org prevents member logins. | `organizations.id` identifies each firm (`1` = internal, `2+` = clients); `users.organization_id` ties a user to that firm so suspending the org blocks all its members. |
| `organizations` | `quote_requests` | `organization_id` | **1 : N** | `SET NULL` / `RESTRICT` | Associates client quote tickets with their organization for company-level history tracking. | Groups all quote tickets (`quote_requests.id`) under the client's `organizations.id` for account-wide B2B tracking. |
| `categories` | `categories` | `parent_id` | **1 : N** | `SET NULL` / `CASCADE` | **Self-referencing hierarchy.** Top categories have `parent_id = NULL` (e.g. *Drinkware*). Subcategories store their parent category ID (e.g. *Tumblers & Flasks*). | `categories.id` identifies each category; `parent_id = NULL` makes it a Mega Menu root (`1–8`), while setting `parent_id` nests a subcategory (`9+`) beneath it. |
| `categories` | `products` | `category_id` | **1 : N** | `CASCADE` / `CASCADE` | A product must belong to a subcategory. Removing a category removes its associated products. | Connects `products.id` to its subcategory `categories.id` so it loads in the correct Mega Menu column and catalog filter page. |
| `products` | `product_variants`| `product_id` | **1 : N** | `CASCADE` / `CASCADE` | One catalog product encompasses multiple variant options (color, port type, capacity, description). | Groups all variation rows (`product_variants.id`) under one parent `products.id` on the product detail page (`product/car-charger-adapters.php`). |
| `products` | `quote_requests` | `product_id` | **1 : N** | `SET NULL` / `CASCADE` | B2B clients request quotations for a specific catalog item. If product is deleted, quote request is preserved. | Ties a quote ticket (`quote_requests.id`) to the requested `products.id` (`NULL` if submitted as a general or mixed inquiry). |
| `products` | `hero_banners` | `product_id` | **1 : N** | `SET NULL` / `CASCADE` | Carousel banner slides link to promoted catalog products. | Connects each carousel slide (`hero_banners.id`) CTA button directly to the featured `products.id` page. |
| `users` | `products` | `created_by` | **1 : N** | `SET NULL` / `CASCADE` | Tracks the administrator or staff officer who created the product record. | Records which `users.id` created the product listing for staff accountability (`SET NULL` if that user is removed). |
| `users` | `quote_requests` | `assigned_to` | **1 : N** | `SET NULL` / `CASCADE` | Leads and corporate quotes are assigned to specific staff members for follow-up. | Assigns ownership of `quote_requests.id` to a specific `users.id` (sales staff/admin) for quoting and follow-up. |
| `users` | `activity_log` | `user_id` | **1 : N** | `SET NULL` / `CASCADE` | Audit trail recording all logins, product/variant CRUD, quote updates, user changes, and org/settings events. | Links each sequential audit log (`activity_log.id`) to the acting `users.id`, while `entity_id` points to the specific affected record ID. |
| `users` | `system_settings` | `updated_by` | **1 : N** | `SET NULL` / `RESTRICT` | Records which super admin last updated each site-wide setting switch. | Tracks the `users.id` of the administrator who last changed a global switch (`setting_key`) in `admin/super-admin.php`. |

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

## 4. Data Dictionary & Table Specifications

Each specification table includes both a **Description** column and a **How It Works** column detailing the exact role of every `id`, foreign key, and behavioral field on the website.

### 4.0 `organizations` (Internal & Client Companies)
| Column | Type | Nullable | Key | Default | Description | How It Works |
|---|---|---|---|---|---|---|
| `id` | INT UNSIGNED | No | PK | Auto | Unique organization identifier | Auto-incremented company ID (`1` = CreativeKit3A internal, `2+` = clients); referenced by `users.organization_id` and `quote_requests.organization_id`. |
| `name` | VARCHAR(150) | No | UK | | Company / organization name | Displayed in Super Admin Console (`admin/super-admin.php`) and user assignment dropdowns. |
| `type` | ENUM | No | | `'client'` | `'internal'` or `'client'` | `'internal'` marks CreativeKit3A itself (protected from deletion/suspension); `'client'` marks B2B partner firms. |
| `contact_email` | VARCHAR(255) | Yes | | NULL | Primary company email | Used as default point-of-contact email for client organizations. |
| `status` | ENUM | No | | `'active'` | `'active'` or `'suspended'` | Setting status to `'suspended'` immediately blocks all linked users from signing in. |
| `notes` | VARCHAR(255) | Yes | | NULL | Super admin notes | Internal remarks stored for organization management. |

### 4.1 `users` (Authentication, Staff & Customer Accounts)
| Column | Type | Nullable | Key | Default | Description | How It Works |
|---|---|---|---|---|---|---|
| `id` | INT UNSIGNED | No | PK | Auto | Unique user identifier | Auto-incremented account ID stored in `$_SESSION['user_id']`; referenced by `products.created_by`, `quote_requests.assigned_to`, `activity_log.user_id`, and `system_settings.updated_by`. |
| `organization_id` | INT UNSIGNED | Yes | FK | NULL | Company foreign key | Links account to `organizations.id` (`1` = CreativeKit3A staff, `2+` = client firm, `NULL` = standalone storefront user). |
| `first_name` | VARCHAR(100) | No | | | User's given name | Shown in topbar greetings, staff tables, and dashboard logs. |
| `last_name` | VARCHAR(100) | No | | | User's surname | Combined with `first_name` via `CONCAT()` in reports and activity feeds. |
| `email` | VARCHAR(255) | No | UK | | Account login email | Unique credential looked up by `auth/login.php` and `auth/register.php`. |
| `phone` | VARCHAR(30) | Yes | | NULL | Contact mobile number | Displayed in staff directories and contact records. |
| `password_hash`| VARCHAR(255) | No | | | Bcrypt hashed password | Verified via `password_verify()` during login; never stored or exposed in plain text. |
| `role` | ENUM | No | IDX | `'customer'` | `'admin'`, `'staff'`, `'customer'` | Enforces RBAC: `'admin'` unlocks delete + Super Admin Console; `'staff'` manages quotes/products; `'customer'` accesses storefront & quoting. |
| `is_active` | TINYINT(1) | No | | 1 | Active account flag | `1` permits login; `0` blocks sign-in and invalidates active access. |
| `last_login_at`| DATETIME | Yes | | NULL | Last login timestamp | Updated via `NOW()` on every successful sign-in in `auth/login.php`. |

### 4.2 `categories` (Hierarchical Main & Subcategory Navigation)
| Column | Type | Nullable | Key | Default | Description | How It Works |
|---|---|---|---|---|---|---|
| `id` | INT UNSIGNED | No | PK | Auto | Category identifier | Primary key identifying main categories (`1–8`) and subcategories (`9–38`); referenced by `products.category_id` and self-referenced by `categories.parent_id`. |
| `parent_id` | INT UNSIGNED | Yes | FK | NULL | Self-referencing parent ID | `NULL` marks a top-level Mega Menu category (e.g. *Drinkware*); storing a parent `id` nests this row as a subcategory beneath it. |
| `name` | VARCHAR(150) | No | | | Display name | Rendered in the Mega Menu columns, breadcrumbs, and catalog filters. |
| `slug` | VARCHAR(160) | No | UK | | URL-safe slug | Passed in `?cat=drinkware` to filter category pages cleanly. |
| `description` | TEXT | Yes | | NULL | Category overview copy | Shown in the category hero banner on `category-page.php`. |
| `icon` | VARCHAR(50) | Yes | | `'fa-box'` | FontAwesome icon class | Rendered beside category links in navigation menus. |
| `sku_prefix` | VARCHAR(20) | Yes | | NULL | SKU prefix mask | Auto-suggested prefix (e.g. `DRK-TUM`) in `admin/product-form.php`. |
| `sort_order` | SMALLINT | No | | 0 | Display order | Controls left-to-right sorting inside the Mega Menu and catalog grid. |

### 4.3 `products` (Central Merchandising Catalog)
| Column | Type | Nullable | Key | Default | Description | How It Works |
|---|---|---|---|---|---|---|
| `id` | INT UNSIGNED | No | PK | Auto | Product identifier | Master product ID linked by `product_variants.product_id`, `quote_requests.product_id`, and `hero_banners.product_id`. |
| `category_id` | INT UNSIGNED | No | FK | | Category foreign key | References `categories.id` to assign the product to its subcategory and filter grid. |
| `name` | VARCHAR(200) | No | | | Product title | Displayed on catalog cards, search results, and quote selectors. |
| `slug` | VARCHAR(220) | No | IDX | | URL identifier | Routes shoppers to product detail pages (`?item=car-charger-adapter`). |
| `sku` | VARCHAR(50) | Yes | UK | NULL | Stock Keeping Unit | Unique code (`GAD-CHG-001`) checked for duplicates during product CRUD. |
| `price_min` | DECIMAL(10,2)| No | | 0.00 | Starting unit price (₱) | Minimum card price shown on storefront (`0.00` displays *"Ask for Quote"*). |
| `image` | VARCHAR(255) | Yes | | placeholder| Product thumbnail path | Card photo path (`onerror` automatically falls back to `placeholder.png`). |
| `badge` | VARCHAR(50) | Yes | | NULL | Highlight tag | Renders card ribbon (`Best Seller`, `Popular`, `New`). |
| `status` | ENUM | No | IDX | `'active'` | Publishing status | `'active'` shows publicly; `'draft'`/`'archived'` hides from storefront shoppers. |
| `is_featured` | TINYINT(1) | No | | 0 | Homepage showcase flag | `1` includes the product in the homepage **OUR PRODUCTS** grid. |
| `created_by` | INT UNSIGNED | Yes | FK | NULL | Creator user ID | References `users.id` to record which staff/admin user added the product. |

### 4.4 `product_variants` (Product Item Variations & Filter Tabs)
| Column | Type | Nullable | Key | Default | Description | How It Works |
|---|---|---|---|---|---|---|
| `id` | INT UNSIGNED | No | PK | Auto | Variant identifier | Unique ID for each selectable item variant (e.g. *Single Port USB-A*, *500ml Bamboo Tumbler*). |
| `product_id` | INT UNSIGNED | No | FK | | Parent product ID | References `products.id` to group all sizes, ports, and styles under one product page (`ON DELETE CASCADE`). |
| `variant_type` | VARCHAR(50) | Yes | | NULL | Filter grouping key | Machine key (`single`, `dual`) used by JS tab buttons to filter cards. |
| `variant_label`| VARCHAR(100) | Yes | | NULL | Filter tab label | Visible button text (`Single Port`, `Dual Port`) clicked by shoppers. |
| `name` | VARCHAR(200) | No | | | Variant item name | Title displayed on the variant card. |
| `specs` | VARCHAR(255) | Yes | | NULL | Technical specifications | Output specs, dimensions, or capacity printed under the variant title. |
| `description` | VARCHAR(500) | Yes | | NULL | Variant card copy | Short marketing summary (max 70 words) shown on each variant card. |
| `price` | DECIMAL(10,2)| No | | 0.00 | Unit price (₱) | Exact per-unit wholesale/base price for that variant. |
| `image` | VARCHAR(512) | Yes | | NULL | Variant photo path | Asset under `assets/images/products/<cat>/<product>/<variant>.png`. |

### 4.5 `quote_requests` (B2B Quotation Leads & Pipeline)
| Column | Type | Nullable | Key | Default | Description | How It Works |
|---|---|---|---|---|---|---|
| `id` | INT UNSIGNED | No | PK | Auto | Quote ticket ID | Auto-incremented Reference # (`#1`, `#2`) given to customers upon submission and managed in `admin/quotes.php`. |
| `product_id` | INT UNSIGNED | Yes | FK | NULL | Target product ID | Links the inquiry to `products.id` (`NULL` when submitted as a general or mixed-item quote). |
| `organization_id` | INT UNSIGNED | Yes | FK | NULL | Client organization ID | Links the quote ticket to `organizations.id` for company-level tracking. |
| `customer_name`| VARCHAR(100) | No | | | Contact person name | Client name entered in Step 1 of the Quote Modal. |
| `company` | VARCHAR(100) | Yes | | NULL | Corporate entity name | Company name submitted on the quote form. |
| `email` | VARCHAR(100) | No | | | Customer email | Address where formal quotation proposals are sent. |
| `phone` | VARCHAR(30) | Yes | | NULL | Phone / mobile number | Contact number for sales follow-up. |
| `quantity` | INT | Yes | | 100 | Order quantity | Requested units validated against `system_settings.quote_min_qty`. |
| `logo_file` | VARCHAR(255) | Yes | | NULL | Uploaded logo path | Optional customer artwork stored in `uploads/quote-logos/`. |
| `status` | ENUM | No | IDX | `'new'` | Quote workflow stage | Advances through `'new'` $\to$ `'reviewing'` $\to$ `'quoted'` $\to$ `'accepted'` / `'declined'`, driving dashboard charts. |
| `assigned_to` | INT UNSIGNED | Yes | FK | NULL | Assigned staff ID | References `users.id` to assign quote ownership to a specific sales staff/admin. |

### 4.6 `activity_log` (Recent Website Actions & Security Audit Trail)
| Column | Type | Nullable | Key | Default | Description | How It Works |
|---|---|---|---|---|---|---|
| `id` | INT UNSIGNED | No | PK | Auto | Audit entry ID | Sequential log ID used to order recent website actions newest-first in `admin/dashboard.php` and `admin/super-admin.php`. |
| `user_id` | INT UNSIGNED | Yes | FK | NULL | Actor user ID | References `users.id` to identify who performed the action (`NULL` when a guest submits a public quote). |
| `action` | VARCHAR(50) | No | IDX | | Website action name | Records the exact website event:<br>• Auth: `login`, `logout`, `register`<br>• Catalog/Variants: `create_product`, `update_product`, `bulk_update_product`, `delete_product`, `create_variant`, `update_variant`, `delete_variant`<br>• Quotes: `submit_quote`, `update_quote`, `assign_quote`, `delete_quote`<br>• Super Admin: `create_user`, `role_change`, `user_reactivate`, `user_deactivate`, `user_org`, `delete_user`, `org_create`, `org_update`, `org_suspend`, `org_reactivate`, `org_delete`, `settings_update` |
| `entity_type` | VARCHAR(50) | Yes | | NULL | Target module type | Identifies which table/object changed (`'product'`, `'variant'`, `'quote'`, `'user'`, `'organization'`, `'settings'`, or `NULL` for auth). |
| `entity_id` | INT UNSIGNED | Yes | | NULL | Target record ID | Stores the exact Primary Key `id` inside the table named by `entity_type` (e.g. `entity_type='quote'` + `entity_id=4` points to `quote_requests.id = 4`). |
| `details` | TEXT | Yes | | NULL | Event summary | Human-readable message rendered in the Recent Activity timeline. |
| `ip_address` | VARCHAR(45) | Yes | | NULL | Client IP address | Captures `$_SERVER['REMOTE_ADDR']` for security auditing. |
| `created_at` | DATETIME | No | IDX | `CURRENT_TIMESTAMP` | Event timestamp | Sorts recent website actions chronologically (`ORDER BY created_at DESC`). |

### 4.7 `hero_banners` (Homepage Promotional Carousel)
| Column | Type | Nullable | Key | Default | Description | How It Works |
|---|---|---|---|---|---|---|
| `id` | INT UNSIGNED | No | PK | Auto | Banner slide ID | Unique slide ID controlling each hero banner card rendered on `index.php`. |
| `product_id` | INT UNSIGNED | Yes | FK | NULL | Featured product ID | References `products.id` to link the slide's call-to-action button directly to that product. |
| `eyebrow` | VARCHAR(100) | Yes | | NULL | Kicker label | Uppercase label displayed above the slide headline. |
| `title` | VARCHAR(150) | No | | | Slide headline | Main promotional hero title. |
| `image` | VARCHAR(255) | No | | | Slide banner path | Hero artwork file under `assets/images/hero/`. |
| `sort_order` | SMALLINT | No | | 0 | Playback sequence | Determines slide order inside the homepage carousel. |
| `is_active` | TINYINT(1) | No | | 1 | Visibility toggle | `1` shows slide in carousel; `0` hides it without deleting. |

### 4.8 `system_settings` (Site-Wide Switches & Configuration)
| Column | Type | Nullable | Key | Default | Description | How It Works |
|---|---|---|---|---|---|---|
| `setting_key` | VARCHAR(64) | No | PK | | Config key identifier | Named primary key for global switches (`maintenance_mode`, `maintenance_message`, `quote_min_qty`, `registration_open`, `session_hours`, `store_name`, `support_email`). |
| `setting_value` | VARCHAR(255) | No | | `''` | Setting value | Loaded by `config/settings.php` to enforce maintenance mode, quote minimums, or signup rules across the site. |
| `updated_by` | INT UNSIGNED | Yes | FK | NULL | Last editor user ID | References `users.id` to record which super admin last saved a setting change. |
| `updated_at` | DATETIME | No | | `ON UPDATE` | Last modified timestamp | Automatically records when the configuration value was last changed. |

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
