
import os
import time
import tempfile
import threading

from pathlib import Path
from decimal import Decimal

from flask import Flask, request, jsonify

from PIL import Image, UnidentifiedImageError

from similarity_search import VisualSearch

from sync_embeddings import sync_embeddings

from recommender import recommend_products


# Application configuration
app = Flask(__name__)

# Allow a maximum image size of 5 MB
MAX_IMAGE_SIZE = 5 * 1024 * 1024

# Additional space for multipart request metadata
app.config["MAX_CONTENT_LENGTH"] = 6 * 1024 * 1024

ALLOWED_FORMATS = {
    "JPEG",
    "PNG",
    "WEBP"
}

# Prevent concurrent ML operations
search_lock = threading.Lock()

# Shared visual search model
visual_search = None


def initialize_engine():

    global visual_search

    if visual_search is None:

        print("Initializing FindWear ML engine...")

        # Ensure the embedding index exists
        sync_embeddings()

        # Load the visual search model
        visual_search = VisualSearch()

        print("FindWear ML engine ready.")

    return visual_search


# Convert MySQL Decimal values into JSON-compatible values
def make_json_safe(product):

    result = {}

    for key, value in product.items():

        if isinstance(value, Decimal):

            result[key] = float(value)

        else:

            result[key] = value

    return result


# API health check
@app.route("/health", methods=["GET"])
def health():

    return jsonify({

        "status": "ok",

        "service": "FindWear Visual Search API",

        "model": "CLIP ViT-B/32",

        "device": "cpu",

        "model_loaded": visual_search is not None

    })


# Handle oversized requests
@app.errorhandler(413)
def request_too_large(error):

    return jsonify({

        "success": False,

        "error": "Image upload exceeds the allowed size."

    }), 413


# Visual search endpoint
@app.route("/visual-search", methods=["POST"])
def search_image():

    start_time = time.perf_counter()

    temporary_path = None

    try:

        # Verify image was submitted
        if "image" not in request.files:

            return jsonify({

                "success": False,

                "error": "No image was provided."

            }), 400

        uploaded_file = request.files["image"]

        if not uploaded_file.filename:

            return jsonify({

                "success": False,

                "error": "Please select an image."

            }), 400

        # Validate requested number of results
        try:

            top_k = int(
                request.form.get("top_k", 10)
            )

        except (ValueError, TypeError):

            return jsonify({

                "success": False,

                "error": "Invalid result limit."

            }), 400

        if not 1 <= top_k <= 20:

            return jsonify({

                "success": False,

                "error": "Result limit must be between 1 and 20."

            }), 400

        # Check actual image file size
        uploaded_file.stream.seek(0, os.SEEK_END)

        file_size = uploaded_file.stream.tell()

        uploaded_file.stream.seek(0)

        if file_size <= 0 or file_size > MAX_IMAGE_SIZE:

            return jsonify({

                "success": False,

                "error": "Image must not exceed 5 MB."

            }), 400

        # Save image in a temporary system directory
        with tempfile.NamedTemporaryFile(
            suffix=".img",
            delete=False
        ) as temporary_file:

            temporary_path = Path(
                temporary_file.name
            )

            uploaded_file.save(
                temporary_file
            )

        # Validate actual image content
        try:

            with Image.open(temporary_path) as image:

                if image.format not in ALLOWED_FORMATS:

                    return jsonify({

                        "success": False,

                        "error": "Only JPEG, PNG and WebP are allowed."

                    }), 400

                if (
                    image.width <= 0
                    or image.height <= 0
                    or image.width > 4096
                    or image.height > 4096
                ):

                    return jsonify({

                        "success": False,

                        "error": "Invalid image dimensions."

                    }), 400

                image.verify()

        except (
            UnidentifiedImageError,
            Image.DecompressionBombError,
            OSError,
            ValueError
        ):

            return jsonify({

                "success": False,

                "error": "Invalid or corrupted image."

            }), 400

        # Perform one ML search at a time
        with search_lock:

            engine = initialize_engine()

            # Automatically synchronize inventory changes
            sync_summary = sync_embeddings(
                encoder=engine.encoder
            )

            # Reload the current embedding index
            engine.load_index()

            # Find visually similar products
            products = engine.search(
                temporary_path,
                top_k=top_k
            )

        # Convert database results for JSON response
        results = [

            make_json_safe(product)

            for product in products

        ]

        elapsed = (
            time.perf_counter() - start_time
        )

        return jsonify({

            "success": True,

            "count": len(results),

            "search_time": round(elapsed, 3),

            "index_summary": sync_summary,

            "results": results

        })

    except Exception:

        app.logger.exception(
            "Visual search processing failed."
        )

        return jsonify({

            "success": False,

            "error": "Visual search could not be completed."

        }), 500

    finally:

        # Always delete the customer's temporary photograph
        if temporary_path is not None:

            try:

                temporary_path.unlink(
                    missing_ok=True
                )

            except OSError:

                app.logger.warning(
                    "Temporary image cleanup failed."
                )


# Content-based recommendation endpoint
@app.route(
    "/recommendations/<int:inventory_id>",
    methods=["GET"]
)
def recommendations(inventory_id):

    start_time = time.perf_counter()

    # Validate inventory ID
    if inventory_id < 1:

        return jsonify({

            "success": False,

            "error": "Invalid inventory ID."

        }), 400

    # Validate number of recommendations
    try:

        top_k = int(
            request.args.get("top_k", 5)
        )

    except (ValueError, TypeError):

        return jsonify({

            "success": False,

            "error": "Invalid result limit."

        }), 400

    if not 1 <= top_k <= 20:

        return jsonify({

            "success": False,

            "error": "Result limit must be between 1 and 20."

        }), 400

    try:

        # Prevent simultaneous embedding updates
        with search_lock:

            engine = initialize_engine()

            # Synchronize latest product photographs
            sync_embeddings(
                encoder=engine.encoder
            )

            # Generate recommendations
            products = recommend_products(
                inventory_id,
                top_k=top_k
            )

        # Convert database values to JSON
        results = [

            make_json_safe(product)

            for product in products

        ]

        elapsed = (
            time.perf_counter() - start_time
        )

        return jsonify({

            "success": True,

            "source_inventory_id": inventory_id,

            "count": len(results),

            "execution_time": round(elapsed, 4),

            "algorithm": "Content-based weighted similarity",

            "results": results

        })

    except ValueError:

        return jsonify({

            "success": False,

            "error": "Selected product is unavailable."

        }), 404

    except Exception:

        app.logger.exception(
            "Recommendation processing failed."
        )

        return jsonify({

            "success": False,

            "error": "Recommendations could not be generated."

        }), 500



if __name__ == "__main__":

    print("=" * 60)

    print("FindWear - Visual Search API")

    print("=" * 60)

    # Load model before accepting requests
    initialize_engine()

    app.run(

        host="127.0.0.1",

        port=5000,

        debug=False,

        use_reloader=False,

        threaded=True

    )
