CREATE TABLE role_permissions (
    role_code VARCHAR(20) NOT NULL,
    permission_code VARCHAR(45) NOT NULL,
    PRIMARY KEY(role_code, permission_code),
    FOREIGN KEY (role_code) REFERENCES roles(code)
) ENGINE=InnoDB;
