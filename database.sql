
CREATE DATABASE IF NOT EXISTS library_management;

USE library_management;

-- 1. Books Table
CREATE TABLE Books (
    Book_ID INT AUTO_INCREMENT PRIMARY KEY,
    Title VARCHAR(100) NOT NULL,
    Author VARCHAR(100) NOT NULL,
    Category VARCHAR(50),
    Total_Copies INT NOT NULL,
    Available_Copies INT NOT NULL
);

-- 2. Students Table
CREATE TABLE Students (
    Student_ID INT AUTO_INCREMENT PRIMARY KEY,
    Name VARCHAR(100) NOT NULL,
    Email VARCHAR(100) UNIQUE,
    Phone VARCHAR(15),
    Department VARCHAR(50)
);

-- 3. Issue and Return Table
CREATE TABLE Issue_Return (
    Issue_ID INT AUTO_INCREMENT PRIMARY KEY,
    Book_ID INT,
    Student_ID INT,
    Issue_Date DATE,
    Due_Date DATE,
    Return_Date DATE,
    Status VARCHAR(20) DEFAULT 'Issued',

    FOREIGN KEY (Book_ID) REFERENCES Books(Book_ID),
    FOREIGN KEY (Student_ID) REFERENCES Students(Student_ID)
);
