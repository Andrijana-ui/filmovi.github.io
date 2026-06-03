CREATE DATABASE IF NOT EXISTS videoteka;
USE videoteka;

CREATE TABLE korisnici(
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('korisnik','admin')
    DEFAULT 'korisnik'
);

CREATE TABLE filmovi(
    id INT AUTO_INCREMENT PRIMARY KEY,
    naslov VARCHAR(255) NOT NULL,
    zanr VARCHAR(100) NOT NULL,
    godina INT NOT NULL,
    trajanje INT NOT NULL,
    ocjena DECIMAL(3,1),
    reziser VARCHAR(255),
    drzava VARCHAR(100)
);

CREATE TABLE zeljeni_filmovi(
    id INT AUTO_INCREMENT PRIMARY KEY,
    korisnik_id INT NOT NULL,
    film_id INT NOT NULL,

    FOREIGN KEY (korisnik_id)
    REFERENCES korisnici(id)
    ON DELETE CASCADE,

    FOREIGN KEY (film_id)
    REFERENCES filmovi(id)
    ON DELETE CASCADE
);