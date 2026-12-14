CREATE TABLE guidance (
 category CHAR(2) NOT NULL,
 tier TINYINT NOT NULL,
 tip VARCHAR(500) NOT NULL,
 PRIMARY KEY (category,tier),
 FOREIGN KEY (category,tier) REFERENCES thresholds(category,tier)
);
