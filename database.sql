-- =====================================================================
--  LMS SAAS PLATFORM — FULL DATABASE SCHEMA & SEED DATA
--  Minimum course duration: 4 Weeks | Last updated: April 2026
-- =====================================================================

CREATE DATABASE IF NOT EXISTS lms_saas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lms_saas;

-- ─────────────────────────────────────────────
--  USERS TABLE
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(255) NOT NULL,
    email       VARCHAR(255) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    role        ENUM('student','instructor','admin') DEFAULT 'student',
    avatar      VARCHAR(255) DEFAULT NULL,
    bio         TEXT         DEFAULT NULL,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- ─────────────────────────────────────────────
--  CATEGORIES TABLE
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS categories (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(150) NOT NULL UNIQUE,
    icon        VARCHAR(50)  DEFAULT '📚',
    slug        VARCHAR(150) NOT NULL UNIQUE,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- ─────────────────────────────────────────────
--  COURSES TABLE
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS courses (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    instructor_id   INT              NOT NULL,
    category_id     INT              DEFAULT NULL,
    title           VARCHAR(255)     NOT NULL,
    description     TEXT,
    price           DECIMAL(10,2)    DEFAULT 0.00,
    thumbnail       VARCHAR(255)     DEFAULT NULL,
    difficulty      ENUM('Beginner','Intermediate','Advanced','Beginner → Advanced','Intermediate → Advanced') DEFAULT 'Beginner',
    duration_weeks  TINYINT UNSIGNED DEFAULT 4,
    skills          TEXT             DEFAULT NULL,
    course_type     ENUM('course','roadmap','certification','internship') DEFAULT 'course',
    is_featured     TINYINT(1)       DEFAULT 0,
    status          ENUM('draft','published','archived') DEFAULT 'published',
    created_at      TIMESTAMP        DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (instructor_id) REFERENCES users(id)       ON DELETE CASCADE,
    FOREIGN KEY (category_id)   REFERENCES categories(id)  ON DELETE SET NULL
);

-- ─────────────────────────────────────────────
--  MODULES TABLE
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS modules (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    course_id   INT          NOT NULL,
    title       VARCHAR(255) NOT NULL,
    video_url   VARCHAR(255) NOT NULL,
    duration    INT          DEFAULT 0,
    order_index INT          DEFAULT 0,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- ─────────────────────────────────────────────
--  ENROLLMENTS TABLE
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS enrollments (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    user_id          INT NOT NULL,
    course_id        INT NOT NULL,
    progress_percent INT DEFAULT 0,
    enrolled_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    UNIQUE KEY unique_enrollment (user_id, course_id)
);

-- ─────────────────────────────────────────────
--  PAYMENTS TABLE
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS payments (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT          NOT NULL,
    course_id   INT          NOT NULL,
    payment_id  VARCHAR(255) NOT NULL,
    amount      DECIMAL(10,2) NOT NULL,
    status      ENUM('pending','successful','failed') DEFAULT 'pending',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- ─────────────────────────────────────────────
--  CERTIFICATES TABLE
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS certificates (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT          NOT NULL,
    course_id   INT          NOT NULL,
    unique_code VARCHAR(255) NOT NULL UNIQUE,
    issued_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    UNIQUE KEY unique_certificate (user_id, course_id)
);

-- ─────────────────────────────────────────────
--  REVIEWS TABLE
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS reviews (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    course_id   INT NOT NULL,
    rating      TINYINT UNSIGNED NOT NULL CHECK (rating BETWEEN 1 AND 5),
    review_text TEXT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    UNIQUE KEY unique_review (user_id, course_id)
);

-- =====================================================================
--  SEED DATA — USERS
-- =====================================================================
INSERT IGNORE INTO users (name, email, password, role) VALUES
('Admin',         'admin@example.com',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Instructor 1',  'instructor@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'instructor'),
('Instructor 2',  'instructor2@example.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'instructor'),
('Student 1',     'student@example.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student');
-- Password for all: password

-- =====================================================================
--  SEED DATA — CATEGORIES
-- =====================================================================
INSERT IGNORE INTO categories (name, icon, slug) VALUES
('Programming Languages',       '💻', 'programming-languages'),
('Web Development',             '🌐', 'web-development'),
('Mobile App Development',      '📱', 'mobile-app-development'),
('Database & Backend',          '🗄️', 'database-backend'),
('Cloud Computing',             '☁️', 'cloud-computing'),
('Cybersecurity',               '🔐', 'cybersecurity'),
('AI & Machine Learning',       '🤖', 'ai-machine-learning'),
('Data Science & Analytics',    '📊', 'data-science-analytics'),
('Game Development',            '🎮', 'game-development'),
('Software Engineering',        '🧠', 'software-engineering'),
('DevOps & Tools',              '🔄', 'devops-tools'),
('OS & Networking',             '🖥️', 'os-networking'),
('UI/UX Design',                '🎨', 'ui-ux-design'),
('Emerging Technologies',       '🧾', 'emerging-technologies'),
('Career Roadmap',              '🗺️', 'career-roadmap'),
('Certification Track',         '🎓', 'certification-track'),
('Internship-Ready',            '💼', 'internship-ready');

-- =====================================================================
--  SEED DATA — COURSES (105 Courses, min 4 weeks each)
--  instructor_id=2 (Instructor 1), instructor_id=3 (Instructor 2)
--  category_id references the categories inserted above (1-17)
-- =====================================================================

INSERT INTO courses
  (instructor_id, category_id, title, description, price, difficulty, duration_weeks, skills, course_type, is_featured, status)
VALUES

-- ══════════════════════════════════════════════════════════════════════
-- 1. 💻 PROGRAMMING LANGUAGES  (category_id = 1)
-- ══════════════════════════════════════════════════════════════════════

(2, 1, 'C Programming — Complete Beginner to Advanced',
 'Master the foundation of all modern programming with C. Learn memory management, pointers, file I/O, and structured programming from scratch.',
 499.00, 'Beginner', 6,
 'Variables, Data Types, Loops, Functions, Pointers, Arrays, Strings, Structs, File Handling, Memory Allocation',
 'course', 0, 'published'),

(2, 1, 'C++ Object-Oriented Programming Masterclass',
 'Learn OOP in C++ — from classes to templates to STL. Build real-world applications using modern C++17/20 standards.',
 699.00, 'Intermediate', 8,
 'OOP, Inheritance, Polymorphism, Templates, STL, Exception Handling, Smart Pointers, Move Semantics',
 'course', 0, 'published'),

(2, 1, 'Java Programming — Zero to Hero',
 'Learn Java from the ground up. Build desktop apps, understand the JVM, and prepare for enterprise development and Android programming.',
 599.00, 'Beginner', 10,
 'Syntax, OOP, Collections, Streams, Generics, Exception Handling, Multithreading, JDBC',
 'course', 1, 'published'),

(2, 1, 'Advanced Java — Spring Boot & Microservices',
 'Deep-dive into enterprise-grade Java with Spring Boot, REST APIs, JPA/Hibernate, and microservices architecture.',
 999.00, 'Advanced', 12,
 'Spring Boot, Spring MVC, JPA, Hibernate, REST APIs, Microservices, Security, Docker Integration',
 'course', 1, 'published'),

(2, 1, 'Python Programming — Beginner to Expert',
 'The most in-demand language of 2025. Master Python syntax, data structures, OOP, and build projects across web, AI, and automation.',
 599.00, 'Beginner', 8,
 'Syntax, Data Types, OOP, File I/O, Libraries (os, sys, re), Decorators, Generators, Virtual Environments',
 'course', 1, 'published'),

(2, 1, 'JavaScript — Complete Modern Guide (ES2025)',
 'The language of the web. Learn core JS, DOM manipulation, async/await, Fetch API, and modern ES2025 features.',
 599.00, 'Beginner', 10,
 'Variables, DOM, Events, Promises, Async/Await, Fetch API, Closures, Prototypes, Modules, ES6+',
 'course', 1, 'published'),

(2, 1, 'TypeScript — Strongly Typed JavaScript',
 'Bring type safety to JavaScript. Master interfaces, generics, decorators, and integrate TypeScript with React and Node.js.',
 699.00, 'Intermediate', 6,
 'Types, Interfaces, Generics, Enums, Decorators, Type Guards, Advanced Types, TS with React/Node',
 'course', 0, 'published'),

(2, 1, 'Go (Golang) — Modern Backend Development',
 'Google\'s systems language built for performance and concurrency. Build high-speed APIs, microservices, and CLI tools.',
 699.00, 'Intermediate', 8,
 'Goroutines, Channels, Interfaces, Structs, Error Handling, HTTP Server, REST APIs, Testing',
 'course', 0, 'published'),

(2, 1, 'Rust — Systems Programming for Safety & Speed',
 'The most loved language for systems programming. Learn ownership, borrowing, and build safe, blazing-fast software.',
 899.00, 'Advanced', 10,
 'Ownership, Borrowing, Lifetimes, Enums, Pattern Matching, Traits, Error Handling, Cargo, Async Rust',
 'course', 0, 'published'),

(2, 1, 'Kotlin — Modern Android & Server-Side Development',
 'Kotlin is the preferred language for Android. Learn Kotlin essentials, coroutines, and Ktor for backend development.',
 699.00, 'Intermediate', 8,
 'Null Safety, Data Classes, Coroutines, Extension Functions, Sealed Classes, Ktor, Kotlin Multiplatform',
 'course', 0, 'published'),

(2, 1, 'Swift — Apple Ecosystem Development',
 'Apple\'s modern programming language for iOS, macOS, and beyond. Learn Swift 6 and build real-world Apple apps.',
 699.00, 'Intermediate', 8,
 'Optionals, Closures, Protocols, Generics, SwiftUI Basics, Concurrency, Error Handling',
 'course', 0, 'published'),

(2, 1, 'PHP — Web Development Fundamentals',
 'The backbone of 80% of the web. Learn PHP 8.x for server-side scripting, form handling, sessions, and database interaction.',
 499.00, 'Beginner', 6,
 'Syntax, OOP, MySQL Integration, Sessions, Cookies, File Uploads, Error Handling, PDO',
 'course', 0, 'published'),

-- ══════════════════════════════════════════════════════════════════════
-- 2. 🌐 WEB DEVELOPMENT  (category_id = 2)
-- ══════════════════════════════════════════════════════════════════════

(2, 2, 'HTML & CSS — Build Your First Website',
 'The starting point for every web developer. Learn semantic HTML5 and modern CSS3 to build beautiful, responsive web pages.',
 299.00, 'Beginner', 4,
 'HTML5 Tags, Semantic Elements, CSS Selectors, Box Model, Flexbox, Grid, Responsive Design, Media Queries',
 'course', 1, 'published'),

(2, 2, 'Advanced CSS — Animations, Variables & Modern Techniques',
 'Go beyond basics — master CSS animations, custom properties, container queries, glassmorphism, and modern layouts.',
 499.00, 'Intermediate', 5,
 'CSS Variables, Keyframes, Transitions, Container Queries, Clamp(), Grid Advanced, CSS Nesting',
 'course', 0, 'published'),

(2, 2, 'Bootstrap 5 — Responsive Web Design Framework',
 'Build mobile-first responsive websites rapidly with Bootstrap 5. Learn the grid, components, and utilities.',
 399.00, 'Beginner', 4,
 'Grid System, Components, Utilities, Modals, Navbars, Forms, Customization with SASS',
 'course', 0, 'published'),

(2, 2, 'React.js — Complete Developer Course (2025)',
 'The world\'s most popular frontend library. Build dynamic UIs with hooks, context, React Router, and integrate with APIs.',
 799.00, 'Intermediate', 10,
 'JSX, Components, Props, State, Hooks, Context API, React Router, Redux Toolkit, React Query',
 'course', 1, 'published'),

(2, 2, 'Next.js 15 — Full Stack React Framework',
 'The go-to React framework for production apps. Master Server Components, App Router, SSR, SSG, API routes, and deployment.',
 899.00, 'Advanced', 10,
 'App Router, Server Components, Data Fetching, Middleware, Auth.js, Prisma ORM, Vercel Deployment',
 'course', 1, 'published'),

(2, 2, 'Angular — Enterprise Frontend Development',
 'Google\'s enterprise-grade frontend framework. Build scalable SPAs with Angular 17/18, TypeScript, RxJS, and NgRx.',
 799.00, 'Intermediate', 10,
 'Modules, Components, Services, Routing, Forms, HTTP Client, RxJS, NgRx, Angular Signals',
 'course', 0, 'published'),

(2, 2, 'Vue.js 3 — Progressive JavaScript Framework',
 'Learn Vue 3 with the Composition API, Pinia state management, Nuxt 3, and build production-ready apps.',
 699.00, 'Intermediate', 8,
 'Composition API, Reactivity, Vue Router, Pinia, Components, Directives, Nuxt 3, Testing',
 'course', 0, 'published'),

(2, 2, 'Node.js & Express.js — Backend Development',
 'Build scalable server-side applications with Node.js and Express. REST APIs, authentication, middleware, and database integration.',
 699.00, 'Intermediate', 8,
 'Node.js Core, Express, REST APIs, JWT Auth, Middleware, MongoDB Integration, File Uploads, Testing',
 'course', 1, 'published'),

(2, 2, 'Django — Python Web Framework Masterclass',
 'Build data-driven web apps and REST APIs with Django. Includes DRF, authentication, deployment, and Celery for async tasks.',
 699.00, 'Intermediate', 8,
 'MVT Pattern, ORM, Admin Panel, DRF, Authentication, Permissions, Celery, Redis, PostgreSQL',
 'course', 0, 'published'),

(2, 2, 'Laravel 11 — PHP Framework for Modern Apps',
 'Laravel is the PHP framework of choice. Learn Eloquent ORM, Blade templating, Livewire, Filament, and API development.',
 799.00, 'Intermediate', 10,
 'Routing, Eloquent ORM, Blade, Migrations, Auth, Queues, Events, Livewire, API Resources, Filament',
 'course', 1, 'published'),

(2, 2, 'Full Stack Web Development Bootcamp',
 'A complete end-to-end bootcamp covering HTML, CSS, JavaScript, React, Node.js, and MongoDB to make you a job-ready full stack developer.',
 1499.00, 'Beginner → Advanced', 24,
 'HTML/CSS, JavaScript, React, Node.js, Express, MongoDB, REST APIs, Git, Deployment',
 'course', 1, 'published'),

(2, 2, 'GraphQL — Modern API Development',
 'Replace REST with GraphQL. Learn schema design, queries, mutations, subscriptions, and integrate with React and Node.js.',
 599.00, 'Intermediate', 5,
 'Schema, Resolvers, Queries, Mutations, Subscriptions, Apollo Client, Apollo Server, DataLoader',
 'course', 0, 'published'),

-- ══════════════════════════════════════════════════════════════════════
-- 3. 📱 MOBILE APP DEVELOPMENT  (category_id = 3)
-- ══════════════════════════════════════════════════════════════════════

(3, 3, 'Android Development with Kotlin (2025)',
 'Build modern Android apps using Kotlin, Jetpack Compose, MVVM architecture, Room database, and publish to Google Play.',
 899.00, 'Intermediate', 12,
 'Kotlin, Jetpack Compose, MVVM, ViewModel, LiveData, Room DB, Retrofit, Hilt, Google Play Publishing',
 'course', 1, 'published'),

(3, 3, 'Android Development with Java',
 'Learn Android development using Java. Build real-world apps, work with layouts, activities, fragments, and databases.',
 699.00, 'Beginner', 10,
 'Activities, Fragments, Intents, Layouts, RecyclerView, SQLite, Volley, Firebase, JSON Parsing',
 'course', 0, 'published'),

(3, 3, 'iOS Development with SwiftUI (2025)',
 'Build stunning iOS apps using SwiftUI, Swift concurrency, Core Data, and publish on the App Store.',
 899.00, 'Intermediate', 12,
 'SwiftUI, Swift Concurrency, Core Data, URLSession, MapKit, HealthKit, App Store Connect',
 'course', 1, 'published'),

(3, 3, 'Flutter — Cross-Platform App Development',
 'Build one codebase, ship to iOS, Android, and Web. Master Flutter, Dart, state management with Bloc/Riverpod, and Firebase.',
 899.00, 'Intermediate', 12,
 'Dart, Widgets, State Management (Bloc, Riverpod), Navigation, Firebase, REST APIs, Publishing',
 'course', 1, 'published'),

(3, 3, 'React Native — Mobile Apps with JavaScript',
 'Use your JavaScript knowledge to build real native mobile apps. React Native with Expo, Redux, animations, and push notifications.',
 799.00, 'Intermediate', 10,
 'React Native Core, Expo, Navigation, Redux Toolkit, Animations, Push Notifications, Native Modules',
 'course', 0, 'published'),

-- ══════════════════════════════════════════════════════════════════════
-- 4. 🗄️ DATABASE & BACKEND  (category_id = 4)
-- ══════════════════════════════════════════════════════════════════════

(2, 4, 'MySQL — Complete Database Course',
 'Master relational databases with MySQL. Write powerful SQL queries, design schemas, normalize data, and optimize performance.',
 499.00, 'Beginner', 5,
 'DDL/DML, Joins, Subqueries, Indexes, Views, Stored Procedures, Triggers, Transactions, Optimization',
 'course', 0, 'published'),

(2, 4, 'PostgreSQL — Advanced Relational Database',
 'The world\'s most advanced open-source RDBMS. Learn advanced SQL, JSON support, full-text search, PL/pgSQL, and performance tuning.',
 599.00, 'Intermediate', 6,
 'Advanced SQL, JSONB, Full-Text Search, Window Functions, CTEs, PL/pgSQL, Replication, pgAdmin',
 'course', 0, 'published'),

(2, 4, 'MongoDB — NoSQL Database Masterclass',
 'Build flexible schema-less databases with MongoDB. Aggregation pipelines, Atlas Search, and integrate with Node.js/Mongoose.',
 599.00, 'Intermediate', 6,
 'CRUD, Aggregation Pipeline, Indexing, Atlas, Mongoose, Relationships, Transactions, Atlas Search',
 'course', 0, 'published'),

(2, 4, 'Firebase — Backend as a Service (BaaS)',
 'Build real-time apps without managing servers. Firebase Auth, Firestore, Storage, Cloud Functions, and Hosting.',
 499.00, 'Beginner', 5,
 'Firestore, Realtime Database, Authentication, Storage, Cloud Functions, FCM, Remote Config',
 'course', 1, 'published'),

(2, 4, 'REST API Development — Design & Best Practices',
 'Design, build, and document production-grade REST APIs. Proper status codes, versioning, pagination, security, rate limiting.',
 599.00, 'Intermediate', 5,
 'REST Principles, HTTP Methods, Authentication (JWT/OAuth2), Swagger/OpenAPI, Rate Limiting, Versioning',
 'course', 0, 'published'),

(2, 4, 'Redis — In-Memory Data Store & Caching',
 'Speed up your apps with Redis caching, session management, pub/sub, and Lua scripting. Integrate with Node.js and Python.',
 499.00, 'Intermediate', 4,
 'Strings, Lists, Sets, Hashes, Pub/Sub, Lua Scripts, Clustering, Persistence, Redis Stack',
 'course', 0, 'published'),

-- ══════════════════════════════════════════════════════════════════════
-- 5. ☁️ CLOUD COMPUTING  (category_id = 5)
-- ══════════════════════════════════════════════════════════════════════

(3, 5, 'AWS Certified Cloud Practitioner (CLF-C02)',
 'Prepare for the foundational AWS certification. Understand cloud concepts, core AWS services, billing, and security basics.',
 799.00, 'Beginner', 6,
 'EC2, S3, RDS, IAM, VPC, CloudWatch, Lambda, Route53, Billing, Shared Responsibility Model',
 'certification', 1, 'published'),

(3, 5, 'AWS Solutions Architect — Associate (SAA-C03)',
 'Design scalable, fault-tolerant AWS systems. Hands-on labs with EC2, ECS, EKS, RDS, networking, and security.',
 999.00, 'Intermediate', 10,
 'Architecture Patterns, High Availability, Disaster Recovery, Cost Optimization, Well-Architected Framework',
 'certification', 1, 'published'),

(3, 5, 'Microsoft Azure Fundamentals (AZ-900)',
 'Understand Azure cloud concepts and pass the AZ-900 exam. Covers compute, storage, networking, and security services.',
 699.00, 'Beginner', 5,
 'Azure VM, App Service, Blob Storage, Azure AD, VNet, Azure SQL, Cost Management, Compliance',
 'certification', 0, 'published'),

(3, 5, 'Google Cloud Platform — Professional Developer',
 'Build cloud-native applications on GCP. Learn GKE, BigQuery, Cloud Run, Pub/Sub, and prepare for Professional Developer cert.',
 899.00, 'Intermediate', 10,
 'GKE, BigQuery, Cloud Run, Pub/Sub, Cloud Functions, Firestore, IAM, Anthos',
 'certification', 0, 'published'),

(3, 5, 'Cloud DevOps — AWS, Docker & Kubernetes',
 'Combine cloud with DevOps practices. Deploy containerized apps on AWS with EKS, CI/CD pipelines, and infrastructure as code.',
 1099.00, 'Advanced', 12,
 'AWS EKS, Terraform, Helm, ArgoCD, GitHub Actions, CloudFormation, Monitoring, Cost Optimization',
 'course', 1, 'published'),

(3, 5, 'Terraform — Infrastructure as Code (IaC)',
 'Automate infrastructure provisioning across AWS, Azure, and GCP using Terraform. Modules, workspaces, state management.',
 699.00, 'Intermediate', 6,
 'HCL, Providers, Resources, State, Modules, Backend, Workspaces, AWS/Azure/GCP Integration',
 'course', 0, 'published'),

-- ══════════════════════════════════════════════════════════════════════
-- 6. 🔐 CYBERSECURITY  (category_id = 6)
-- ══════════════════════════════════════════════════════════════════════

(3, 6, 'Cybersecurity Fundamentals for Beginners',
 'Understand the cybersecurity landscape — threats, attacks, defenses, cryptography, and career paths in InfoSec.',
 499.00, 'Beginner', 5,
 'CIA Triad, Threat Modeling, Encryption, Firewalls, VPNs, Phishing, Social Engineering, Incident Response',
 'course', 0, 'published'),

(3, 6, 'Ethical Hacking — Complete Penetration Testing Course',
 'Think like a hacker to defend like a pro. Learn pen testing methodology, network scanning, exploitation, and reporting.',
 999.00, 'Intermediate', 12,
 'Kali Linux, Nmap, Metasploit, Burp Suite, SQLi, XSS, Privilege Escalation, Report Writing, CEH Prep',
 'course', 1, 'published'),

(3, 6, 'Web Application Penetration Testing (WAPT)',
 'Deep-dive into web app security. Master OWASP Top 10, Burp Suite Pro, authentication bypass, and advanced exploitation.',
 1099.00, 'Advanced', 10,
 'OWASP Top 10, Burp Suite, SQL Injection, IDOR, SSRF, XXE, JWT Attacks, API Security, Bug Bounty',
 'course', 1, 'published'),

(3, 6, 'Network Security & Defense',
 'Secure corporate networks with firewalls, IDS/IPS, VPNs, and network monitoring. Prepare for CompTIA Security+ exam.',
 799.00, 'Intermediate', 8,
 'TCP/IP, Wireshark, Firewalls, IDS/IPS, VPN, Snort, Network Forensics, Zero Trust, SIEM',
 'course', 0, 'published'),

(3, 6, 'CompTIA Security+ Certification Prep',
 'Pass the globally recognized CompTIA Security+ exam. Covers threats, vulnerabilities, architecture, identity, and cryptography.',
 899.00, 'Intermediate', 8,
 'Risk Management, Cryptography, PKI, Identity & Access, Network Security, Incident Response, Compliance',
 'certification', 1, 'published'),

(3, 6, 'Digital Forensics & Incident Response (DFIR)',
 'Investigate cybercrime, recover digital evidence, and respond to security incidents like a professional forensic analyst.',
 899.00, 'Advanced', 8,
 'Disk Forensics, Memory Analysis, Log Analysis, Autopsy, Volatility, Evidence Chain, FTK Imager',
 'course', 0, 'published'),

-- ══════════════════════════════════════════════════════════════════════
-- 7. 🤖 AI & MACHINE LEARNING  (category_id = 7)
-- ══════════════════════════════════════════════════════════════════════

(2, 7, 'Machine Learning — Beginner to Advanced (Python)',
 'Learn supervised, unsupervised, and reinforcement learning. Use scikit-learn to build real-world predictive models.',
 899.00, 'Intermediate', 12,
 'Regression, Classification, Clustering, Decision Trees, Random Forest, SVM, Cross-Validation, scikit-learn',
 'course', 1, 'published'),

(2, 7, 'Deep Learning with TensorFlow & Keras',
 'Build and train neural networks for images, text, and time series. CNNs, RNNs, LSTMs, Transformers with TensorFlow 2.x.',
 1099.00, 'Advanced', 12,
 'Neural Networks, CNNs, RNNs, LSTMs, Transfer Learning, Transformers, Model Deployment, TF Serving',
 'course', 1, 'published'),

(2, 7, 'PyTorch — Deep Learning Framework Masterclass',
 'The preferred framework in AI research. Learn PyTorch from tensors to training GANs and deploying models to production.',
 999.00, 'Advanced', 10,
 'Tensors, Autograd, CNNs, RNNs, GANs, Custom Datasets, TorchScript, ONNX, Model Optimization',
 'course', 0, 'published'),

(2, 7, 'Natural Language Processing (NLP) with Python',
 'Process and understand human language with AI. Text classification, sentiment analysis, chatbots, and LLM fine-tuning.',
 999.00, 'Advanced', 10,
 'NLTK, spaCy, Transformers, BERT, GPT Fine-tuning, Text Classification, Named Entity Recognition, Chatbots',
 'course', 1, 'published'),

(2, 7, 'Computer Vision with OpenCV & Deep Learning',
 'Build AI systems that see. Image processing, object detection (YOLO), face recognition, and real-time video analysis.',
 999.00, 'Advanced', 10,
 'OpenCV, Image Processing, CNNs, YOLOv8, Face Detection, Segmentation, GANs, Edge Deployment',
 'course', 0, 'published'),

(2, 7, 'Generative AI & LLMs — Practical Course',
 'Harness the power of Large Language Models. Prompt engineering, RAG pipelines, LangChain, and building AI-powered apps.',
 899.00, 'Intermediate', 8,
 'Prompt Engineering, RAG, LangChain, OpenAI API, Vector Databases, Fine-tuning, AI Agents, LlamaIndex',
 'course', 1, 'published'),

(2, 7, 'MLOps — Deploying Machine Learning at Scale',
 'Bridge the gap between ML and production. Build ML pipelines, automate model training, monitoring, and versioning.',
 999.00, 'Advanced', 8,
 'MLflow, DVC, Feature Store, Kubeflow, Model Registry, A/B Testing, Drift Detection, CI/CD for ML',
 'course', 0, 'published'),

-- ══════════════════════════════════════════════════════════════════════
-- 8. 📊 DATA SCIENCE & ANALYTICS  (category_id = 8)
-- ══════════════════════════════════════════════════════════════════════

(2, 8, 'Data Analysis with Python — Pandas & NumPy',
 'Analyze, clean, and explore datasets with Python. Learn Pandas, NumPy, and apply real-world data analysis techniques.',
 599.00, 'Beginner', 6,
 'NumPy Arrays, Pandas DataFrames, Data Cleaning, Merging, GroupBy, Time Series, EDA, Jupyter Notebooks',
 'course', 1, 'published'),

(2, 8, 'Data Visualization — Python, Matplotlib & Seaborn',
 'Tell stories with data. Create stunning visualizations using Matplotlib, Seaborn, and Plotly for dashboards.',
 499.00, 'Beginner', 4,
 'Matplotlib, Seaborn, Plotly, Interactive Dashboards, Heatmaps, Statistical Charts, Storytelling with Data',
 'course', 0, 'published'),

(2, 8, 'Power BI — Business Intelligence Complete Course',
 'Transform raw data into powerful dashboards. Power BI Desktop, DAX, Power Query, and publish reports to Power BI Service.',
 599.00, 'Beginner', 6,
 'Power Query, DAX, Data Modeling, KPIs, Interactive Reports, Power BI Service, Row-Level Security',
 'course', 1, 'published'),

(2, 8, 'Tableau — Data Visualization & Business Analytics',
 'Create compelling visualizations with Tableau Desktop. Connect data sources, build dashboards, and share insights.',
 599.00, 'Beginner', 5,
 'Connecting Data, Calculations, Charts, Dashboards, LOD Expressions, Tableau Prep, Tableau Public',
 'course', 0, 'published'),

(2, 8, 'Statistics for Data Science & Machine Learning',
 'Build the statistical foundation for ML. Probability, distributions, hypothesis testing, and regression analysis with Python.',
 699.00, 'Intermediate', 6,
 'Probability, Distributions, Hypothesis Testing, A/B Testing, Regression, Bayesian Statistics, Statsmodels',
 'course', 0, 'published'),

(2, 8, 'Big Data with Apache Hadoop & Spark',
 'Process petabytes of data with Hadoop and Spark. MapReduce, Hive, Spark Streaming, and Delta Lake for modern data pipelines.',
 999.00, 'Advanced', 10,
 'Hadoop HDFS, MapReduce, YARN, Apache Hive, PySpark, Spark Streaming, Kafka, Delta Lake, Databricks',
 'course', 0, 'published'),

(2, 8, 'Data Engineering — Build Modern Data Pipelines',
 'Design and build reliable data pipelines. ETL/ELT, dbt, Airflow, data warehousing, and cloud-native data stacks.',
 1099.00, 'Advanced', 12,
 'ETL/ELT, Apache Airflow, dbt, Snowflake, BigQuery, Kafka, Data Modeling, dbt Tests, Orchestration',
 'course', 0, 'published'),

-- ══════════════════════════════════════════════════════════════════════
-- 9. 🎮 GAME DEVELOPMENT  (category_id = 9)
-- ══════════════════════════════════════════════════════════════════════

(3, 9, 'Unity — 2D & 3D Game Development (Beginner)',
 'Start your game dev journey with Unity. Build 2D platformers and 3D games using C# scripting, physics, and Unity UI.',
 799.00, 'Beginner', 8,
 'Unity Editor, C# Scripts, GameObjects, Physics, Animations, UI, Particle Systems, Build & Publish',
 'course', 1, 'published'),

(3, 9, 'Unity — Advanced Game Development & Multiplayer',
 'Master Unity for professional game development. Shader Graph, DOTS, AR Foundation, and multiplayer with Netcode for GameObjects.',
 1099.00, 'Advanced', 12,
 'Shader Graph, DOTS, ECS, AR Foundation, Netcode, Addressables, Unity Analytics, Profiling',
 'course', 0, 'published'),

(3, 9, 'Unreal Engine 5 — Game Development Masterclass',
 'Create AAA-quality games with Unreal Engine 5. Blueprints, C++, Lumen, Nanite, and realistic world building.',
 1099.00, 'Intermediate', 12,
 'Blueprints, C++ UE, Lumen, Nanite, Animation, Landscape Tools, Multiplayer, Unreal Audio',
 'course', 1, 'published'),

(3, 9, 'Game Design Fundamentals',
 'The art and science of game design. Learn game mechanics, player psychology, level design, and game loops.',
 499.00, 'Beginner', 5,
 'Game Mechanics, Core Loops, Player Psychology, Level Design, Prototyping, Balancing, Monetization',
 'course', 0, 'published'),

(3, 9, 'Mobile Game Development with Unity',
 'Build and publish mobile games for iOS and Android. Hyper-casual games, ads monetization, and in-app purchases.',
 799.00, 'Intermediate', 8,
 'Unity Mobile, Touch Input, Ads (AdMob), IAP, Analytics, iOS/Android Build, Play Store/App Store',
 'course', 0, 'published'),

-- ══════════════════════════════════════════════════════════════════════
-- 10. 🧠 SOFTWARE ENGINEERING  (category_id = 10)
-- ══════════════════════════════════════════════════════════════════════

(2, 10, 'Data Structures & Algorithms — Complete Masterclass',
 'Crack coding interviews and write efficient code. Arrays, linked lists, trees, graphs, sorting, searching, and dynamic programming.',
 899.00, 'Intermediate', 12,
 'Arrays, Linked Lists, Stacks, Queues, Trees, Graphs, Heaps, Sorting, Searching, Dynamic Programming, Big-O',
 'course', 1, 'published'),

(2, 10, 'Object-Oriented Programming — Principles & Patterns',
 'Master the four pillars of OOP. Learn encapsulation, abstraction, inheritance, and polymorphism across Java, Python, and C++.',
 499.00, 'Beginner', 6,
 'Classes, Objects, Inheritance, Polymorphism, Encapsulation, Abstraction, SOLID Principles, Composition',
 'course', 0, 'published'),

(2, 10, 'Design Patterns — GoF & Modern Patterns',
 'Learn the 23 Gang of Four patterns plus modern patterns. Singleton, Factory, Observer, Strategy, Repository, and more.',
 799.00, 'Advanced', 8,
 'Creational Patterns, Structural Patterns, Behavioral Patterns, Architectural Patterns, Anti-Patterns, DI',
 'course', 0, 'published'),

(2, 10, 'System Design — Scalable Architecture',
 'Design systems like YouTube, Twitter, and Uber. Load balancing, caching, database sharding, CAP theorem, and microservices.',
 999.00, 'Advanced', 10,
 'Load Balancing, Caching, CDN, Database Sharding, CAP Theorem, Event-Driven Architecture, Microservices',
 'course', 1, 'published'),

(2, 10, 'Clean Code & Software Craftsmanship',
 'Write code that humans can understand. Apply clean code principles, refactoring techniques, and Test-Driven Development (TDD).',
 599.00, 'Intermediate', 5,
 'Naming, Functions, Comments, SOLID, DRY, YAGNI, Refactoring, TDD, Code Reviews',
 'course', 0, 'published'),

(2, 10, 'Software Testing — Unit, Integration & E2E',
 'Build high-quality software through automated testing. Jest, Pytest, Selenium, Cypress, and testing strategies for teams.',
 699.00, 'Intermediate', 6,
 'Unit Testing, Integration Testing, E2E Testing, Jest, Pytest, Selenium, Cypress, TDD, BDD, Test Coverage',
 'course', 0, 'published'),

-- ══════════════════════════════════════════════════════════════════════
-- 11. 🔄 DEVOPS & TOOLS  (category_id = 11)
-- ══════════════════════════════════════════════════════════════════════

(3, 11, 'Git & GitHub — Version Control Complete Guide',
 'Learn version control from scratch. Git commands, branching strategies, pull requests, GitHub Actions, and open-source contributions.',
 299.00, 'Beginner', 4,
 'Git Init, Commit, Branch, Merge, Rebase, Conflict Resolution, GitHub Flow, Pull Requests, Actions',
 'course', 0, 'published'),

(3, 11, 'Docker — Containerization Masterclass',
 'Package and ship applications with Docker. Dockerfiles, volumes, networking, Docker Compose, and publish to DockerHub.',
 699.00, 'Intermediate', 6,
 'Docker CLI, Dockerfile, Images, Containers, Volumes, Networks, Docker Compose, Multi-Stage Builds, DockerHub',
 'course', 1, 'published'),

(3, 11, 'Kubernetes — Container Orchestration',
 'Orchestrate containers at scale with Kubernetes. Pods, deployments, services, Helm charts, and managed K8s (EKS/GKE/AKS).',
 999.00, 'Advanced', 10,
 'Pods, Deployments, Services, Ingress, ConfigMaps, Secrets, Helm, HPA, Namespaces, RBAC, EKS/GKE',
 'course', 1, 'published'),

(3, 11, 'CI/CD — Continuous Integration & Deployment',
 'Automate your software delivery. Build CI/CD pipelines with GitHub Actions, Jenkins, GitLab CI, and deploy to cloud.',
 699.00, 'Intermediate', 6,
 'GitHub Actions, Jenkins, GitLab CI, Pipeline as Code, Automated Testing, Docker Integration, Blue-Green Deployments',
 'course', 0, 'published'),

(3, 11, 'Linux for Developers & DevOps Engineers',
 'Master Linux command line for development and server management. Shell scripting, process management, and system administration.',
 499.00, 'Beginner', 5,
 'Bash Commands, File System, Permissions, Processes, Cron Jobs, Bash Scripting, SSH, Networking Commands',
 'course', 0, 'published'),

(3, 11, 'Ansible — IT Automation & Configuration Management',
 'Automate server configuration and deployments with Ansible. Playbooks, roles, inventory, and integrate with CI/CD.',
 699.00, 'Intermediate', 6,
 'Inventory, Playbooks, Roles, Variables, Templates, Vault, Galaxy, AWX, Dynamic Inventory, CI/CD Integration',
 'course', 0, 'published'),

(3, 11, 'Monitoring & Observability — Prometheus & Grafana',
 'Monitor applications and infrastructure with Prometheus and visualize metrics with Grafana dashboards.',
 699.00, 'Intermediate', 5,
 'Prometheus, PromQL, Grafana Dashboards, Alerting, Loki (Logs), Jaeger (Tracing), ELK Stack',
 'course', 0, 'published'),

-- ══════════════════════════════════════════════════════════════════════
-- 12. 🖥️ OS & NETWORKING  (category_id = 12)
-- ══════════════════════════════════════════════════════════════════════

(3, 12, 'Networking Fundamentals — CompTIA Network+ Prep',
 'Understand how the internet works. OSI model, TCP/IP, subnetting, DNS, DHCP, routing, and switching.',
 699.00, 'Beginner', 8,
 'OSI Model, TCP/IP, Subnetting, VLANs, Routing, Switching, DNS, DHCP, NAT, Firewalls, Wireless',
 'certification', 0, 'published'),

(3, 12, 'Linux System Administration',
 'Administer Linux servers in production. User management, disk management, services, hardening, and automation.',
 699.00, 'Intermediate', 8,
 'User/Group Management, LVM, Systemd, Networking Config, Apache/Nginx, Firewalld, SELinux, Cron, Logs',
 'course', 0, 'published'),

(3, 12, 'Windows Server Administration',
 'Manage Windows Server environments. Active Directory, Group Policy, DNS, DHCP, and Hyper-V virtualization.',
 699.00, 'Intermediate', 8,
 'Active Directory, Group Policy, DNS/DHCP, Remote Desktop, Hyper-V, PowerShell, WSUS, Backup & Recovery',
 'course', 0, 'published'),

(3, 12, 'Cisco Networking — CCNA Certification Prep',
 'Pass the CCNA 200-301 exam. In-depth Cisco IOS, routing protocols (OSPF, EIGRP), switching, VLANs, and WAN technologies.',
 999.00, 'Intermediate', 12,
 'Cisco IOS CLI, OSPF, EIGRP, BGP Basics, VLANs, STP, Inter-VLAN Routing, ACLs, NAT, WAN, IPv6',
 'certification', 1, 'published'),

-- ══════════════════════════════════════════════════════════════════════
-- 13. 🎨 UI/UX DESIGN  (category_id = 13)
-- ══════════════════════════════════════════════════════════════════════

(2, 13, 'UI/UX Design Fundamentals',
 'The complete introduction to UI/UX. Design thinking, user research, wireframing, usability testing, and design principles.',
 499.00, 'Beginner', 5,
 'Design Thinking, User Research, Wireframing, Usability Testing, Heuristics, Color Theory, Typography',
 'course', 0, 'published'),

(2, 13, 'Figma — Complete UI Design & Prototyping',
 'Master the industry-standard design tool. Build design systems, interactive prototypes, and hand off to developers.',
 599.00, 'Beginner', 6,
 'Figma Interface, Components, Auto Layout, Variables, Design Systems, Prototyping, Developer Handoff, FigJam',
 'course', 1, 'published'),

(2, 13, 'Adobe XD & Illustrator for UI Design',
 'Design polished interfaces with Adobe XD and create custom icon sets and illustrations with Illustrator.',
 599.00, 'Intermediate', 6,
 'XD Artboards, Components, Prototyping, Sharing, Illustrator Shapes, Icons, Vectors, Export for Web',
 'course', 0, 'published'),

(2, 13, 'UX Research & User-Centered Design',
 'Make design decisions backed by data. User interviews, surveys, A/B testing, journey mapping, and accessibility.',
 699.00, 'Intermediate', 6,
 'User Interviews, Surveys, Personas, Journey Maps, A/B Testing, Heatmaps, WCAG Accessibility, Metrics',
 'course', 0, 'published'),

(2, 13, 'Motion Design & Micro-Animations with After Effects',
 'Bring interfaces to life with animations. Create micro-interactions, loading animations, and Lottie animations for apps.',
 699.00, 'Intermediate', 5,
 'After Effects Basics, Keyframes, Easing, Lottie Export, Motion Principles, UI Animation, Micro-interactions',
 'course', 0, 'published'),

-- ══════════════════════════════════════════════════════════════════════
-- 14. 🧾 EMERGING TECHNOLOGIES  (category_id = 14)
-- ══════════════════════════════════════════════════════════════════════

(3, 14, 'Blockchain Development — Ethereum & Solidity',
 'Build decentralized applications on Ethereum. Solidity smart contracts, Web3.js, Hardhat, and deploy to testnets.',
 999.00, 'Intermediate', 10,
 'Solidity, Smart Contracts, ERC-20/ERC-721, Hardhat, Ethers.js, MetaMask, IPFS, DeFi Concepts',
 'course', 0, 'published'),

(3, 14, 'Web3 & Decentralized Applications (DApps)',
 'Build the next generation of the internet. Full-stack DApp development with React, Solidity, The Graph, and IPFS.',
 1099.00, 'Advanced', 10,
 'Web3.js/Ethers.js, NFTs, DeFi Protocols, The Graph, IPFS/Filecoin, Layer 2 Solutions, Wallet Integration',
 'course', 0, 'published'),

(3, 14, 'IoT — Internet of Things Development',
 'Connect the physical world to the internet. Arduino, Raspberry Pi, sensor integration, MQTT protocol, and cloud IoT platforms.',
 799.00, 'Intermediate', 8,
 'Arduino, Raspberry Pi, Sensors, MQTT, AWS IoT, Node-RED, Edge Computing, Security, Real-Time Dashboards',
 'course', 0, 'published'),

(3, 14, 'Augmented Reality (AR) Development',
 'Build immersive AR experiences for iOS (ARKit), Android (ARCore), and the web (WebXR) using Unity.',
 999.00, 'Advanced', 10,
 'ARKit, ARCore, WebXR, Unity AR Foundation, Plane Detection, Image Tracking, Object Occlusion, AR Cloud',
 'course', 0, 'published'),

(3, 14, 'Virtual Reality (VR) Development with Unity',
 'Create immersive VR experiences for Meta Quest, Vive, and SteamVR using Unity\'s XR Interaction Toolkit.',
 999.00, 'Advanced', 10,
 'XR Interaction Toolkit, Locomotion, Hand Tracking, UI in VR, Physics Interactions, Meta Quest Publishing',
 'course', 0, 'published'),

(2, 14, 'Prompt Engineering — AI Power User',
 'Master the art of communicating with AI. Chain-of-thought prompting, few-shot learning, and building AI workflows.',
 299.00, 'Beginner', 4,
 'Zero-Shot, Few-Shot, Chain-of-Thought, ReAct, Prompt Templates, AI Agents, GPT-4o, Claude, Gemini',
 'course', 1, 'published'),

(2, 14, 'AI Agents & Automation with n8n & LangChain',
 'Build autonomous AI agents and no-code automation workflows. n8n, LangChain, CrewAI, and multi-agent systems.',
 799.00, 'Intermediate', 6,
 'LangChain Agents, CrewAI, n8n Automation, Tool Use, Memory, RAG, Multi-Agent Systems, API Integration',
 'course', 1, 'published'),

-- ══════════════════════════════════════════════════════════════════════
-- 15. 🗺️ CAREER ROADMAPS  (category_id = 15)
-- ══════════════════════════════════════════════════════════════════════

(2, 15, 'Full Stack Developer Career Roadmap',
 'The complete guided path from zero to job-ready full-stack developer. HTML → CSS → JS → React → Node.js → MongoDB → DevOps.',
 1999.00, 'Beginner → Advanced', 36,
 'HTML/CSS, JavaScript, React, Node.js, Express, MongoDB, REST APIs, Git, Docker, Cloud Deployment, Portfolio',
 'roadmap', 1, 'published'),

(2, 15, 'Data Scientist Career Roadmap',
 'From Python basics to landing a data science job. Python → Statistics → Pandas → ML → Deep Learning → MLOps → Portfolio.',
 1999.00, 'Beginner → Advanced', 32,
 'Python, Statistics, EDA, Machine Learning, Deep Learning, SQL, Power BI, Model Deployment, GitHub Portfolio',
 'roadmap', 1, 'published'),

(3, 15, 'DevOps Engineer Career Roadmap',
 'Become a sought-after DevOps Engineer. Linux → Git → Docker → Kubernetes → CI/CD → Cloud → Monitoring → IaC.',
 1999.00, 'Intermediate → Advanced', 28,
 'Linux, Git, Docker, Kubernetes, Jenkins, GitHub Actions, AWS/GCP, Terraform, Ansible, Prometheus/Grafana',
 'roadmap', 1, 'published'),

(3, 15, 'Android Developer Career Roadmap',
 'Go from zero to publishing your first Android app. Kotlin → Jetpack Compose → MVVM → API Integration → Play Store.',
 1799.00, 'Beginner → Advanced', 28,
 'Kotlin, Jetpack Compose, MVVM, Room, Retrofit, Hilt, Firebase, Testing, Google Play Publishing',
 'roadmap', 0, 'published'),

(3, 15, 'Cybersecurity Analyst Career Roadmap',
 'Break into the high-demand cybersecurity industry. Networking → Linux → Security+ → Ethical Hacking → SIEM → DFIR.',
 1799.00, 'Beginner → Advanced', 32,
 'Networking, Linux, CompTIA Security+, Ethical Hacking, Kali Linux, SIEM Tools, Incident Response, DFIR',
 'roadmap', 1, 'published'),

(2, 15, 'UI/UX Designer Career Roadmap',
 'Design stunning user experiences and land your first design job. Design Fundamentals → Figma → UX Research → Portfolio.',
 1499.00, 'Beginner → Advanced', 20,
 'Design Principles, Figma, Prototyping, UX Research, Design Systems, Portfolio Building, Freelancing Tips',
 'roadmap', 0, 'published'),

-- ══════════════════════════════════════════════════════════════════════
-- 16. 🎓 CERTIFICATION TRACKS  (category_id = 16)
-- ══════════════════════════════════════════════════════════════════════

(3, 16, 'AWS Certified Solutions Architect Certification Track',
 'A structured certification track covering CLF-C02 → SAA-C03 → DVA-C02. Complete with practice exams and hands-on labs.',
 1499.00, 'Intermediate', 16,
 'AWS Core Services, Architecture, Security, High Availability, Cost Optimization, Practice Exams, Labs',
 'certification', 1, 'published'),

(3, 16, 'Google Professional Data Engineer Certification Track',
 'Prepare for Google\'s Professional Data Engineer exam with BigQuery, Dataflow, Pub/Sub, and ML on GCP.',
 1299.00, 'Advanced', 12,
 'BigQuery, Dataflow, Pub/Sub, Cloud Composer, Vertex AI, Data Security, GCP Architecture, Practice Tests',
 'certification', 0, 'published'),

-- ══════════════════════════════════════════════════════════════════════
-- 17. 💼 INTERNSHIP-READY  (category_id = 17)
-- ══════════════════════════════════════════════════════════════════════

(2, 17, 'Internship-Ready Web Developer Bootcamp',
 'Build the skills and portfolio needed to land a web development internship. Git, HTML, CSS, JS, React, and 3 real projects.',
 999.00, 'Beginner → Advanced', 16,
 'HTML/CSS, JavaScript, React, Git/GitHub, REST APIs, Portfolio Projects, Resume Building, Interview Prep',
 'internship', 1, 'published'),

(2, 17, 'Internship-Ready Data Analyst Bootcamp',
 'Get internship-ready as a data analyst. Excel → SQL → Python → Power BI → 3 real capstone projects.',
 899.00, 'Beginner → Advanced', 12,
 'Excel, SQL, Python, Pandas, Power BI, Tableau, Data Cleaning, EDA, Storytelling, Portfolio Projects',
 'internship', 1, 'published');

-- =====================================================================
--  QUICK VERIFICATION QUERIES (run these to check the seeded data)
-- =====================================================================
-- SELECT COUNT(*) AS total_courses FROM courses;
-- SELECT c.name AS category, COUNT(co.id) AS courses FROM categories c LEFT JOIN courses co ON co.category_id = c.id GROUP BY c.name;
-- SELECT title, difficulty, duration_weeks FROM courses WHERE duration_weeks < 4;
