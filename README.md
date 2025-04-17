# LusoPicTours – Professional Services Platform

LusoPicTours is a web application built with Symfony that connects professionals with clients. Professionals can create detailed service profiles, while clients can explore, book, and review those services. The platform also includes a messaging system, content moderation tools, and secure authentication workflows to ensure a smooth and trustworthy experience.

## 🚀 Features

- 🔐 **User Authentication**
  - Secure registration with email verification (JWT-based)
  - Login system with CSRF protection
  - Role-based access control (Admin, Client, Professional, Moderator)

- 👤 **Professional Profiles**
  - One-to-one link with the user account
  - Bio, location, coverage zone, portfolio
  - CRUD-enabled profile management

- 🛠️ **Services Management**
  - Professionals can create, edit, and manage their services
  - Includes availability, pricing, duration, media, and location
  - Moderation workflow for service approval

- 📅 **Reservations & Payments**
  - Clients can book services and send messages to professionals
  - Reservation tracking with status updates
  - Payments are logged and associated with reservations

- 💬 **Messaging System**
  - In-app messaging between users
  - Subject and timestamp included

- ⭐ **Reviews & Ratings**
  - Clients can leave feedback after a completed reservation
  - 1–5 star ratings with optional comments

- 🛡️ **Moderation Tools**
  - Admin/moderators can review and act on flagged items
  - Actions include approval, deletion, and comments

## 🛠️ Tech Stack

- **Framework**: Symfony 
- **Language**: PHP 8.3
- **Database**: PostgreSQL
- **Templating**: Twig
- **ORM**: Doctrine
- **Email testing**: Mailhog
- **Auth**: JWT (for email verification)
- **Environment**: Docker + Docker Compose

## 📦 Installation (with Docker)

1. Clone the repository:

   ```bash
   git clone https://github.com/MiguelNogueiraWD/lusopictours.git
   cd lusopictours
   ```

2. Create your `.env.local` file from the example:

   ```bash
   cp .env .env.local
   ```

   Then update values if needed, e.g.:

   ```dotenv
   DATABASE_URL="postgresql://symfony:symfony@db:5432/lusopictours?serverVersion=15&charset=utf8"
   MAILER_DSN=smtp://mailhog:1025
   ```

3. Build and start the containers:

   ```bash
   docker-compose up --build -d
   ```

4. Install PHP and JS dependencies inside the container:

   ```bash
   docker exec -it app composer install
   docker exec -it app npm install && npm run build
   ```

5. Run database migrations:

   ```bash
   docker exec -it app php bin/console doctrine:database:create --if-not-exists
   docker exec -it app php bin/console doctrine:migrations:migrate
   ```

6. Access the app:

   - Frontend: [http://localhost:8000](http://localhost:8000)
   - Mailhog UI: [http://localhost:8025](http://localhost:8025)

## 📂 Folder Structure

- `src/Entity`: Doctrine entities (User, ProfessionalProfile, Service, etc.)
- `src/Controller`: Symfony controllers
- `src/Form`: Symfony form types
- `templates/`: Twig templates
- `migrations/`: Database schema versioning
- `docker/`: Docker configuration files
- `docker-compose.yml`: Service orchestration

## ✅ Roadmap / TODO

- [ ] Add user dashboards for clients and professionals
- [ ] Integrate Stripe for real-time payments
- [ ] Multilingual support (EN/FR/PT)
- [ ] Progressive Web App (PWA) support
- [ ] Enhanced mobile-first design

## 🤝 Contributing

Feel free to fork the repo and submit a pull request. Please open an issue first for major changes so we can discuss them.

## 📄 License

Licensed under the [MIT License](LICENSE).

---
