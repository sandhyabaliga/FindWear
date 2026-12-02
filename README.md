
# FindWear — Intelligent Local Fashion Discovery Platform

FindWear is a full-stack fashion discovery platform that
connects customers with local clothing retailers through
inventory-based search, natural language search, visual
product retrieval, and intelligent recommendations.

The platform helps customers discover clothing available
at nearby stores before visiting them, while providing
retailers with inventory management and business analytics.

## Key Features

### Customer Features

- Search clothing products by name and location.
- Natural language search powered by Google Gemini.
- Image-based fashion search using pretrained CLIP.
- Explainable content-based product recommendations.
- Nearby store discovery using interactive maps.
- Store location and navigation links.
- Session-based recent search history.
- Responsive user interface.

### Shop Owner Features

- Shop registration and profile management.
- Product inventory management.
- Secure product image uploads.
- Stock availability, pricing, colour and size management.
- Product impression and interaction analytics.
- Product popularity and discovery source analysis.

### Administrator Features

- Shop owner account approval.
- Registered shop approval.
- Centralized product catalogue management.
- Platform-wide business analytics.
- Search method performance comparison.
- Popular search keyword analysis.
- Zero-result search analysis.
- Retailer engagement statistics.

## Technology Stack

| Layer | Technologies |
|---|---|
| Frontend | HTML5, CSS3, JavaScript |
| Web Backend | PHP |
| Database | MySQL / MariaDB |
| ML Backend | Python, Flask |
| Computer Vision | PyTorch, OpenCLIP |
| Natural Language Search | Google Gemini API |
| Mapping | Leaflet, OpenStreetMap |
| Communication | REST APIs, JSON, cURL |
| Development | XAMPP, VS Code, Git, GitHub |

## System Architecture

```mermaid
flowchart TD
    A[Customer / Shop Owner / Admin]
    B[HTML CSS JavaScript]
    C[PHP Application]
    D[(MySQL Database)]
    E[Gemini API]
    F[Flask REST API]
    G[Pretrained CLIP Encoder]
    H[Visual Similarity Search]
    I[Recommendation Engine]
    J[Analytics Dashboards]

    A --> B
    B --> C
    C --> D
    C --> E
    C --> F
    F --> G
    G --> H
    G --> I
    F --> D
    D --> J
    J --> C
```

## Intelligent Search Modules

### 1. Traditional Search

Uses parameterized SQL queries to retrieve available
products based on clothing names and locations.

Only eligible in-stock inventory from approved shops
is returned.

### 2. Natural Language Search

Google Gemini extracts structured search filters from
natural language queries.

Supported filters include:

- Product name
- Colour
- Maximum price
- Location
- Size
- Gender

Example query:

> Find black t-shirts under 500 rupees in Manipal.

Extracted filters are validated before being used in
parameterized database queries.

### 3. Visual Search

The visual search module uses a pretrained CLIP
ViT-B/32 model to generate normalized 512-dimensional
image embeddings.

The retrieval pipeline includes:

1. Image validation and preprocessing.
2. CLIP feature extraction.
3. Inventory image embedding generation.
4. Incremental embedding index synchronization.
5. Cosine similarity calculation.
6. Ranked retrieval of available products.

The model is used for inference and feature extraction.
It was not trained from scratch.

### 4. Explainable Recommendation Engine

The recommendation engine combines visual similarity
with structured product attributes.

| Feature | Weight |
|---|---:|
| Visual similarity | 40% |
| Product category | 25% |
| Colour similarity | 15% |
| Price similarity | 10% |
| Gender compatibility | 10% |

The weights are heuristic design choices. Available
feature weights are normalized when some attributes
are missing.

The recommendation system excludes the selected
inventory listing and retrieves eligible products
from approved stores.

Recommendations include explanations based on
matching product attributes.

## Business Analytics

FindWear records search statistics and product
interaction events.

### Search Analytics

- Search method
- Extracted search filters
- Returned result count
- Zero-result searches
- Measured backend response time

### Product Interaction Analytics

- Search impressions
- Recommendation impressions
- Recommendation clicks
- Store directions clicks

