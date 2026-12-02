
import csv
import time

from pathlib import Path

import numpy as np

from similarity_search import VisualSearch


BASE_DIR = Path(__file__).resolve().parent.parent

TEST_DIR = BASE_DIR / "ml" / "evaluation_images"

REPORT_DIR = BASE_DIR / "ml" / "evaluation_reports"


# Ground truth labels
LABELS = {
    "black": "Black T-Shirt",
    "white": "White T-Shirt",
    "jeans": "Blue Jeans"
}


def evaluate():

    print("=" * 60)
    print("FindWear - ML Model Evaluation")
    print("=" * 60)

    if not TEST_DIR.is_dir():

        raise FileNotFoundError(
            "Evaluation images folder not found."
        )

    test_images = sorted([
        path for path in TEST_DIR.iterdir()
        if path.is_file()
        and path.suffix.lower() in {
            ".jpg", ".jpeg", ".png", ".webp"
        }
        and path.stem.split("_")[0].lower() in LABELS
    ])

    if not test_images:

        raise RuntimeError(
            "No valid evaluation images found."
        )

    REPORT_DIR.mkdir(
        parents=True,
        exist_ok=True
    )

    # Load CLIP once
    model = VisualSearch()

    # Evaluation counters
    top1_correct = 0
    top3_correct = 0

    precision_scores = []
    reciprocal_ranks = []
    search_times = []

    records = []

    successful = 0
    failed = 0

    for number, image_path in enumerate(
        test_images,
        start=1
    ):

        prefix = image_path.stem.split("_")[0].lower()

        expected = LABELS[prefix]

        print("\n" + "-" * 60)

        print(
            f"Test {number}/{len(test_images)}"
        )

        print("Image:", image_path.name)

        print("Expected product:", expected)

        try:

            start = time.perf_counter()

            results = model.search(
                image_path,
                top_k=3
            )

            elapsed = (
                time.perf_counter() - start
            )

            predictions = [
                item["product_name"]
                for item in results
            ]

            relevant = [
                name.casefold() == expected.casefold()
                for name in predictions
            ]

            top1 = int(
                bool(relevant) and relevant[0]
            )

            top3 = int(any(relevant))

            precision = sum(relevant) / 3

            reciprocal_rank = 0.0

            for rank, is_relevant in enumerate(
                relevant,
                start=1
            ):

                if is_relevant:

                    reciprocal_rank = 1 / rank

                    break

            predicted = (
                predictions[0]
                if predictions
                else "No result"
            )

            similarity = (
                results[0]["similarity"]
                if results
                else 0.0
            )

            top1_correct += top1

            top3_correct += top3

            precision_scores.append(precision)

            reciprocal_ranks.append(
                reciprocal_rank
            )

            search_times.append(elapsed)

            successful += 1

            print("Predicted:", predicted)

            print(
                "Top-1:",
                "CORRECT" if top1 else "INCORRECT"
            )

            print(
                "Top-3:",
                "CORRECT" if top3 else "INCORRECT"
            )

            print(
                "Similarity:",
                round(similarity, 4)
            )

            print(
                "Search time:",
                round(elapsed, 3),
                "seconds"
            )

            records.append({

                "image": image_path.name,

                "expected_product": expected,

                "predicted_product": predicted,

                "top1_correct": top1,

                "top3_correct": top3,

                "precision_at_3": round(
                    precision, 4
                ),

                "reciprocal_rank": round(
                    reciprocal_rank, 4
                ),

                "similarity": round(
                    similarity, 4
                ),

                "search_time_seconds": round(
                    elapsed, 4
                )
            })

        except Exception as error:

            failed += 1

            print("Evaluation failed:", error)

    if successful == 0:

        raise RuntimeError(
            "All evaluation attempts failed."
        )

    top1_accuracy = (
        top1_correct / successful
    ) * 100

    top3_accuracy = (
        top3_correct / successful
    ) * 100

    mean_precision = float(
        np.mean(precision_scores)
    )

    mrr = float(
        np.mean(reciprocal_ranks)
    )

    average_time = float(
        np.mean(search_times)
    )

    summary = {

        "total_test_images": len(test_images),

        "successful_tests": successful,

        "failed_tests": failed,

        "top1_accuracy_percent": round(
            top1_accuracy, 2
        ),

        "top3_accuracy_percent": round(
            top3_accuracy, 2
        ),

        "mean_precision_at_3": round(
            mean_precision, 4
        ),

        "mean_reciprocal_rank": round(
            mrr, 4
        ),

        "average_search_time_seconds": round(
            average_time, 4
        ),

        "minimum_search_time_seconds": round(
            min(search_times), 4
        ),

        "maximum_search_time_seconds": round(
            max(search_times), 4
        )
    }

    # Save individual test results
    report_file = (
        REPORT_DIR / "evaluation_results.csv"
    )

    with open(
        report_file,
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

    # Save summary metrics
    summary_file = (
        REPORT_DIR / "evaluation_summary.txt"
    )

    print("\n" + "=" * 60)

    print("MODEL EVALUATION SUMMARY")

    print("=" * 60)

    with open(
        summary_file,
        "w",
        encoding="utf-8"
    ) as file:

        for key, value in summary.items():

            line = f"{key}: {value}"

            print(line)

            file.write(line + "\n")

    print("\nDetailed report:", report_file)

    print("Summary report:", summary_file)

    print("\nMODEL EVALUATION COMPLETED")


if __name__ == "__main__":

    try:

        evaluate()

    except Exception as error:

        print("Evaluation error:", error)

        raise SystemExit(1)
