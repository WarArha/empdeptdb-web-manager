
# EmpDeptDB Web Manager

A web-based Employee-Department Management System built using PHP, HTML, CSS, SQL Server, and XAMPP. The project provides a simple dashboard for managing employee and department records through a browser-based interface connected to a SQL Server database.

## Project Overview

This project was developed as a database management task. It connects a PHP web application with a Microsoft SQL Server database and allows users to manage employee and department data through forms, tables, search options, and joined database views.

The system demonstrates backend database handling using PHP classes, SQL queries, reusable functions, and a clean web interface.

## Features

- Add new employees
- Add new departments
- View all employees
- View all departments
- Update employee records
- Update department records
- Delete employee records
- Delete department records
- Search employee by Employee ID
- Search department by Department ID
- View joined employee and department data
- Browse any database table using a dropdown table viewer
- Handles NULL values in a readable format
- Displays database statistics such as total employees, departments, and tables

## Technologies Used

- PHP
- HTML
- CSS
- SQL Server
- XAMPP
- SQLSRV PHP Driver
- Object-Oriented Programming

## Folder Structure

```text
i240633_A_lab10/
│
├── index.php
├── config.php
│
└── classes/
    ├── database.php
    ├── employee.php
    └── department.php
