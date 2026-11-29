Customer Loyalty Rewards 
1. Project Overview
A web application for a factory that allows customers to earn loyalty points by entering unique codes found inside product boxes. Customers can redeem points for rewards, while the factory owner manages customers, codes and rewards.

2. Features
Customer:
Register and log in.

Enter product codes and earn 10 points per valid code.

View available rewards.

Redeem rewards using points.

View transaction history.

Admin:
Admin login and dashboard.

Generate unique product codes.

Add, edit, activate and deactivate rewards.

View and block/unblock customers.

Manage redemption requests.

Cancel requests and refund points.

4. Technologies Used
Frontend: HTML, CSS, JavaScript
Backend: PHP
Database: MySQL
Server: XAMPP
Editor: Visual Studio Code
Version Control: Git and GitHub

5. Database
Database name: customer_loyalty_rewards

Tables:

1. customers
2. admins
3. product_codes
4. rewards
5. redemptions
6. point_transactions

Setup Instructions
Install and open XAMPP.
Start Apache and MySQL.
Place the project inside C:\xampp\htdocs\.
Import the provided SQL file through phpMyAdmin.
Create .env using .env.example as a reference.
Configure database details and port.
Open the admin setup page and create the first admin account.

