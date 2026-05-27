# Système d'Évaluation des Enseignements ESI

## Description du Projet

Ce projet est un système complet d'évaluation des enseignements pour l'École Supérieure d'Informatique (ESI). Il permet aux étudiants d'évaluer leurs enseignants et aux administrateurs de gérer et analyser ces évaluations.

## Fonctionnalités Principales

### Pour les Étudiants
- Connexion sécurisée avec identifiants étudiants
- Évaluation des enseignants par matière
- Critères d'évaluation multiples (pédagogie, disponibilité, clarté, etc.)
- Commentaires libres
- Historique des évaluations

### Pour les Enseignants
- Consultation des évaluations reçues
- Statistiques et graphiques de performance
- Filtrage par période et matière
- Export des rapports

### Pour les Administrateurs
- Gestion des utilisateurs (étudiants, enseignants, admins)
- Gestion des matières et des affectations
- Tableaux de bord avec statistiques globales
- Génération de rapports détaillés
- Configuration du système

## Architecture Technique

### Backend
- **Framework**: PHP 8.1+ avec Laravel
- **Base de données**: MySQL 8.0
- **API**: RESTful API avec authentification JWT
- **Validation**: Validation des données côté serveur

### Frontend
- **Framework**: Vue.js 3 avec Composition API
- **UI**: Tailwind CSS pour un design moderne
- **Charts**: Chart.js pour les graphiques
- **Responsive**: Design adaptatif mobile/desktop

### Sécurité
- Authentification JWT
- Hachage des mots de passe (bcrypt)
- Protection CSRF
- Validation des données
- Gestion des permissions

## Structure du Projet

```
evalution_esi/
├── backend/                 # API Laravel
│   ├── app/
│   │   ├── Http/
│   │   ├── Models/
│   │   └── Services/
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/
│   └── routes/
├── frontend/                # Application Vue.js
│   ├── src/
│   │   ├── components/
│   │   ├── views/
│   │   ├── router/
│   │   └── store/
│   └── public/
├── database/                # Scripts SQL
└── docs/                    # Documentation
```

## Installation

### Prérequis
- PHP 8.1+
- Composer
- Node.js 16+
- MySQL 8.0
- WAMP/XAMPP (pour le développement local)

### Installation Backend
```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
```

### Installation Frontend
```bash
cd frontend
npm install
npm run dev
```

## Base de Données

Le système utilise les tables principales suivantes :
- `users` : Utilisateurs (étudiants, enseignants, admins)
- `matieres` : Matières enseignées
- `evaluations` : Évaluations des enseignants
- `criteria` : Critères d'évaluation
- `user_matieres` : Association enseignants-matieres

## API Endpoints

### Authentification
- `POST /api/auth/login`
- `POST /api/auth/logout`
- `POST /api/auth/refresh`

### Évaluations
- `GET /api/evaluations`
- `POST /api/evaluations`
- `GET /api/evaluations/{id}`
- `PUT /api/evaluations/{id}`

### Utilisateurs
- `GET /api/users`
- `POST /api/users`
- `PUT /api/users/{id}`
- `DELETE /api/users/{id}`

## Développement

### Commandes utiles
```bash
# Backend
php artisan serve
php artisan migrate:fresh --seed

# Frontend
npm run dev
npm run build
```

## Contribution

1. Fork le projet
2. Créer une branche feature (`git checkout -b feature/AmazingFeature`)
3. Commit les changements (`git commit -m 'Add some AmazingFeature'`)
4. Push vers la branche (`git push origin feature/AmazingFeature`)
5. Ouvrir une Pull Request

## Licence

Ce projet est développé pour l'École Supérieure d'Informatique (ESI).

## Support

Pour toute question ou problème, veuillez contacter l'équipe de développement. 