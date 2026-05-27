-- =====================================================
-- Système d'Évaluation des Enseignements ESI
-- Script d'insertion des données de test
-- =====================================================

-- =====================================================
-- Insertion des utilisateurs de test
-- =====================================================

-- Administrateur
INSERT INTO users (matricule, nom, prenom, email, password, role_id, telephone) VALUES
('ADMIN001', 'Admin', 'Système', 'admin@esi.dz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, '0123456789');

-- Enseignants
INSERT INTO users (matricule, nom, prenom, email, password, role_id, telephone) VALUES
('ENS001', 'Boukhalfa', 'Ahmed', 'ahmed.boukhalfa@esi.dz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, '0123456790'),
('ENS002', 'Benali', 'Fatima', 'fatima.benali@esi.dz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, '0123456791'),
('ENS003', 'Khelifi', 'Mohamed', 'mohamed.khelifi@esi.dz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, '0123456792'),
('ENS004', 'Zerrouki', 'Samira', 'samira.zerrouki@esi.dz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, '0123456793'),
('ENS005', 'Mansouri', 'Karim', 'karim.mansouri@esi.dz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, '0123456794');

-- Étudiants
INSERT INTO users (matricule, nom, prenom, email, password, role_id, telephone) VALUES
('ETU001', 'Bouaziz', 'Yasmine', 'yasmine.bouaziz@student.esi.dz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, '0123456795'),
('ETU002', 'Chaabane', 'Omar', 'omar.chaabane@student.esi.dz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, '0123456796'),
('ETU003', 'Dahmani', 'Lina', 'lina.dahmani@student.esi.dz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, '0123456797'),
('ETU004', 'Fellah', 'Riyad', 'riyad.fellah@student.esi.dz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, '0123456798'),
('ETU005', 'Guerfi', 'Nour', 'nour.guerfi@student.esi.dz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, '0123456799'),
('ETU006', 'Hamdi', 'Adam', 'adam.hamdi@student.esi.dz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, '0123456800'),
('ETU007', 'Ibrahim', 'Sara', 'sara.ibrahim@student.esi.dz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, '0123456801'),
('ETU008', 'Jabri', 'Tarek', 'tarek.jabri@student.esi.dz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, '0123456802'),
('ETU009', 'Kadri', 'Amina', 'amina.kadri@student.esi.dz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, '0123456803'),
('ETU010', 'Lounis', 'Bilal', 'bilal.lounis@student.esi.dz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, '0123456804');

-- Chef de département
INSERT INTO users (matricule, nom, prenom, email, password, role_id, telephone) VALUES
('CHEF001', 'Boukhalfa', 'Ahmed', 'chef.info@esi.dz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 4, '0123456805');

-- =====================================================
-- Mise à jour des chefs de département
-- =====================================================
UPDATE departements SET chef_departement_id = 11 WHERE code = 'INFO';

-- =====================================================
-- Insertion des matières
-- =====================================================

-- Matières Informatique L1
INSERT INTO matieres (nom, code, description, credits, heures_cours, heures_tp, departement_id, niveau_id) VALUES
('Introduction à l\'informatique', 'INFO101', 'Bases de l\'informatique et algorithmique', 6, 30, 30, 1, 1),
('Mathématiques pour l\'informatique', 'INFO102', 'Mathématiques discrètes et logique', 6, 30, 30, 1, 1),
('Programmation structurée', 'INFO103', 'Programmation en C et structures de données', 8, 40, 40, 1, 1),
('Architecture des ordinateurs', 'INFO104', 'Organisation et architecture des systèmes', 6, 30, 30, 1, 1);

-- Matières Informatique L2
INSERT INTO matieres (nom, code, description, credits, heures_cours, heures_tp, departement_id, niveau_id) VALUES
('Programmation orientée objet', 'INFO201', 'Programmation Java et concepts OOP', 8, 40, 40, 1, 2),
('Bases de données', 'INFO202', 'Conception et manipulation de bases de données', 8, 40, 40, 1, 2),
('Réseaux informatiques', 'INFO203', 'Architecture et protocoles réseau', 6, 30, 30, 1, 2),
('Systèmes d\'exploitation', 'INFO204', 'Fonctionnement des systèmes d\'exploitation', 6, 30, 30, 1, 2);

-- Matières Informatique L3
INSERT INTO matieres (nom, code, description, credits, heures_cours, heures_tp, departement_id, niveau_id) VALUES
('Développement web', 'INFO301', 'Technologies web et frameworks', 8, 40, 40, 1, 3),
('Intelligence artificielle', 'INFO302', 'Algorithmes et techniques d\'IA', 8, 40, 40, 1, 3),
('Sécurité informatique', 'INFO303', 'Sécurité des systèmes et réseaux', 6, 30, 30, 1, 3),
('Projet de fin d\'études', 'INFO304', 'Projet intégrateur', 12, 20, 100, 1, 3);

-- Matières Mathématiques
INSERT INTO matieres (nom, code, description, credits, heures_cours, heures_tp, departement_id, niveau_id) VALUES
('Algèbre linéaire', 'MATH101', 'Espaces vectoriels et applications linéaires', 6, 30, 30, 2, 1),
('Analyse mathématique', 'MATH102', 'Fonctions, limites et continuité', 6, 30, 30, 2, 1),
('Probabilités et statistiques', 'MATH201', 'Théorie des probabilités et statistiques', 6, 30, 30, 2, 2);

-- =====================================================
-- Affectation des enseignants aux matières (2024-2025, S1)
-- =====================================================

-- Enseignant 1 (Boukhalfa Ahmed)
INSERT INTO enseignant_matieres (enseignant_id, matiere_id, semestre, annee_academique, heures_attribuees) VALUES
(2, 1, 'S1', '2024-2025', 60),
(2, 3, 'S1', '2024-2025', 80);

-- Enseignant 2 (Benali Fatima)
INSERT INTO enseignant_matieres (enseignant_id, matiere_id, semestre, annee_academique, heures_attribuees) VALUES
(3, 2, 'S1', '2024-2025', 60),
(3, 4, 'S1', '2024-2025', 60);

-- Enseignant 3 (Khelifi Mohamed)
INSERT INTO enseignant_matieres (enseignant_id, matiere_id, semestre, annee_academique, heures_attribuees) VALUES
(4, 5, 'S1', '2024-2025', 80),
(4, 6, 'S1', '2024-2025', 80);

-- Enseignant 4 (Zerrouki Samira)
INSERT INTO enseignant_matieres (enseignant_id, matiere_id, semestre, annee_academique, heures_attribuees) VALUES
(5, 7, 'S1', '2024-2025', 60),
(5, 8, 'S1', '2024-2025', 60);

-- Enseignant 5 (Mansouri Karim)
INSERT INTO enseignant_matieres (enseignant_id, matiere_id, semestre, annee_academique, heures_attribuees) VALUES
(6, 9, 'S1', '2024-2025', 80),
(6, 10, 'S1', '2024-2025', 80);

-- =====================================================
-- Inscription des étudiants aux matières (2024-2025, S1)
-- =====================================================

-- Étudiants L1
INSERT INTO etudiant_matieres (etudiant_id, matiere_id, semestre, annee_academique) VALUES
-- Étudiant 1
(7, 1, 'S1', '2024-2025'),
(7, 2, 'S1', '2024-2025'),
(7, 3, 'S1', '2024-2025'),
(7, 4, 'S1', '2024-2025'),
-- Étudiant 2
(8, 1, 'S1', '2024-2025'),
(8, 2, 'S1', '2024-2025'),
(8, 3, 'S1', '2024-2025'),
(8, 4, 'S1', '2024-2025'),
-- Étudiant 3
(9, 1, 'S1', '2024-2025'),
(9, 2, 'S1', '2024-2025'),
(9, 3, 'S1', '2024-2025'),
(9, 4, 'S1', '2024-2025');

-- Étudiants L2
INSERT INTO etudiant_matieres (etudiant_id, matiere_id, semestre, annee_academique) VALUES
-- Étudiant 4
(10, 5, 'S1', '2024-2025'),
(10, 6, 'S1', '2024-2025'),
(10, 7, 'S1', '2024-2025'),
(10, 8, 'S1', '2024-2025'),
-- Étudiant 5
(11, 5, 'S1', '2024-2025'),
(11, 6, 'S1', '2024-2025'),
(11, 7, 'S1', '2024-2025'),
(11, 8, 'S1', '2024-2025');

-- Étudiants L3
INSERT INTO etudiant_matieres (etudiant_id, matiere_id, semestre, annee_academique) VALUES
-- Étudiant 6
(12, 9, 'S1', '2024-2025'),
(12, 10, 'S1', '2024-2025'),
(12, 11, 'S1', '2024-2025'),
(12, 12, 'S1', '2024-2025'),
-- Étudiant 7
(13, 9, 'S1', '2024-2025'),
(13, 10, 'S1', '2024-2025'),
(13, 11, 'S1', '2024-2025'),
(13, 12, 'S1', '2024-2025');

-- =====================================================
-- Création d'une session d'évaluation
-- =====================================================
INSERT INTO sessions_evaluation (nom, description, date_debut, date_fin, semestre, annee_academique) VALUES
('Évaluation S1 2024-2025', 'Session d\'évaluation du premier semestre 2024-2025', '2024-12-01', '2024-12-31', 'S1', '2024-2025');

-- =====================================================
-- Insertion de quelques évaluations de test
-- =====================================================

-- Évaluation 1
INSERT INTO evaluations (etudiant_id, enseignant_id, matiere_id, semestre, annee_academique, note_globale, commentaire, is_submitted, submitted_at) VALUES
(7, 2, 1, 'S1', '2024-2025', 4.2, 'Excellent cours, très clair et bien organisé.', TRUE, NOW());

-- Détails de l'évaluation 1
INSERT INTO evaluation_details (evaluation_id, critere_id, note, commentaire) VALUES
(1, 1, 4.5, 'Très bonne pédagogie'),
(1, 2, 4.0, 'Disponible pour les questions'),
(1, 3, 4.5, 'Explications très claires'),
(1, 4, 4.0, 'Cours bien organisé'),
(1, 5, 4.0, 'Supports de cours utiles'),
(1, 6, 4.5, 'Encourage la participation'),
(1, 7, 4.0, 'Évaluation équitable'),
(1, 8, 4.5, 'Très motivant');

-- Évaluation 2
INSERT INTO evaluations (etudiant_id, enseignant_id, matiere_id, semestre, annee_academique, note_globale, commentaire, is_submitted, submitted_at) VALUES
(8, 2, 1, 'S1', '2024-2025', 3.8, 'Bon cours, quelques points à améliorer.', TRUE, NOW());

-- Détails de l'évaluation 2
INSERT INTO evaluation_details (evaluation_id, critere_id, note, commentaire) VALUES
(2, 1, 4.0, 'Bonne pédagogie'),
(2, 2, 3.5, 'Assez disponible'),
(2, 3, 4.0, 'Explications claires'),
(2, 4, 3.5, 'Organisation correcte'),
(2, 5, 3.5, 'Supports corrects'),
(2, 6, 4.0, 'Bonne interactivité'),
(2, 7, 3.5, 'Évaluation correcte'),
(2, 8, 4.0, 'Motivant');

-- Évaluation 3
INSERT INTO evaluations (etudiant_id, enseignant_id, matiere_id, semestre, annee_academique, note_globale, commentaire, is_submitted, submitted_at) VALUES
(10, 4, 5, 'S1', '2024-2025', 4.5, 'Excellent enseignant, cours passionnant.', TRUE, NOW());

-- Détails de l'évaluation 3
INSERT INTO evaluation_details (evaluation_id, critere_id, note, commentaire) VALUES
(3, 1, 4.5, 'Excellente pédagogie'),
(3, 2, 4.5, 'Très disponible'),
(3, 3, 4.5, 'Explications parfaites'),
(3, 4, 4.5, 'Organisation exemplaire'),
(3, 5, 4.0, 'Supports de qualité'),
(3, 6, 4.5, 'Très interactif'),
(3, 7, 4.5, 'Évaluation excellente'),
(3, 8, 4.5, 'Extrêmement motivant');

-- =====================================================
-- Insertion de logs d'activité de test
-- =====================================================
INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES
(1, 'LOGIN', 'Connexion administrateur', '192.168.1.100'),
(2, 'LOGIN', 'Connexion enseignant', '192.168.1.101'),
(7, 'LOGIN', 'Connexion étudiant', '192.168.1.102'),
(7, 'EVALUATION_CREATED', 'Création d\'une évaluation', '192.168.1.102'),
(8, 'LOGIN', 'Connexion étudiant', '192.168.1.103'),
(8, 'EVALUATION_CREATED', 'Création d\'une évaluation', '192.168.1.103');

-- =====================================================
-- Fin du script
-- ===================================================== 