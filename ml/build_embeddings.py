
import os
import time
import tempfile

from pathlib import Path

import numpy as np

from clip_encoder import (
    CLIPEncoder,
    MODEL_NAME,
    PRETRAINED,
    EMBEDDING_DIMENSION
)

from database import get_image_products


# Project configuration
BASE_DIR = Path(__file__).resolve().parent.parent

EMBEDDINGS_DIR = BASE_DIR / "embeddings"

INDEX_FILE = EMBEDDINGS_DIR / "product_embeddings.npz"


def build_embeddings():

    start_time = time.perf_counter()

    print("=" * 60)
    print("FindWear - Product Embedding Generator")
    print("=" * 60)

    # Create embedding storage directory
    EMBEDDINGS_DIR.mkdir(
        parents=True,
        exist_ok=True
    )

    # Retrieve products from MySQL
    print("\nRetrieving available products...")

    products = get_image_products()

    print("Eligible products:", len(products))

    vectors = []
    inventory_ids = []
    image_paths = []

    successful = 0
    failed = 0

    if products:

        # Load CLIP only once
        encoder = CLIPEncoder()

        # Process each product image
        for index, product in enumerate(products, start=1):

            print(
                f"\n[{index}/{len(products)}] "
                f"{product['product_name']}"
            )

            print("Shop:", product["shop_name"])

            try:

                vector = encoder.encode_image(
                    product["absolute_image_path"]
                )

                vectors.append(vector)

                inventory_ids.append(
                    product["inventory_id"]
                )

                image_paths.append(
                    product["image_path"]
                )

                successful += 1

                print("Embedding generated.")

            except Exception as error:

                failed += 1

                print("Image processing failed:", error)

    # Convert embeddings into NumPy matrix
    if vectors:

        embedding_matrix = np.stack(
            vectors
        ).astype(np.float32)

    else:

        embedding_matrix = np.empty(
            (0, EMBEDDING_DIMENSION),
            dtype=np.float32
        )

    id_array = np.array(
        inventory_ids,
        dtype=np.int64
    )

    path_array = np.array(
        image_paths,
        dtype=np.str_
    )

    # Validate generated index
    if not (
        len(embedding_matrix)
        == len(id_array)
        == len(path_array)
    ):

        raise RuntimeError(
            "Embedding index size mismatch."
        )

    if products and successful == 0:

        raise RuntimeError(
            "All image processing attempts failed. "
            "Existing index has been preserved."
        )

    # Save to a temporary file before replacing index
    temporary_path = None

    try:

        with tempfile.NamedTemporaryFile(
            dir=EMBEDDINGS_DIR,
            suffix=".npz",
            delete=False
        ) as temporary_file:

            temporary_path = Path(
                temporary_file.name
            )

            np.savez_compressed(
                temporary_file,
                embeddings=embedding_matrix,
                inventory_ids=id_array,
                image_paths=path_array,
                model_name=np.array(MODEL_NAME),
                pretrained=np.array(PRETRAINED)
            )

        # Replace index only after successful write
        os.replace(
            temporary_path,
            INDEX_FILE
        )

    finally:

        if (
            temporary_path is not None
            and temporary_path.exists()
        ):

            temporary_path.unlink()

    elapsed_time = (
        time.perf_counter() - start_time
    )

    print("\n" + "=" * 60)
    print("EMBEDDING GENERATION SUMMARY")
    print("=" * 60)

    print("Eligible products:", len(products))

    print("Successful:", successful)

    print("Failed:", failed)

    print(
        "Embedding matrix shape:",
        embedding_matrix.shape
    )

    print(
        "Index file size:",
        round(INDEX_FILE.stat().st_size / 1024, 2),
        "KB"
    )

    print(
        "Total execution time:",
        round(elapsed_time, 2),
        "seconds"
    )

    print("Saved to:", INDEX_FILE)

    if failed:

        print(
            "\nWARNING: Some products could not be indexed."
        )

    print("\nEMBEDDING INDEX CREATED")


if __name__ == "__main__":

    try:

        build_embeddings()

    except Exception as error:

        print("\nEmbedding generation failed.")

        print("Error:", error)

        raise SystemExit(1)
