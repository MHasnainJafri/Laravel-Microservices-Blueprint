-- Create databases for each microservice
CREATE DATABASE auth_service;
CREATE DATABASE user_service;
CREATE DATABASE order_service;
CREATE DATABASE payment_service;
CREATE DATABASE notification_service;

-- Create extensions for each database
\c auth_service;
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
CREATE EXTENSION IF NOT EXISTS "pg_trgm";

\c user_service;
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
CREATE EXTENSION IF NOT EXISTS "pg_trgm";

\c order_service;
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
CREATE EXTENSION IF NOT EXISTS "pg_trgm";

\c payment_service;
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
CREATE EXTENSION IF NOT EXISTS "pg_trgm";

\c notification_service;
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
CREATE EXTENSION IF NOT EXISTS "pg_trgm";

-- Grant permissions
GRANT ALL PRIVILEGES ON DATABASE auth_service TO microservices;
GRANT ALL PRIVILEGES ON DATABASE user_service TO microservices;
GRANT ALL PRIVILEGES ON DATABASE order_service TO microservices;
GRANT ALL PRIVILEGES ON DATABASE payment_service TO microservices;
GRANT ALL PRIVILEGES ON DATABASE notification_service TO microservices;
