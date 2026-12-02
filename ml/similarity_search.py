
import time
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

INDEX_FILE = (
    BASE_DIR
    / "embeddings"
    / "product_embeddings.npz"
)


class VisualSearch:

    def __init__(self):

        self.encoder = CLIPEncoder()

        self.load_index()


    def load_index(self):

        if not INDEX_FILE.is_file():

            raise FileNotFoundError(
                "Embedding index not found. "
                "Run ml/build_embeddings.py first."
            )

        # Load stored product embeddings
        with np.load(
            INDEX_FILE,
            allow_pickle=False
        ) as data:

            self.embeddings = data[
                "embeddings"
            ].astype(np.float32)

            self.inventory_ids = data[
                "inventory_ids"
            ]

            self.image_paths = data[
                "image_paths"
            ]

            saved_model = data[
                "model_name"
            ].item()

            saved_pretrained = data[
                "pretrained"
            ].item()

        # Verify model compatibility
        if (
            saved_model != MODEL_NAME
            or saved_pretrained != PRETRAINED
        ):

            raise ValueError(
                "Embedding model mismatch. "
                "Rebuild the embedding index."
            )

        # Verify embedding dimensions
        if (
            self.embeddings.ndim != 2
            or self.embeddings.shape[1]
            != EMBEDDING_DIMENSION
        ):

            raise ValueError(
                "Invalid embedding dimensions."
            )

        if not (
            len(self.embeddings)
            == len(self.inventory_ids)
            == len(self.image_paths)
        ):

            raise ValueError(
                "Embedding index size mismatch."
            )

        if not np.all(
            np.isfinite(self.embeddings)
        ):

            raise ValueError(
                "Invalid embedding values."
            )

        print(
            "Loaded product embeddings:",
            len(self.embeddings)
        )


    def search(self, image_path, top_k=5):

        if top_k < 1:

            raise ValueError(
                "top_k must be positive."
            )

        if len(self.embeddings) == 0:

            return []

        # Generate query image embedding
        query_vector = self.encoder.encode_image(
            image_path
        )

        # Calculate cosine similarity
        scores = self.embeddings @ query_vector

        # Limit floating-point rounding errors
        scores = np.clip(
            scores,
            -1.0,
            1.0
        )

        # Sort highest similarity first
        ranked_indices = np.argsort(
            -scores,
            kind="stable"
        )

        # Retrieve current product information
        current_products = get_image_products()

        product_lookup = {
            int(product["inventory_id"]): product
            for product in current_products
        }

        results = []

        for index in ranked_indices:

            inventory_id = int(
                self.inventory_ids[index]
            )

            product = product_lookup.get(
                inventory_id
            )

            # Skip deleted or unavailable inventory
            if product is None:

                continue

            # Skip images replaced after indexing
            if (
                product["image_path"]
                != str(self.image_paths[index])
            ):

                continue

            result = product.copy()

            # Add similarity score
            result["similarity"] = float(
                scores[index]
            )

            # Remove internal server file path
            result.pop(
                "absolute_image_path",
                None
            )

            results.append(result)

            if len(results) >= top_k:

                break

        return results


# Test visual similarity search
if __name__ == "__main__":

    import sys

    try:

        if len(sys.argv) > 1:

            query_image = Path(sys.argv[1])

        else:

            images = sorted(
                (
                    BASE_DIR
                    / "uploads"
                    / "products"
                ).glob("*.jpg")
            )

            if not images:

                raise FileNotFoundError(
                    "No product photographs found."
                )

            query_image = images[0]

        print("=" * 60)
        print("FindWear - Visual Similarity Search")
        print("=" * 60)

        print("\nQuery image:", query_image.name)

        visual_search = VisualSearch()

        start_time = time.perf_counter()

        results = visual_search.search(
            query_image,
            top_k=5
        )

        elapsed_time = (
            time.perf_counter() - start_time
        )

        print("\nSEARCH RESULTS")

        if not results:

            print("No matching indexed products.")

        for rank, product in enumerate(
            results,
            start=1
        ):

            print("-" * 60)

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
                "Similarity:",
                round(
                    product["similarity"],
                    4
                )
            )

            print(
                "Image:",
                product["image_path"]
            )

        print("\nResults found:", len(results))

        print(
            "Search time:",
            round(elapsed_time, 3),
            "seconds"
        )

        print(
            "\nVISUAL SEARCH TEST COMPLETED"
        )

    except Exception as error:

        print("\nVisual search failed.")

        print("Error:", error)

        raise SystemExit(1)
