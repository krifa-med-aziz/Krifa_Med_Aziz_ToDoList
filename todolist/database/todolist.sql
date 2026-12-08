-- Script de création de la base de données ToDo_List
-- SGBD : MySQL / MariaDB (encodage utf8mb4)

CREATE DATABASE IF NOT EXISTS todolist
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE todolist;

CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    done TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Données de test initiales
INSERT INTO tasks (title, done) VALUES
    ('Structurer le projet selon le patron MVC', 1),
    ('Configurer la connexion PDO avec requêtes préparées', 1),
    ('Implémenter le routage dans le front controller', 0),
    ('Tester la validation côté serveur et le pattern PRG', 0),
    ('Vérifier l\'affichage responsive sur mobile', 0);
