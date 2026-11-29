Architecture i used-
Technology choices and reasons

HTM- Simple and suitable for web development
CSS-Used to design the application
PHP-Backend development	Works well with MySQL
MySQL-tores related data
XAMPP-PRrovides Apache and MySQL

diagram-
A[User] --> B[Customer Portal]
    A --> C[Admin Portal]

    B --> D[PHP Backend]
    C --> D

    D --> E[MySQL Database]

    E --> F[Customers]
    E --> G[Admins]
    E --> H[Product Codes]
    E --> I[Rewards]
    E --> J[Redemptions]
    E --> K[Point Transactions]

    database model- 
    CUSTOMERS {
        int customer_id PK
        varchar full_name
        varchar email
        varchar password_hash
        int points_balance
        enum account_status
    }

    ADMINS {
        int admin_id PK
        varchar full_name
        varchar username
        varchar email
        varchar password_hash
    }

    PRODUCT_CODES {
        bigint code_id PK
        char code_hash
        char code_last4
        varchar product_name
        enum code_status
        int redeemed_by FK
        int generated_by FK
    }

    REWARDS {
        int reward_id PK
        varchar reward_name
        int points_required
        enum reward_status
        int created_by FK
    }

    REDEMPTIONS {
        bigint redemption_id PK
        int customer_id FK
        int reward_id FK
        int points_used
        enum redemption_status
    }

    POINT_TRANSACTIONS {
        bigint transaction_id PK
        int customer_id FK
        bigint product_code_id FK
        bigint redemption_id FK
        enum transaction_type
        int points
        int balance_after
    }

    