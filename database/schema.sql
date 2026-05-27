-- =====================================================
-- Système d'Évaluation des Enseignements ESI
-- Script de création de la base de données
-- =====================================================

-- Création de la base de données (si elle n'existe pas)
-- CREATE DATABASE IF NOT EXISTS evaluation_esi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE evaluation_esi;

-- =====================================================
-- Table des rôles utilisateurs
-- ===================================================== gyd
CREATE TABLE IF NOT EXISTS roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- Table des utilisateurs
-- =====================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matricule VARCHAR(20) UNIQUE,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role_id INT NOT NULL,
    date_naissance DATE,
    telephone VARCHAR(20),
    adresse TEXT,
    photo VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    email_verified_at TIMESTAMP NULL,
    remember_token VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT
);

-- =====================================================
-- Table des départements
-- =====================================================
CREATE TABLE IF NOT EXISTS departements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    code VARCHAR(10) UNIQUE NOT NULL,
    description TEXT,
    chef_departement_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (chef_departement_id) REFERENCES users(id) ON DELETE SET NULL
);

-- =====================================================
-- Table des niveaux d'études
-- =====================================================
CREATE TABLE IF NOT EXISTS niveaux (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    code VARCHAR(10) UNIQUE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- Table des matières
-- =====================================================
CREATE TABLE IF NOT EXISTS matieres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    code VARCHAR(20) UNIQUE NOT NULL,
    description TEXT,
    credits INT DEFAULT 0,
    heures_cours INT DEFAULT 0,
    heures_tp INT DEFAULT 0,
    departement_id INT,
    niveau_id INT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (departement_id) REFERENCES departements(id) ON DELETE SET NULL,
    FOREIGN KEY (niveau_id) REFERENCES niveaux(id) ON DELETE SET NULL
);

-- =====================================================
-- Table des critères d'évaluation
-- =====================================================
CREATE TABLE IF NOT EXISTS criteria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    description TEXT,
    poids DECIMAL(3,2) DEFAULT 1.00,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- Table des évaluations
-- =====================================================
CREATE TABLE IF NOT EXISTS evaluations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    etudiant_id INT NOT NULL,
    enseignant_id INT NOT NULL,
    matiere_id INT NOT NULL,
    semestre VARCHAR(20) NOT NULL,
    annee_academique VARCHAR(9) NOT NULL,
    note_globale DECIMAL(3,2),
    commentaire TEXT,
    is_anonymous BOOLEAN DEFAULT FALSE,
    is_submitted BOOLEAN DEFAULT FALSE,
    submitted_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (etudiant_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (enseignant_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (matiere_id) REFERENCES matieres(id) ON DELETE CASCADE,
    UNIQUE KEY unique_evaluation (etudiant_id, enseignant_id, matiere_id, semestre, annee_academique)
);

-- =====================================================
-- Table des détails d'évaluation (notes par critère)
-- =====================================================
CREATE TABLE IF NOT EXISTS evaluation_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evaluation_id INT NOT NULL,
    critere_id INT NOT NULL,
    note DECIMAL(3,2) NOT NULL CHECK (note >= 0 AND note <= 5),
    commentaire TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (evaluation_id) REFERENCES evaluations(id) ON DELETE CASCADE,
    FOREIGN KEY (critere_id) REFERENCES criteria(id) ON DELETE CASCADE,
    UNIQUE KEY unique_evaluation_critere (evaluation_id, critere_id)
);

-- =====================================================
-- Table des affectations enseignants-matieres
-- =====================================================
CREATE TABLE IF NOT EXISTS enseignant_matieres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    enseignant_id INT NOT NULL,
    matiere_id INT NOT NULL,
    semestre VARCHAR(20) NOT NULL,
    annee_academique VARCHAR(9) NOT NULL,
    heures_attribuees INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (enseignant_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (matiere_id) REFERENCES matieres(id) ON DELETE CASCADE,
    UNIQUE KEY unique_affectation (enseignant_id, matiere_id, semestre, annee_academique)
);

