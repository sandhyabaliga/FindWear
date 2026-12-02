
import math
import time

import numpy as np

from database import get_connection

from sync_embeddings import load_existing_embeddings


# Recommendation feature weights
WEIGHTS = {

    "visual": 0.40,

    "category": 0.25,

    "color": 0.15,

    "price": 0.10,

    "gender": 0.10
}


# Retrieve available inventory
def get_recommendation_products():

    connection = get_connection()

    cursor = None

    try:

        cursor = connection.cursor(
            dictionary=True
        )

        cursor.execute("""
            SELECT
                i.id AS inventory_id,
                p.id AS product_id,
                p.name AS product_name,
                p.gender,
                c.id AS category_id,
                c.name AS category_name,
                i.image_path,
                i.price,
                i.quantity,
                i.sizes,
                i.colors,
                s.id AS shop_id,
                s.name AS shop_name,
                s.address,
                s.area,
                s.city,
                s.phone,
                s.latitude,
                s.longitude,
                s.maps_link

            FROM inventory i

            JOIN products p
                ON i.product_id = p.id

            JOIN categories c
                ON p.category_id = c.id

            JOIN shops s
                ON i.shop_id = s.id

            WHERE s.is_approved = 1
            AND i.in_stock = 1
            AND i.quantity > 0

            ORDER BY i.id ASC
        """)

        return cursor.fetchall()

    finally:

        if cursor is not None:

            cursor.close()

        connection.close()


# Convert comma-separated colours into a set
def color_set(value):

    if not value:

        return set()

    return {

        color.strip().casefold()

        for color in value.split(",")

        if color.strip()
    }


# Jaccard similarity for colours
def color_similarity(first, second):

    first_colors = color_set(first)

    second_colors = color_set(second)

    if not first_colors or not second_colors:

        return None

    intersection = first_colors & second_colors

    union = first_colors | second_colors

    return len(intersection) / len(union)


# Compare product prices
def price_similarity(first, second):

    if first is None or second is None:

        return None

    first = float(first)

    second = float(second)

    if (
        not math.isfinite(first)
        or not math.isfinite(second)
        or first < 0
        or second < 0
    ):

        return None

    maximum = max(first, second)

    if maximum == 0:

        return 1.0

    return 1.0 - (
        abs(first - second) / maximum
    )


# Gender compatibility
def gender_similarity(first, second):

    if not first or not second:

        return None

    first = first.casefold()

    second = second.casefold()

    if first == second:

        return 1.0

    if "unisex" in (first, second):

        return 0.8

    return 0.0


# Retrieve valid stored embedding
def get_product_embedding(product, embeddings):

    inventory_id = int(
        product["inventory_id"]
    )

    stored = embeddings.get(
        inventory_id
    )

    if stored is None:

        return None

    # Reject embeddings from replaced images
    if (
        stored["image_path"]
        != product["image_path"]
    ):

        return None

    return stored["embedding"]


# Calculate visual similarity
def visual_similarity(first, second, embeddings):

    first_vector = get_product_embedding(
        first,
        embeddings
    )

    second_vector = get_product_embedding(
        second,
        embeddings
    )

    if first_vector is None or second_vector is None:

        return None

    score = float(
        np.dot(first_vector, second_vector)
    )

    return float(
        np.clip(score, 0.0, 1.0)
    )


# Calculate weighted recommendation score
def calculate_score(source, candidate, embeddings):

    scores = {

        "visual": visual_similarity(
            source,
            candidate,
            embeddings
        ),

        "category": float(
            source["category_id"]
            == candidate["category_id"]
        ),

        "color": color_similarity(
            source["colors"],
            candidate["colors"]
        ),

        "price": price_similarity(
            source["price"],
            candidate["price"]
        ),

        "gender": gender_similarity(
            source["gender"],
            candidate["gender"]
        )
    }

    weighted_total = 0.0

    available_weight = 0.0

    for feature, score in scores.items():

        if score is not None:

            weight = WEIGHTS[feature]

            weighted_total += weight * score

            available_weight += weight

    if available_weight == 0:

        return 0.0, scores

    final_score = (
        weighted_total / available_weight
    )

    return final_score, scores


# Generate understandable recommendation reasons
def recommendation_reasons(scores):

    reasons = []

    if scores["category"] == 1.0:

        reasons.append("Same category")

    if (
        scores["visual"] is not None
        and scores["visual"] >= 0.80
    ):

        reasons.append("Visually similar")

    if (
        scores["color"] is not None
        and scores["color"] > 0
    ):

        reasons.append("Matching colours")

    if (
        scores["price"] is not None
        and scores["price"] >= 0.80
    ):

        reasons.append("Similar price")

    if not reasons:

        reasons.append("Related fashion product")

    return reasons


# Main recommendation function
def recommend_products(inventory_id, top_k=5):

    if not 1 <= top_k <= 20:

        raise ValueError(
            "Result limit must be between 1 and 20."
        )

    products = get_recommendation_products()

    embeddings = load_existing_embeddings()

    source = next(

        (
            product
            for product in products
            if int(product["inventory_id"])
            == inventory_id
        ),

        None
    )

    if source is None:

        raise ValueError(
            "Selected product is unavailable."
        )

    recommendations = []

    for candidate in products:

        # Do not recommend the selected listing itself
        if (
            candidate["inventory_id"]
            == source["inventory_id"]
        ):

            continue

        score, features = calculate_score(
            source,
            candidate,
            embeddings
        )

        result = candidate.copy()

        result["recommendation_score"] = round(
            score, 4
        )

        result["feature_scores"] = features

        result["reasons"] = (
            recommendation_reasons(features)
        )

        recommendations.append(result)

    # Highest score first
    recommendations.sort(

        key=lambda product: (

            -product["recommendation_score"],

            float(product["price"])
            if product["price"] is not None
            else float("inf"),

            product["inventory_id"]
        )
    )

    return recommendations[:top_k]


# Test recommendation system
if __name__ == "__main__":

    import sys

    try:

        inventory_id = (
            int(sys.argv[1])
            if len(sys.argv) > 1
            else 7
        )

        print("=" * 60)

        print("FindWear - Recommendation System")

        print("=" * 60)

        print(
            "Selected inventory ID:",
            inventory_id
        )

        start = time.perf_counter()

        results = recommend_products(
            inventory_id,
            top_k=5
        )

        elapsed = (
            time.perf_counter() - start
        )

        for rank, product in enumerate(
            results,
            start=1
        ):

            print("\n" + "-" * 60)

            print("Rank:", rank)

            print(
                "Product:",
                product["product_name"]
            )

            print(
                "Shop:",
                product["shop_name"]
            )

            print(
                "Price: Rs.",
                product["price"]
            )

            print(
                "Recommendation score:",
                product["recommendation_score"]
            )

            print(
                "Feature scores:",
                product["feature_scores"]
            )

            print(
                "Reasons:",
                ", ".join(product["reasons"])
            )

        print("\nRecommendations:", len(results))

        print(
            "Execution time:",
            round(elapsed, 4),
            "seconds"
        )

        print("\nRECOMMENDATION TEST COMPLETED")

    except Exception as error:

        print("Recommendation failed:", error)

        raise SystemExit(1)
