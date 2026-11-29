1.what i gave a prompt-I am a college student creating for client for the loyalty reward for their customers.Create customer reistration and login pages for my customer loyalty rewards sstem.
Requirements:
Regitration should collect the customer's name, email, and password.
Redirect customers to their dashboard after successful login.
Use my eisting database tables and keep the code simple.

constraints:
Do not allow duplicate email addresses.
Login should verify the email and password.
Use PHP sessions to maintain login status.
What AI gave:
AI created the registration and login pages with ,duplicate email chechki

2.what i said to ai-Create the product code generation page for the admin and product code redemption page for customers.
Requirements:
A dmin should be able to generate unique product codes.
Each valid code should give 10 points.
Store the hased code in the database instead of the original code.
Customers should be able to entr a code from their purchased box.
A code must work only on e time.
Update the custome points blance after successful redemption.
Record the transation in the database

3.what i said to ai-Display available rewards and their required points.ustomers shoud only redeem rewards if they have enough points.
Deduct the requred points when a reward is requested.
Save each redmption in the database.
What AI gave:
aI creatd the customer rewards page, transaction history, and admin redeption manaement page.

4. what i agve to ai-cCreate an admin dashboard for my Customer Loyalty Rewards System.
Requirements:the total number of registered customers,the total product codes, unused codes, and redeemed codes.
Add navigation links to generate product codes, manage rewards, view customers, and manage redemption requests.
Use the existing database and make the dashboard simple and user-friendly.

What ai gave:
AI created an admin dashboard that displays important navigation links to the different admin features.

5.what i agve to ai-reate a transaction history page for customers.

Requirementsisplay all transactions made by the logged-in customerShow whether points were earned, redeemed, or refunded.
Display the number of points for each transaction.
Show the transaction date and description.etch records from the existing point_transactions table

What ai gave:customer who redeemed a product code should see an earned transaction with +10 points.
A customer who redeemed a reward should see a redeemed transaction with negative points.
The balance after each transaction should be displayed correctly.
A new customer with no transactions should see the appropriate message.

Mistake-
1.a i initially used the default mysql port instead of my xampp port, which was 3310.
How I found it: I received a connection error sayig that the target machine actively refused the connection.
How it was fixed: I informed AI about the corect port, and the database connection was updated to use port 3310. Later, I also configured the connection using the .env file.

2.Mistake: AI initially suggested using a GET link for a reward redemption action.
How I found it: i noticed that reeming a reward changes the customer's points, so it should not happen through a simple link.
How it was fixed: i change the ation to a POST form. The redmption process was updated to use a form submission.

3.Mistake: During the cancellation of a reward redemtion, the database initially did not allow another transaction to use the same redemption_id because of a uniqu index.
How I found it: When testing the refund feature, i saw a database error while trying to record the refuned points.
How it was fixed: i informed ai about the error. After understanding that one redemption could have both a dreducen and a refund transction, i removed the unique index on redemption_id using an SQL command. The refund transaction then worked correctly.

