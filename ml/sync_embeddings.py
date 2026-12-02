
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


BASE_DIR = Path(__file__).resolve().parent.parent

EMBEDDINGS_DIR = BASE_DIR / "embeddings"

INDEX_FILE = (
    EMBEDDINGS_DIR / "product_embeddings.npz"
)


def load_existing_embeddings():

    existing = {}

    if not INDEX_FILE.is_file():

        return existing

    try:

        with np.load(
            INDEX_FILE,
            allow_pickle=False
        ) as data:

            if (
                data["model_name"].item() != MODEL_NAME
                or data["pretrained"].item() != PRETRAINED
            ):

                return existing

            vectors = data["embeddings"]

            ids = data["inventory_ids"]

            paths = data["image_paths"]

            if not (
                len(vectors)
                == len(ids)
                == len(paths)
            ):

                raise ValueError(
                    "Invalid embedding index."
                )

            for inventory_id, path, vector in zip(
                ids,
                paths,
                vectors
            ):

                if (
                    vector.shape
                    != (EMBEDDING_DIMENSION,)
                ):

                    continue

                if not np.all(np.isfinite(vector)):

                    continue

                if not np.isclose(
                    np.linalg.norm(vector),
                    1.0,
                    atol=0.001
                ):

                    continue

                existing[int(inventory_id)] = {

                    "image_path": str(path),

                    "embedding": vector.astype(
                        np.float32
                    )
                }

    except Exception as error:

        print(
            "Existing index could not be loaded:",
            error
        )

        return {}

    return existing


def sync_embeddings(encoder=None):

    start_time = time.perf_counter()

    print("\n" + "=" * 60)

    print("FindWear - Embedding Synchronization")

    print("=" * 60)

    EMBEDDINGS_DIR.mkdir(
        parents=True,
        exist_ok=True
    )

    # Load existing embeddings
    existing = load_existing_embeddings()

    # Retrieve current inventory
    products = get_image_products()

    print("Existing embeddings:", len(existing))

    print("Current eligible products:", len(products))

    vectors = []
    inventory_ids = []
    image_paths = []

    reused = 0
    generated = 0
    failed = 0

    current_ids = {
        int(product["inventory_id"])
        for product in products
    }

    removed = len(
        set(existing.keys()) - current_ids
    )

    for product in products:

        inventory_id = int(
            product["inventory_id"]
        )

        image_path = product["image_path"]

        previous = existing.get(inventory_id)

        # Reuse embedding if photograph is unchanged
        if (
            previous is not None
            and previous["image_path"] == image_path
        ):

            vector = previous["embedding"]

            reused += 1

            print(
                "Reused:",
                product["product_name"]
            )

        else:

            try:

                # Load model only when needed
                if encoder is None:

                    encoder = CLIPEncoder()

                vector = encoder.encode_image(
                    product["absolute_image_path"]
                )

                generated += 1

                print(
                    "Generated:",
                    product["product_name"]
                )

            except Exception as error:

                failed += 1

                print(
                    "Failed:",
                    product["product_name"],
                    error
                )

                continue

        vectors.append(vector)

        inventory_ids.append(inventory_id)

        image_paths.append(image_path)

    # Preserve existing index if all processing fails
    if products and not vectors:

        raise RuntimeError(
            "No valid embeddings generated. "
            "Existing index preserved."
        )

    # Prepare embedding matrix
    if vectors:

        matrix = np.stack(
            vectors
        ).astype(np.float32)

    else:

        matrix = np.empty(
            (0, EMBEDDING_DIMENSION),
            dtype=np.float32
        )

    # Avoid rewriting an unchanged index
    unchanged = (
        INDEX_FILE.is_file()
        and generated == 0
        and removed == 0
        and failed == 0
        and reused == len(existing)
        and reused == len(products)
        and len(existing) > 0
    )

    if not unchanged:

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

                    embeddings=matrix,

                    inventory_ids=np.array(
                        inventory_ids,
                        dtype=np.int64
                    ),

                    image_paths=np.array(
                        image_paths,
                        dtype=np.str_
                    ),

                    model_name=np.array(
                        MODEL_NAME
                    ),

                    pretrained=np.array(
                        PRETRAINED
                    )
                )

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

    elapsed = time.perf_counter() - start_time

    summary = {

        "eligible": len(products),

        "reused": reused,

        "generated": generated,

        "removed": removed,

        "failed": failed,

        "indexed": len(matrix),

        "seconds": round(elapsed, 3)
    }

    print("\n" + "=" * 60)

    print("SYNCHRONIZATION SUMMARY")

    print("=" * 60)

    for key, value in summary.items():

        print(f"{key.capitalize()}: {value}")

    print(
        "Index unchanged"
        if unchanged
        else "Index updated"
    )

    print("\nSYNCHRONIZATION COMPLETED")

    return summary


if __name__ == "__main__":

    try:

        sync_embeddings()

    except Exception as error:

        print("Synchronization failed:", error)

        raise SystemExit(1)