-- =====================================================
-- Table des inscriptions étudiants-matieres
-- =====================================================
CREATE TABLE IF NOT EXISTS etudiant_matieres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    etudiant_id INT NOT NULL,
    matiere_id INT NOT NULL,
    semestre VARCHAR(20) NOT NULL,
    annee_academique VARCHAR(9) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (etudiant_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (matiere_id) REFERENCES matieres(id) ON DELETE CASCADE,
    UNIQUE KEY unique_inscription (etudiant_id, matiere_id, semestre, annee_academique)
);

-- =====================================================
-- Table des sessions d'évaluation
-- =====================================================
CREATE TABLE IF NOT EXISTS sessions_evaluation (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    description TEXT,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    semestre VARCHAR(20) NOT NULL,
    annee_academique VARCHAR(9) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- Table des logs d'activité
-- =====================================================
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- =====================================================
-- Table des paramètres système
-- =====================================================
CREATE TABLE IF NOT EXISTS system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cle VARCHAR(100) UNIQUE NOT NULL,
    valeur TEXT,
    description TEXT,
    type VARCHAR(20) DEFAULT 'string',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- Insertion des données de base
-- =====================================================

-- Insertion des rôles
INSERT INTO roles (nom, description) VALUES
('admin', 'Administrateur système'),
('enseignant', 'Enseignant'),
('etudiant', 'Étudiant'),
('chef_departement', 'Chef de département');

-- Insertion des critères d'évaluation
INSERT INTO criteria (nom, description, poids) VALUES
('Pédagogie', 'Qualité de l\'enseignement et de la transmission des connaissances', 1.00),
('Disponibilité', 'Accessibilité et disponibilité de l\'enseignant', 0.80),
('Clarté', 'Clarté des explications et de la présentation', 1.00),
('Organisation', 'Organisation du cours et respect du planning', 0.90),
('Support de cours', 'Qualité et pertinence des supports de cours', 0.70),
('Interactivité', 'Encouragement à la participation et aux questions', 0.80),
('Évaluation', 'Équité et clarté des méthodes d\'évaluation', 0.90),
('Motivation', 'Capacité à motiver et intéresser les étudiants', 0.80);

-- Insertion des départements
INSERT INTO departements (nom, code, description) VALUES
('Informatique', 'INFO', 'Département d\'Informatique'),
('Mathématiques', 'MATH', 'Département de Mathématiques'),
('Électronique', 'ELEC', 'Département d\'Électronique'),
('Télécommunications', 'TELECOM', 'Département de Télécommunications');

-- Insertion des niveaux
INSERT INTO niveaux (nom, code, description) VALUES
('Licence 1', 'L1', 'Première année de licence'),
('Licence 2', 'L2', 'Deuxième année de licence'),
('Licence 3', 'L3', 'Troisième année de licence'),
('Master 1', 'M1', 'Première année de master'),
('Master 2', 'M2', 'Deuxième année de master');

-- Insertion des paramètres système
INSERT INTO system_settings (cle, valeur, description, type) VALUES
('site_name', 'Système d\'Évaluation ESI', 'Nom du site', 'string'),
('evaluation_min_note', '0', 'Note minimale pour les évaluations', 'integer'),
('evaluation_max_note', '5', 'Note maximale pour les évaluations', 'integer'),
('evaluation_anonymous', 'false', 'Autoriser les évaluations anonymes', 'boolean'),
('session_timeout', '3600', 'Timeout de session en secondes', 'integer');

-- =====================================================
-- Création des index pour optimiser les performances
-- =====================================================

-- Index pour les recherches fréquentes
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_matricule ON users(matricule);
CREATE INDEX idx_users_role ON users(role_id);
CREATE INDEX idx_evaluations_enseignant ON evaluations(enseignant_id);
CREATE INDEX idx_evaluations_matiere ON evaluations(matiere_id);
CREATE INDEX idx_evaluations_semestre_annee ON evaluations(semestre, annee_academique);
CREATE INDEX idx_matieres_departement ON matieres(departement_id);
CREATE INDEX idx_matieres_niveau ON matieres(niveau_id);
CREATE INDEX idx_activity_logs_user ON activity_logs(user_id);
CREATE INDEX idx_activity_logs_created ON activity_logs(created_at);

-- =====================================================
-- Fin du script
-- =====================================================
