
<?php
session_start();
include("db.php");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="Discover clothing available at local fashion stores near you.">

    <title>FindWear | Find Your Style. Shop Local.</title>

<link rel="stylesheet" href="css/style.css?v=23"></head>

<body class="fw-home">

<?php include("navbar.php"); ?>

<main>

    <!-- HERO SECTION -->

    <section class="home-hero">

        <div class="hero-content">

            <span class="hero-label">
                DISCOVER FASHION NEAR YOU
            </span>

            <h1>
                Find your style.
                <span>Shop local.</span>
            </h1>

            <p>
                Discover clothing from nearby fashion stores,
                check availability and find exactly what
                you're looking for before leaving home.
            </p>

            <form class="home-search"
                  action="search.php"
                  method="GET">

                <div class="search-field">

                    <label for="keyword">
                        What are you looking for?
                    </label>

                    <input type="text"
                           id="keyword"
                           name="keyword"
                           placeholder="Shirts, dresses, jeans..."
                           required>

                </div>

                <div class="search-field">

                    <label for="area">
                        Location
                    </label>

                    <input type="text"
                           id="area"
                           name="area"
                           placeholder="Enter area or city">

                </div>

                <button type="submit" name="search">
                    Explore Fashion
                </button>

            </form>

            <div class="popular-searches">

                <span>Trending searches:</span>

                <a href="search.php?keyword=Shirts&amp;search=1">
                    Shirts
                </a>

                <a href="search.php?keyword=Jeans&amp;search=1">
                    Jeans
                </a>

                <a href="search.php?keyword=Dresses&amp;search=1">
                    Dresses
                </a>

            </div>

        </div>

        <div class="hero-visual">

            <div class="visual-content">

                <span>THE LOCAL EDIT</span>

                <h2>
                    Great style.<br>
                    Closer to home.
                </h2>

                <p>
                    Explore. Discover. Visit.
                </p>

            </div>

        </div>

    </section>


<!-- AI SEARCH SECTION -->

<section class="home-ai-section">

    <div class="home-ai-content">

        <span class="home-ai-label">
            ✦ POWERED BY GEMINI AI
        </span>

        <h2>
            Your style.<br>
            <span>Your words.</span>
        </h2>

        <p>
            Forget complicated filters and exact keywords.
            Simply describe what you're looking for,
            and let AI discover matching fashion products
            from local stores.
        </p>

        <div class="home-ai-features">

            <span>✓ Budget-based search</span>

            <span>✓ Colour and size</span>

            <span>✓ Local availability</span>

        </div>

        <a href="ai_search.php" class="home-ai-btn">
            ✦ Explore AI Search &rarr;
        </a>

    </div>

    <div class="home-ai-visual">

        <div class="home-ai-demo">

            <div class="home-ai-demo-header">

                <span class="home-ai-icon">✦</span>

                <div>
                    <h3>FindWear AI</h3>
                    <span>Your intelligent fashion assistant</span>
                </div>

            </div>

            <div class="home-ai-query">

                Find me black T-shirts under ₹500
                in Manipal, size M.

            </div>

            <div class="home-ai-response">

                <h4>✦ Search understood</h4>

                <div class="home-ai-tags">

                    <span>T-shirt</span>
                    <span>Black</span>
                    <span>Under ₹500</span>
                    <span>Manipal</span>
                    <span>Size M</span>

                </div>

            </div>

            <div class="home-ai-demo-footer">

                Discover real products from local stores.

            </div>

        </div>

        <p class="home-ai-preview-label">
            Example of an AI-powered search
        </p>

    </div>

