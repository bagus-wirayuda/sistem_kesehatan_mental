ALTER TABLE users ADD COLUMN faculty_code VARCHAR(16) NULL,
ADD FOREIGN KEY (faculty_code) REFERENCES faculties(code);
