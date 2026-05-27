# Frontend - Système d'Évaluation des Enseignements ESI

## Description

Interface utilisateur du système d'évaluation des enseignements de l'ESI. Cette application React permet aux étudiants d'évaluer leurs enseignants et aux enseignants/administrateurs de consulter les statistiques.

## Fonctionnalités

- 🔐 Authentification sécurisée
- 📝 Création et gestion des évaluations
- 📊 Visualisation des statistiques avec graphiques
- 🎨 Interface moderne et responsive
- 🔄 Mise à jour en temps réel

## Technologies utilisées

- React 18
- React Router 6
- Chart.js & React-Chartjs-2
- Material-UI
- Bootstrap 5
- Axios

## Prérequis

- Node.js 16+
- npm ou yarn

## Installation

1. Cloner le repository
```bash
git clone <repository-url>
cd frontend
```

2. Installer les dépendances
```bash
npm install
```

3. Configurer les variables d'environnement
```bash
cp .env.example .env
```
Modifier les variables dans `.env` selon votre environnement.

4. Lancer l'application en développement
```bash
npm run dev
```

5. Pour la production
```bash
npm run build
```

## Structure du projet

```
frontend/
├── src/
│   ├── components/     # Composants réutilisables
│   ├── pages/         # Pages de l'application
│   ├── services/      # Services API
│   ├── api/           # Configuration Axios
│   └── assets/        # Ressources statiques
├── public/            # Fichiers publics
└── index.html         # Point d'entrée HTML
```

## Composants principaux

- `Login` : Authentification des utilisateurs
- `Dashboard` : Tableau de bord personnalisé
- `Evaluations` : Gestion des évaluations
- `Statistics` : Visualisation des statistiques

## Services API

- `AuthService` : Gestion de l'authentification
- `EvaluationService` : CRUD des évaluations
- `StatistiqueService` : Statistiques et rapports
- `ReferentielService` : Données de référence

## Contribution

1. Fork le projet
2. Créer une branche (`git checkout -b feature/AmazingFeature`)
3. Commit les changements (`git commit -m 'Add some AmazingFeature'`)
4. Push vers la branche (`git push origin feature/AmazingFeature`)
5. Ouvrir une Pull Request

## Licence

Ce projet est développé pour l'École Supérieure d'Informatique (ESI).