Shop owners receive analytics scoped to their own
shops, while administrators receive platform-wide
statistics.

These metrics represent recorded discovery activity
and interactions, not confirmed purchases, unique
visitors, or revenue.

## Database Design

The relational database includes the following
principal tables:

| Table | Purpose |
|---|---|
| users | User accounts and roles |
| shops | Retailer and location information |
| categories | Product categories |
| products | Central product catalogue |
| inventory | Shop-specific product listings |
| search_history | Search analytics |
| product_events | Product interaction analytics |

## Security and Privacy

The application implements:

- Password hashing.
- Role-based access controls.
- Prepared SQL statements.
- CSRF protection on selected operations.
- Uploaded image type and size validation.
- Randomized product image filenames.
- Restrictions on direct web access to internal files.
- Session-based click deduplication and rate limiting.
- External storage of Gemini API credentials.
- Temporary query-image processing.
- Session-based customer search history.

These are application-level safeguards for the local
development prototype, not a comprehensive production
security certification.

## Project Structure

```text
FindWear/
├── admin/
├── ai/
├── api/
├── css/
├── customer/
├── database/
│   └── migrations/
├── includes/
├── js/
├── ml/
├── owner/
├── uploads/
├── .gitignore
├── .htaccess
├── db.php
├── index.php
├── navbar.php
├── search.php
├── ai_search.php
├── visual_search.php
├── recommendations.php
├── search_history.php
└── README.md
```

## Local Installation

### Prerequisites

- XAMPP with Apache and MySQL
- PHP with cURL, mysqli, GD and fileinfo extensions
- Python 3.12
- Git
- Google Gemini API credentials
- Internet access for initial CLIP model download

### 1. Clone the Repository

```bash
git clone https://github.com/sandhyabaliga/FindWear.git
```

Place the project inside the XAMPP htdocs directory.

Example:

```text
C:\xampp\htdocs\FindWear
```

### 2. Database Configuration

Start Apache and MySQL using XAMPP.

Create the FindWear database named `stocknear`.

Import the base database schema and apply the required
migration files in order, skipping changes already
included in the base schema.

Configure the database connection in `db.php` and
the Python database connection settings.

Use local development credentials only.

### 3. Gemini API Configuration

Create a private Gemini configuration file outside
the public web directory and Git repository.

The local development configuration is expected at:

```text
C:\xampp\findwear_config\gemini.php
```

Configure the API credentials using the format
expected by the Gemini integration module.

Never commit real API credentials to GitHub.

### 4. Python Environment

Open a terminal inside the project directory.

```powershell
python -m venv .venv

.\.venv\Scripts\Activate.ps1
```

Install the project dependencies:

```powershell
python -m pip install -r requirements.txt
```

### 5. Start the Flask Server

```powershell
python ml/app.py
```

The local Flask API runs at:

```text
http://127.0.0.1:5000
```

The first model initialization may take longer because
pretrained model weights need to be downloaded.

### 6. Start FindWear

Open:

```text
http://localhost/FindWear/
```

Keep Apache, MySQL and Flask running while using the
complete application.

## Evaluation

The project includes evaluation scripts for visual
product retrieval and content-based recommendations.

Evaluation metrics include:

- Top-K retrieval accuracy
- Precision at K
- Mean Reciprocal Rank (MRR)
- Search execution time
- Recommendation ranking validation

Preliminary evaluations use a limited local inventory.
Results should not be interpreted as evidence of
large-scale model performance.

## Current Status

FindWear is a locally running full-stack prototype
developed using PHP, MySQL and Python.

Production deployment requires additional security,
infrastructure configuration and scalability testing.

## Future Enhancements

- Larger product inventory and retrieval evaluation.
- Personalized recommendation models.
- Improved search ranking and semantic retrieval.
- Persistent opt-in customer preferences.
- Production deployment and monitoring.
- Scalable vector indexing.

## Developer

**Sandhyalaxmi Baliga**

MCA — Manipal Institute of Technology

GitHub:
https://github.com/sandhyabaliga

LinkedIn:
https://www.linkedin.com/in/sandhyalaxmi-baliga-892030351

---

Developed as a personal full-stack software and
machine learning portfolio project.