</section>



    <!-- CATEGORY SECTION -->

    <section class="home-section">

        <div class="section-heading">

            <span class="section-label">
                FIND YOUR NEXT LOOK
            </span>

            <h2>Explore by category</h2>

            <p>
                Discover fashion that matches your style.
            </p>

        </div>

        <div class="home-category-grid">

            <?php

            $categories = [
                ["Shirts", "shirts.jpg"],
                ["Jeans", "jeans.jpg"],
                ["Dresses", "dresses.jpg"],
                ["Shoes", "shoes.jpg"],
                ["Sarees", "sarees.jpg"],
                ["Jackets", "jackets.jpg"]
            ];

            foreach ($categories as $category):

            ?>

                <a class="home-category-card"
                   href="search.php?keyword=<?php
                   echo urlencode($category[0]);
                   ?>&amp;search=1">

                    <img class="category-image"
                         src="images/<?php echo $category[1]; ?>"
                         alt="<?php echo $category[0]; ?>"
                         loading="lazy">

                    <h3>
                        <?php echo $category[0]; ?>
                    </h3>

                    <span class="category-link">
                        Explore &rarr;
                    </span>

                </a>

            <?php endforeach; ?>

        </div>

    </section>


    <!-- HOW IT WORKS -->

    <section class="home-section home-how">

        <div class="section-heading">

            <span class="section-label">
                SIMPLE AND SMART
            </span>

            <h2>How FindWear works</h2>

        </div>

        <div class="home-steps">

            <article class="home-step">

                <span class="step-number">01</span>

                <h3>Discover</h3>

                <p>
                    Search for the clothing
                    you want to purchase.
                </p>

            </article>

            <article class="home-step">

                <span class="step-number">02</span>

                <h3>Locate</h3>

                <p>
                    Find local stores with
                    matching products in stock.
                </p>

            </article>

            <article class="home-step">

                <span class="step-number">03</span>

                <h3>Shop</h3>

                <p>
                    Visit the right store
                    and save your valuable time.
                </p>

            </article>

        </div>

    </section>


    <!-- SHOP OWNER SECTION -->

    <section class="home-business">

        <div>

            <span>FOR LOCAL FASHION BUSINESSES</span>

            <h2>Bring your store closer to customers.</h2>

            <p>
                Showcase your products and manage inventory
                through FindWear.
            </p>

        </div>

        <a href="register.php">
            Join FindWear &rarr;
        </a>

    </section>

<!-- VISUAL FASHION SEARCH SECTION -->

<section class="fw-visual-feature">

    <div class="fw-visual-feature-content">

        <span class="section-label">

            COMPUTER VISION · POWERED BY CLIP

        </span>

        <h2>

            A picture is all you need.

        </h2>

        <p>

            Spotted an outfit you love but don't know
            where to find it? Upload a photograph and
            discover visually similar clothing available
            at nearby fashion stores.

        </p>

        <div class="fw-visual-feature-tags">

            <span>Image recognition</span>

            <span>Visual similarity</span>

            <span>Local availability</span>

        </div>

        <a href="visual_search.php"
           class="fw-visual-feature-btn">

            📷 Try Visual Search →

        </a>

    </div>

    <div class="fw-visual-feature-demo">

        <div class="fw-visual-demo-icon">

            📷

        </div>

        <h3>Upload your inspiration</h3>

        <div class="fw-visual-demo-line"></div>

        <span class="fw-visual-demo-ai">

            ✦ CLIP analyses your image

        </span>

        <div class="fw-visual-demo-line"></div>

        <div class="fw-visual-demo-products">

            <div>
                <img src="images/shirts.jpg"
                     alt="Shirts"
                     loading="lazy">
            </div>

            <div>
                <img src="images/jeans.jpg"
                     alt="Jeans"
                     loading="lazy">
            </div>

            <div>
                <img src="images/jackets.jpg"
                     alt="Jackets"
                     loading="lazy">
            </div>

        </div>

        <p>Discover similar styles nearby</p>

    </div>

</section>


</main>


<!-- FOOTER -->

<footer class="home-footer">

    <h3>findwear.</h3>

    <p>
        Connecting local fashion stores
        with customers.
    </p>

    <p>
        &copy; <?php echo date("Y"); ?>
        FindWear. All rights reserved.
    </p>

</footer>

<script src="js/script.js"></script>

</body>
</html>
