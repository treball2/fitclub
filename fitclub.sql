CREATE TABLE usuaris (
    id INT AUTO_INCREMENT PRIMARY KEY,
    alies VARCHAR(50) NOT NULL UNIQUE,
    correu VARCHAR(100) NOT NULL UNIQUE,
    contrasenya VARCHAR(255) NOT NULL,
    rol VARCHAR(20) NOT NULL DEFAULT 'soci',
    CONSTRAINT chk_usuaris_rol CHECK (rol IN ('soci', 'admin'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE activitats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom_activitat VARCHAR(100) NOT NULL,
    data_activitat DATE NOT NULL,
    hora_inici TIME NOT NULL,
    hora_fi TIME NULL,
    places_maximes INT NOT NULL CHECK (places_maximes > 0),
    sala VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE inscripcions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuari_id INT NOT NULL,
    activitat_id INT NOT NULL,
    data_inscripcio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_usuari_activitat UNIQUE (usuari_id, activitat_id),
    CONSTRAINT fk_inscripcions_usuari FOREIGN KEY (usuari_id) REFERENCES usuaris(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_inscripcions_activitat FOREIGN KEY (activitat_id) REFERENCES activitats(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dades d'exemple per provar el catàleg i l'aforament (el 2027-01-08 és divendres)
INSERT INTO activitats (nom_activitat, data_activitat, hora_inici, hora_fi, places_maximes, sala) VALUES
('Ioga Vinyasa', '2027-01-08', '18:00:00', '19:00:00', 15, 'Sala Zen'),
('Spinning Intens', '2027-01-08', '19:30:00', '20:30:00', 12, 'Sala Cardio'),
('Pilates Terra', '2027-01-11', '10:00:00', '11:00:00', 10, 'Sala Wellness'),
('CrossFit Funcional', '2027-01-12', '18:30:00', '19:30:00', 2, 'Box Principal');
