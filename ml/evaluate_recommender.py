
import csv
import time

from pathlib import Path

import numpy as np

from recommender import (
    recommend_products,
    get_recommendation_products
)


BASE_DIR = Path(__file__).resolve().parent

REPORT_DIR = BASE_DIR / "evaluation_reports"


def evaluate_recommender():

    print("=" * 60)
    print("FindWear - Recommendation System Evaluation")
    print("=" * 60)

    products = get_recommendation_products()

    if len(products) < 2:

        raise RuntimeError(
            "At least two available listings are required."
        )

    REPORT_DIR.mkdir(
        parents=True,
        exist_ok=True
    )

    # Store evaluation metrics
    precision3_scores = []
    precision5_scores = []

    hit3_scores = []
    reciprocal_ranks = []

    execution_times = []

    records = []

    successful = 0
    failed = 0

    skipped = 0

    self_recommendation_errors = 0

    stock_errors = 0

    duplicate_errors = 0

    sorting_errors = 0

    eligible_ids = {
        int(product["inventory_id"])
        for product in products
    }

    print(
        "Available inventory listings:",
        len(products)
    )

    for number, source in enumerate(
        products,
        start=1
    ):

        source_id = int(
            source["inventory_id"]
        )

        source_category = source["category_id"]

        print("\n" + "-" * 60)

        print(
            f"Test {number}/{len(products)}"
        )

        print(
            "Source product:",
            source["product_name"]
        )

        print(
            "Shop:",
            source["shop_name"]
        )

        # Check if relevant alternatives exist
        relevant_candidates = [

            product

            for product in products

            if int(product["inventory_id"])
            != source_id

            and product["category_id"]
            == source_category
        ]

        has_relevant_candidates = bool(
            relevant_candidates
        )

        try:

            start = time.perf_counter()

            recommendations = recommend_products(
                source_id,
                top_k=5
            )

            elapsed = (
                time.perf_counter() - start
            )

            execution_times.append(elapsed)

            ids = [

                int(item["inventory_id"])

                for item in recommendations
            ]

            # Check self-recommendation
            self_error = int(
                source_id in ids
            )

            self_recommendation_errors += (
                self_error
            )

            # Check availability
            stock_error = sum(

                int(
                    int(item["inventory_id"])
                    not in eligible_ids

                    or int(item["quantity"]) <= 0
                )

                for item in recommendations
            )

            stock_errors += stock_error

            # Check duplicate listings
            duplicate_error = (
                len(ids) - len(set(ids))
            )

            duplicate_errors += duplicate_error

            # Check ranking order
            scores = [

                item["recommendation_score"]

                for item in recommendations
            ]

            sorting_error = int(

                any(

                    scores[i] < scores[i + 1]

                    for i in range(len(scores) - 1)
                )
            )

            sorting_errors += sorting_error

            # Category-based relevance
            relevance = [

                int(
                    item["category_id"]
                    == source_category
                )

                for item in recommendations
            ]

            precision3 = None

            precision5 = None

            hit3 = None

            reciprocal_rank = None

            # Evaluate relevance only if a relevant
            # alternative actually exists
            if has_relevant_candidates:

                precision3 = (
                    sum(relevance[:3]) / 3
                )

                precision5 = (
                    sum(relevance[:5]) / 5
                )

                hit3 = int(
                    any(relevance[:3])
                )

                reciprocal_rank = 0.0

                for rank, relevant in enumerate(
                    relevance,
                    start=1
                ):

                    if relevant:

                        reciprocal_rank = 1 / rank

                        break

                precision3_scores.append(
                    precision3
                )

                precision5_scores.append(
                    precision5
                )

                hit3_scores.append(hit3)

                reciprocal_ranks.append(
                    reciprocal_rank
                )

                print(
                    "Precision@3:",
                    round(precision3, 4)
                )

                print(
                    "Precision@5:",
                    round(precision5, 4)
                )

                print(
                    "Hit@3:",
                    hit3
                )

            else:

                skipped += 1

                print(
                    "Relevance metrics skipped:"
                    " No same-category alternative."
                )

            for rank, item in enumerate(
                recommendations,
                start=1
            ):

                print(
                    f"{rank}. "
                    f"{item['product_name']} | "
                    f"Score: "
                    f"{item['recommendation_score']}"
                )

            print(
                "Execution time:",
                round(elapsed, 4),
                "seconds"
            )

            successful += 1

            records.append({

                "inventory_id": source_id,

                "source_product":
                    source["product_name"],

                "source_shop":
                    source["shop_name"],

                "recommendation_count":
                    len(recommendations),

                "relevant_candidates":
                    len(relevant_candidates),

                "precision_at_3":
                    precision3,

                "precision_at_5":
                    precision5,

                "hit_at_3":
                    hit3,

                "reciprocal_rank":
                    reciprocal_rank,

                "self_recommendation_error":
                    self_error,

                "stock_errors":
                    stock_error,

                "duplicate_errors":
                    duplicate_error,

                "sorting_error":
                    sorting_error,

                "execution_time_seconds":
                    round(elapsed, 4)
            })

        except Exception as error:

            failed += 1

            print(
                "Evaluation failed:",
                error
            )

    if successful == 0:

        raise RuntimeError(
            "All recommendation tests failed."
        )

    def mean_or_na(values):

        if not values:

            return "N/A"

        return round(
            float(np.mean(values)),
            4
        )

    hit_rate = (

        round(
            float(np.mean(hit3_scores)) * 100,
            2
        )

        if hit3_scores

        else "N/A"
    )

    summary = {

        "total_test_listings":
            len(products),

        "successful_tests":
            successful,

        "failed_tests":
            failed,

        "relevance_evaluated_listings":
            len(precision3_scores),

        "no_relevant_alternative":
            skipped,

        "mean_precision_at_3":
            mean_or_na(precision3_scores),

        "mean_precision_at_5":
            mean_or_na(precision5_scores),

        "hit_rate_at_3_percent":
            hit_rate,

        "mean_reciprocal_rank_at_5":
            mean_or_na(reciprocal_ranks),

        "average_execution_time_seconds":
            mean_or_na(execution_times),

        "self_recommendation_errors":
            self_recommendation_errors,

        "stock_validation_errors":
            stock_errors,

        "duplicate_recommendation_errors":
            duplicate_errors,

        "ranking_order_errors":
            sorting_errors
    }

    # Save detailed report
    csv_path = (
        REPORT_DIR /
        "recommendation_results.csv"
    )

    with open(
        csv_path,
        "w",
        newline="",
        encoding="utf-8"
    ) as file:

        writer = csv.DictWriter(

            file,

            fieldnames=records[0].keys()
        )

        writer.writeheader()

        writer.writerows(records)

    # Save summary
    summary_path = (
        REPORT_DIR /
        "recommendation_summary.txt"
    )

    print("\n" + "=" * 60)

    print("RECOMMENDATION EVALUATION SUMMARY")

    print("=" * 60)

    with open(
        summary_path,
        "w",
        encoding="utf-8"
    ) as file:

        for key, value in summary.items():

            line = f"{key}: {value}"

            print(line)

            file.write(line + "\n")

    print("\nDetailed report:", csv_path)

    print("Summary report:", summary_path)

    print("\nRECOMMENDATION EVALUATION COMPLETED")


if __name__ == "__main__":

    try:

        evaluate_recommender()

    except Exception as error:

        print("Evaluation error:", error)

        raise SystemExit(1)
