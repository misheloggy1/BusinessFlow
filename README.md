# 🛒 BusinessFlow: AI-Powered POS & Inventory System

BusinessFlow is a comprehensive, web-based Point of Sale (POS) and inventory management application designed for real-world retail environments. It bridges the gap between traditional retail operations and modern AI capabilities.

## ✨ Key Features

*   **📱 Mobile-Ready Barcode Scanning:** Integrates directly with mobile device cameras, allowing users to scan product barcodes using their smartphones without needing expensive, specialized scanning hardware.
*   **🤖 AI-Driven Business Intelligence:** Leverages the OpenRouter API to provide dynamic low-stock alerts, generate daily sales summaries, auto-suggest product categories, and create personalized cross-sell recommendations on customer receipts.
*   **📊 Real-Time Analytics Dashboard:** Features an interactive Chart.js dashboard for visualizing stock levels and sales trends at a glance.
*   **🔐 Role-Based Access Control:** Secure login system with distinct permissions for 'Admin' and 'Cashier' roles.
*   **💳 Gateway-Ready Checkout:** A full modal checkout flow handling cash (with automatic change calculation) and structured card fields ready for payment gateway integration.

## 🛠️ Technology Stack

*   **Frontend:** HTML5, CSS3, JavaScript, Bootstrap 5, Chart.js
*   **Backend:** PHP (Procedural/Beginner-Friendly structure)
*   **Database:** MySQL
*   **External APIs:** OpenRouter API (Llama 3 / Google Gemma models)

## 🚀 Installation & Setup

1. Clone this repository or download the ZIP file to your local machine.
2. Move the project folder to your local server environment (e.g., the `htdocs` folder in XAMPP).
3. Open phpMyAdmin and create a new database named `businessflow_db`.
4. Import the provided `businessflow_db.sql` file to instantly set up all tables and sample data.
5. Update the database credentials in `db_connect.php` if necessary.
6. **AI Setup:** Open the AI PHP files (e.g., `ai_stock_insights.php`, `ai_sales_summary.php`) and replace `YOUR_OPENROUTER_API_KEY_HERE` with your actual OpenRouter API key.
7. Navigate to `localhost/BusinessFlow` in your browser to launch the system!

## 📸 Screenshots
*(Coming soon - add screenshots of your dashboard and POS screen here!)*
